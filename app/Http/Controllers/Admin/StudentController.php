<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\Progress;
use App\Services\Roster;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class StudentController extends Controller
{
    /** Student roster + progress + leaderboard, filterable by year / dept / section / faculty id. */
    public function index(Request $request)
    {
        $filters = $request->only('year', 'dept', 'section', 'faculty', 'course', 'search');
        $base = User::query()->where('role', 'student');

        $faculty = ($filters['faculty'] ?? null) ? User::where('role', 'faculty')->where('faculty_id', $filters['faculty'])->first() : null;
        $query = $faculty ? Progress::studentsOfFaculty($faculty, $filters['course'] ?? null) : clone $base;
        if (($filters['course'] ?? null) && !$faculty) {
            $query->whereIn('users.id', fn ($s) => $s->select('user_id')->from('course_user')->where('course_id', $filters['course']));
        }

        $rows = Progress::board(Progress::filter($query, $filters), $filters['course'] ?? null);

        return Inertia::render('Admin/Students/Index', [
            'students' => Progress::paginate($rows, 25, $request),
            'summary' => [
                'count' => $rows->count(),
                'solved' => $rows->sum('total'),
                'active' => $rows->where('total', '>', 0)->count(),
            ],
            'filters' => $filters,
            'options' => Progress::filterOptions($base) + [
                'courses' => Course::orderBy('code')->get(['id', 'code', 'name']),
                'faculty' => User::where('role', 'faculty')->orderBy('name')->get(['id', 'faculty_id', 'name']),
            ],
            'unknownFaculty' => ($filters['faculty'] ?? null) && !$faculty,
        ]);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:5120']);
        set_time_limit(300);

        try {
            $rows = SpreadsheetReader::read($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        if (!$rows) return back()->withErrors(['file' => 'The sheet is empty. Row 1 must be the column headings.']);

        $r = Roster::importStudents($rows);
        return back()->with('success', "{$r['created']} student(s) created, {$r['updated']} updated. {$r['mailed']} login email(s) sent.")
            ->with('import_errors', array_slice($r['errors'], 0, 50));
    }

    public function template()
    {
        return Progress::csv('students-template.csv',
            ['Reg No', 'Name', 'Year', 'Dept', 'Section', 'Gmail Id', 'Phone No', 'Courses (codes)', 'Faculty Ids'],
            [['21CS001', 'Asha Kumar', '2', 'CSE', 'A', 'asha@gmail.com', '9876543210', 'CS101,CS102', 'F001']]);
    }

    /** JSON for the edit dialog. */
    public function show(User $user)
    {
        abort_unless($user->role === 'student', 404);
        return response()->json($user->only('id', 'reg_no', 'name', 'email', 'dept', 'year', 'section', 'phone') + [
            'course_ids' => $user->courses()->pluck('courses.id'),
            'faculty_ids' => $user->mappedFaculty()->pluck('users.id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $password = Str::password(10, symbols: false);

        $user = DB::transaction(function () use ($data, $password) {
            $user = new User(collect($data)->except(['course_ids', 'faculty_ids'])->all() + ['password' => $password]);
            $user->role = 'student';
            $user->save();
            $user->courses()->sync($data['course_ids'] ?? []);
            $user->mappedFaculty()->sync($data['faculty_ids'] ?? []);
            return $user;
        });

        $sent = Roster::mailPassword($user, $password);
        return back()->with($sent ? 'success' : 'error', $sent
            ? "Student created. Login details were emailed to {$user->email}."
            : "Student created, but the email to {$user->email} could not be sent. Use \"Reset password\" to try again.");
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'student', 404);
        $data = $this->validated($request, $user);

        DB::transaction(function () use ($user, $data) {
            $user->fill(collect($data)->except(['course_ids', 'faculty_ids'])->all())->save();
            $user->courses()->sync($data['course_ids'] ?? []);
            $user->mappedFaculty()->sync($data['faculty_ids'] ?? []);
        });
        return back()->with('success', 'Student updated.');
    }

    public function destroy(User $user)
    {
        abort_unless($user->role === 'student', 404);
        DB::transaction(function () use ($user) {
            DB::table('submissions')->where('user_id', $user->id)->delete();
            DB::table('explored_problems')->where('user_id', $user->id)->delete();
            $user->delete();   // course / faculty links cascade
        });
        return back()->with('success', 'Student deleted.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'reg_no' => ['required', 'string', 'max:32', Rule::unique('users', 'reg_no')->ignore($user?->id)],
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'dept' => 'nullable|string|max:64',
            'year' => 'nullable|integer|min:1|max:10',
            'section' => 'nullable|string|max:16',
            'phone' => 'nullable|string|max:20',
            'course_ids' => 'array',
            'course_ids.*' => 'integer|exists:courses,id',
            'faculty_ids' => 'array',
            'faculty_ids.*' => ['integer', Rule::exists('users', 'id')->where('role', 'faculty')],
        ]);
    }
}
