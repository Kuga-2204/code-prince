<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Difficulty;
use App\Models\Problem;
use App\Models\Submission;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProblemController extends Controller
{
    /** Student dashboard: my courses with progress. */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        if ($user->isAdmin()) return to_route('admin.dashboard');
        if ($user->isFaculty()) return to_route('faculty.home');

        $courseIds = $user->accessibleCourseIds();
        $solved = $user->exploredProblems()->wherePivot('status', 'solved')->pluck('problems.id');

        $courses = Course::whereIn('id', $courseIds)->orderBy('code')->get()->map(function ($course) use ($solved) {
            $ids = $course->problems()->where('is_published', true)->pluck('id');
            return [
                'id' => $course->id,
                'code' => $course->code,
                'name' => $course->name,
                'description' => $course->description,
                'total' => $ids->count(),
                'solved' => $ids->intersect($solved)->count(),
            ];
        });

        return Inertia::render('Dashboard', [
            'courses' => $courses,
            'recent' => Submission::with('problem:id,name')
                ->where('user_id', $user->id)->latest()->limit(8)
                ->get(['id', 'problem_id', 'language_id', 'status', 'created_at']),
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $courseIds = $user->accessibleCourseIds();

        $problems = Problem::with(['difficulty', 'course:id,code,name', 'topics:id,name'])
            ->whereIn('course_id', $courseIds)
            ->when(!$user->is_admin, fn ($q) => $q->where('is_published', true))
            ->when($request->query('course'), fn ($q, $v) => $q->where('course_id', $v))
            ->when($request->query('difficulty'), fn ($q, $v) => $q->where('difficulty_id', $v))
            ->when($request->query('topic'), fn ($q, $v) => $q->whereHas('topics', fn ($t) => $t->where('topics.id', $v)))
            ->when($request->query('search'), fn ($q, $v) => $q->where('name', 'like', "%$v%"))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $status = $user->exploredProblems()
            ->whereIn('problems.id', $problems->pluck('id'))
            ->get()->mapWithKeys(fn ($p) => [$p->id => $p->pivot->status]);

        $problems->getCollection()->transform(function ($p) use ($status) {
            $p->status = $status[$p->id] ?? null;
            return $p;
        });

        $courses = Course::whereIn('id', $courseIds)->with('topics:id,course_id,name')->orderBy('code')->get(['id', 'code', 'name']);

        return Inertia::render('ProblemSet', [
            'problems' => $problems,
            'courses' => $courses,
            'difficulties' => Difficulty::all(),
            'filters' => $request->only('course', 'difficulty', 'topic', 'search'),
        ]);
    }

    public function show(Request $request, Problem $problem)
    {
        abort_unless($request->user()->canAccessProblem($problem), 403, 'You are not enrolled in this course.');

        $problem->load([
            'difficulty', 'course:id,code,name', 'topics:id,name',
            'examples', 'constraints', 'hints',
            'testcases' => fn ($q) => $q->where('is_trivial', true)->select('id', 'problem_id', 'testcase', 'expected_output'),
        ]);

        return Inertia::render('EditorPage', [
            'problem' => $problem->makeHidden(['tc_parameters']),
            'scaffolds' => $problem->scaffholdings()->pluck('scaffholding', 'language_id'),
            'languages' => config('judge.languages'),
            'status' => optional($request->user()->exploredProblems()->where('problems.id', $problem->id)->first())->pivot?->status,
        ]);
    }
}
