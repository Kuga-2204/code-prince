<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Constraint;
use App\Models\Course;
use App\Models\Difficulty;
use App\Models\Example;
use App\Models\Hint;
use App\Models\Problem;
use App\Models\Scaffholding;
use App\Models\Topic;
use Illuminate\Http\Request;
use App\Services\TestcaseCsv;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProblemController extends Controller
{
    public function index(Request $request)
    {
        $problems = Problem::with(['difficulty', 'course:id,code,name'])
            ->withCount('testcases')
            ->when($request->query('course'), fn ($q, $c) => $q->where('course_id', $c))
            ->when($request->query('search'), fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Problems/Index', [
            'problems' => $problems,
            'courses' => Course::orderBy('code')->get(['id', 'code', 'name']),
            'filters' => $request->only('course', 'search'),
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('Admin/Problems/Form', $this->formProps() + [
            'problem' => null,
            'preselectedCourse' => $request->integer('course') ?: null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $request->validate(['testcases_file' => 'nullable|file|mimes:csv,txt|max:10240']);

        // Parse the test cases first so a bad file doesn't leave a half-created problem behind.
        $cases = null;
        if ($request->hasFile('testcases_file')) {
            $parsed = TestcaseCsv::parse($request->file('testcases_file')->getRealPath());
            if ($parsed['errors']) {
                throw ValidationException::withMessages(['testcases_file' => array_slice($parsed['errors'], 0, 10)]);
            }
            $cases = $parsed['rows'];
        }

        $problem = DB::transaction(function () use ($data, $cases) {
            $problem = new Problem();
            $this->fill($problem, $data);
            foreach (array_chunk($cases ?? [], 200) as $chunk) {
                $problem->testcases()->createMany($chunk);
            }
            return $problem;
        });

        // Always land on the Tests page: either it confirms the import, or it asks for the upload.
        return to_route('admin.problems.testcases', $problem)->with('success', $cases
            ? 'Problem created with ' . count($cases) . ' test case(s).'
            : 'Problem created. Students cannot be judged until you upload its test cases below.');
    }

    public function edit(Problem $problem)
    {
        $problem->load(['examples', 'constraints', 'hints', 'scaffholdings', 'topics:id']);

        return Inertia::render('Admin/Problems/Form', $this->formProps() + [
            'preselectedCourse' => null,
            'problem' => [
                'id' => $problem->id,
                'course_id' => $problem->course_id,
                'name' => $problem->name,
                'difficulty_id' => $problem->difficulty_id,
                'description' => $problem->description,
                'is_published' => (bool) $problem->is_published,
                'time_limit_ms' => $problem->time_limit_ms,
                'memory_limit_kb' => $problem->memory_limit_kb,
                'topic_ids' => $problem->topics->pluck('id'),
                'examples' => $problem->examples->map(fn ($e) => [
                    'input' => $e->input, 'output' => $e->output, 'explaination' => $e->explaination ?? '',
                ]),
                'constraints' => $problem->constraints->pluck('constraint'),
                'hints' => $problem->hints->sortBy('hint_number')->pluck('brief')->values(),
                'scaffolds' => $problem->scaffholdings->pluck('scaffholding', 'language_id'),
                'testcase_total' => $problem->testcases()->count(),
                'testcase_samples' => $problem->testcases()->where('is_trivial', true)->count(),
            ],
        ]);
    }

    public function update(Request $request, Problem $problem)
    {
        $data = $this->validated($request, $problem);
        DB::transaction(fn () => $this->fill($problem, $data));
        return back()->with('success', 'Problem saved.');
    }

    public function destroy(Problem $problem)
    {
        DB::transaction(function () use ($problem) {
            $problem->examples()->delete();
            $problem->constraints()->delete();
            $problem->hints()->delete();
            $problem->scaffholdings()->delete();
            $problem->testcases()->delete();
            $problem->topics()->detach();
            $problem->similarProblems()->detach();
            $problem->submissions()->delete();
            DB::table('explored_problems')->where('problem_id', $problem->id)->delete();
            $problem->delete();
        });
        return to_route('admin.problems.index')->with('success', 'Problem deleted.');
    }

    private function formProps(): array
    {
        return [
            'courses' => Course::with('topics:id,course_id,name')->orderBy('code')->get(['id', 'code', 'name']),
            'difficulties' => Difficulty::all(),
            'languages' => config('judge.languages'),
        ];
    }

    private function validated(Request $request, ?Problem $problem = null): array
    {
        $langIds = collect(config('judge.languages'))->pluck('id')->all();

        return $request->validate([
            'course_id' => 'required|exists:courses,id',
            'name' => ['required', 'string', 'max:127', Rule::unique('problems', 'name')->ignore($problem?->id)],
            'difficulty_id' => 'required|exists:difficulties,id',
            'description' => 'required|string|max:50000',
            'is_published' => 'boolean',
            'time_limit_ms' => 'required|integer|min:100|max:15000',
            'memory_limit_kb' => 'required|integer|min:16384|max:1048576',
            'topic_ids' => 'array',
            'topic_ids.*' => 'integer|exists:topics,id',
            'examples' => 'array|max:10',
            'examples.*.input' => 'required|string|max:5000',
            'examples.*.output' => 'required|string|max:5000',
            'examples.*.explaination' => 'nullable|string|max:5000',
            'constraints' => 'array|max:20',
            'constraints.*' => 'required|string|max:255',
            'hints' => 'array|max:10',
            'hints.*' => 'required|string|max:2000',
            'scaffolds' => 'array',
            'scaffolds.*' => 'nullable|string|max:20000',
        ]);
    }

    private function fill(Problem $problem, array $d): void
    {
        $problem->fill([
            'course_id' => $d['course_id'],
            'name' => $d['name'],
            'description' => $d['description'],
            'is_published' => $d['is_published'] ?? true,
            'time_limit_ms' => $d['time_limit_ms'],
            'memory_limit_kb' => $d['memory_limit_kb'],
        ]);
        $problem->difficulty_id = $d['difficulty_id'];
        $problem->tc_parameters = $problem->tc_parameters ?? '';
        $problem->save();

        // Only topics that belong to the chosen course are attached
        $topicIds = Topic::whereIn('id', $d['topic_ids'] ?? [])->where('course_id', $d['course_id'])->pluck('id');
        $problem->topics()->sync($topicIds);

        $problem->examples()->delete();
        $problem->examples()->saveMany(collect($d['examples'] ?? [])->map(fn ($e) => new Example([
            'input' => $e['input'], 'output' => $e['output'], 'explaination' => $e['explaination'] ?? null,
        ]))->all());

        $problem->constraints()->delete();
        $problem->constraints()->saveMany(collect($d['constraints'] ?? [])->map(function ($c) {
            $m = new Constraint();
            $m->constraint = $c;
            return $m;
        })->all());

        $problem->hints()->delete();
        $problem->hints()->saveMany(collect($d['hints'] ?? [])->values()->map(function ($h, $i) {
            $m = new Hint();
            $m->hint_number = $i;
            $m->brief = $h;
            return $m;
        })->all());

        $valid = collect(config('judge.languages'))->pluck('id')->map(fn ($i) => (string) $i);
        $problem->scaffholdings()->delete();
        $problem->scaffholdings()->saveMany(collect($d['scaffolds'] ?? [])
            ->filter(fn ($code, $lang) => $valid->contains((string) $lang) && trim((string) $code) !== '')
            ->map(function ($code, $lang) {
                $m = new Scaffholding();
                $m->language_id = $lang;
                $m->scaffholding = $code;
                return $m;
            })->values()->all());
    }
}
