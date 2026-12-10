<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CourseController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Courses/Index', [
            'courses' => Course::withCount(['students', 'problems', 'topics'])->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $course = Course::create($data);
        return to_route('admin.courses.show', $course)->with('success', 'Course created.');
    }

    public function show(Course $course)
    {
        return Inertia::render('Admin/Courses/Show', [
            'course' => $course,
            'topics' => $course->topics()->withCount('problems')->orderBy('name')->get(),
            'problems' => $course->problems()->with('difficulty')->withCount('testcases')->orderBy('id')->get(['id', 'name', 'difficulty_id', 'is_published', 'course_id']),
            'students' => $course->students()->orderBy('name')->get(['users.id', 'name', 'email']),
        ]);
    }

    public function update(Request $request, Course $course)
    {
        $course->update($this->validated($request, $course));
        return back()->with('success', 'Course updated.');
    }

    public function destroy(Course $course)
    {
        $course->delete();
        return to_route('admin.courses.index')->with('success', 'Course deleted.');
    }

    /** Add students by pasted emails or an uploaded .csv (one email per row, optional "email" header). */
    public function addStudents(Request $request, Course $course)
    {
        $request->validate([
            'emails' => 'nullable|string|max:200000',
            'file' => 'nullable|file|mimes:csv,txt|max:2048',
        ]);

        $raw = (string) $request->input('emails', '');
        if ($request->hasFile('file')) {
            $raw .= "\n" . file_get_contents($request->file('file')->getRealPath());
        }

        $emails = collect(preg_split('/[\s,;]+/', strtolower($raw)))
            ->map(fn ($e) => trim($e, " \t\n\r\0\x0B\"'\xEF\xBB\xBF"))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()->values();

        if ($emails->isEmpty()) {
            return back()->withErrors(['emails' => 'No valid email addresses found.']);
        }

        $users = User::whereIn('email', $emails)->where('is_admin', false)->get(['id', 'email']);
        $course->students()->syncWithoutDetaching($users->pluck('id'));

        $missing = $emails->diff($users->pluck('email'));
        $msg = $users->count() . ' student(s) enrolled.';
        if ($missing->isNotEmpty()) {
            $msg .= ' Not registered yet: ' . $missing->take(10)->implode(', ') . ($missing->count() > 10 ? '…' : '');
        }
        return back()->with('success', $msg);
    }

    public function removeStudent(Course $course, User $user)
    {
        $course->students()->detach($user->id);
        return back()->with('success', 'Student removed.');
    }

    public function storeTopic(Request $request, Course $course)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:127', Rule::unique('topics')->where('course_id', $course->id)],
        ]);
        $course->topics()->create($data);
        return back()->with('success', 'Topic added.');
    }

    public function destroyTopic(Topic $topic)
    {
        $topic->problems()->detach();
        $topic->delete();
        return back()->with('success', 'Topic deleted.');
    }

    private function validated(Request $request, ?Course $course = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('courses', 'code')->ignore($course?->id)],
            'name' => 'required|string|max:127',
            'description' => 'nullable|string|max:5000',
            'is_active' => 'boolean',
        ]);
    }
}
