<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Progress;
use App\Services\Roster;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FacultyController extends Controller
{
    public function index(Request $request)
    {
        $faculty = User::where('role', 'faculty')
            ->when($request->query('search'), fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('faculty_id', 'like', "%$v%")->orWhere('email', 'like', "%$v%")))
            ->with('assignments.course:id,code')
            ->orderBy('name')->paginate(25)->withQueryString();

        $faculty->getCollection()->transform(fn ($f) => [
            'id' => $f->id, 'faculty_id' => $f->faculty_id, 'name' => $f->name, 'email' => $f->email, 'phone' => $f->phone,
            'students' => Progress::studentsOfFaculty($f)->count(),
            'assignments' => $f->assignments->map(fn ($a) => [
                'course' => $a->course?->code, 'dept' => $a->dept, 'year' => $a->year, 'section' => $a->section,
            ]),
        ]);

        return Inertia::render('Admin/Faculty/Index', [
            'faculty' => $faculty, 'filters' => $request->only('search'),
            'courses' => \App\Models\Course::orderBy('code')->get(['id', 'code', 'name']),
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

        $r = Roster::importFaculty($rows);
        return back()->with('success', "{$r['created']} faculty created, {$r['updated']} updated. {$r['mailed']} login email(s) sent.")
            ->with('import_errors', array_slice($r['errors'], 0, 50));
    }

    public function show(User $user)
    {
        abort_unless($user->role === 'faculty', 404);
        return response()->json($user->only('id', 'faculty_id', 'name', 'email', 'phone', 'dept') + [
            'assignments' => $user->assignments()->get(['course_id', 'dept', 'year', 'section']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $password = Str::password(10, symbols: false);

        $user = DB::transaction(function () use ($data, $password) {
            $user = new User(collect($data)->except('assignments')->all() + ['password' => $password]);
            $user->role = 'faculty';
            $user->save();
            $this->syncAssignments($user, $data['assignments'] ?? []);
            return $user;
        });

        $sent = Roster::mailPassword($user, $password);
        return back()->with($sent ? 'success' : 'error', $sent
            ? "Faculty created. Login details were emailed to {$user->email}."
            : "Faculty created, but the email to {$user->email} could not be sent. Use \"Reset password\" to try again.");
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->role === 'faculty', 404);
        $data = $this->validated($request, $user);

        DB::transaction(function () use ($user, $data) {
            $user->fill(collect($data)->except('assignments')->all())->save();
            $this->syncAssignments($user, $data['assignments'] ?? []);
        });
        return back()->with('success', 'Faculty updated.');
    }

    public function destroy(User $user)
    {
        abort_unless($user->role === 'faculty', 404);
        $user->delete();   // assignments and student mappings cascade
        return back()->with('success', 'Faculty account removed.');
    }

    private function syncAssignments(User $user, array $rows): void
    {
        $user->assignments()->delete();
        foreach ($rows as $a) {
            $user->assignments()->create([
                'course_id' => $a['course_id'],
                'dept' => ($a['dept'] ?? '') !== '' ? $a['dept'] : null,
                'year' => ($a['year'] ?? '') !== '' ? (int) $a['year'] : null,
                'section' => ($a['section'] ?? '') !== '' ? $a['section'] : null,
            ]);
        }
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'faculty_id' => ['required', 'string', 'max:32', Rule::unique('users', 'faculty_id')->ignore($user?->id)],
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => 'nullable|string|max:20',
            'dept' => 'nullable|string|max:64',
            'assignments' => 'array|max:50',
            'assignments.*.course_id' => 'required|integer|exists:courses,id',
            'assignments.*.dept' => 'nullable|string|max:64',
            'assignments.*.year' => 'nullable|integer|min:1|max:10',
            'assignments.*.section' => 'nullable|string|max:16',
        ]);
    }

    public function template()
    {
        return Progress::csv('faculty-template.csv',
            ['Faculty Id', 'Name', 'Gmail Id', 'Mobile No', 'Course Handled (code)', 'Dept', 'Year', 'Section'],
            [['F001', 'Dr. Ravi', 'ravi@gmail.com', '9876500000', 'CS101', 'CSE', '2', 'A'],
             ['F001', 'Dr. Ravi', 'ravi@gmail.com', '9876500000', 'CS101', 'CSE', '2', 'B']]);
    }
}
