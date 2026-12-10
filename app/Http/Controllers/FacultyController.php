<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\Progress;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FacultyController extends Controller
{
    /** Courses mapped to this faculty member. */
    public function home(Request $request)
    {
        $user = $request->user();
        $courses = Course::whereIn('id', $user->accessibleCourseIds())->orderBy('code')->get()->map(function ($c) use ($user) {
            return [
                'id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'description' => $c->description,
                'students' => Progress::studentsOfFaculty($user, $c->id)->whereIn('users.id', fn ($s) => $s->select('user_id')->from('course_user')->where('course_id', $c->id))->count(),
                'problems' => $c->problems()->where('is_published', true)->count(),
                'classes' => $user->assignments->where('course_id', $c->id)->map(fn ($a) => trim(implode(' ', array_filter([$a->dept, $a->year ? "Yr {$a->year}" : null, $a->section ? "Sec {$a->section}" : null]))) ?: 'All students')->values(),
            ];
        });

        return Inertia::render('Faculty/Home', ['courses' => $courses]);
    }

    /** Course dashboard: summary + student progress table + leaderboard. */
    public function course(Request $request, Course $course)
    {
        $user = $request->user();
        [$rows, $base] = $this->rows($request, $course);
        $filters = $request->only('year', 'dept', 'section', 'search');

        $totals = Progress::problemTotals($course->id);
        return Inertia::render('Faculty/Course', [
            'course' => $course->only('id', 'code', 'name'),
            'students' => Progress::paginate($rows, 25, $request),
            'summary' => [
                'count' => $rows->count(),
                'active' => $rows->where('total', '>', 0)->count(),
                'avg' => $rows->count() ? round($rows->avg('total'), 1) : 0,
                'easy' => $rows->sum('easy'), 'medium' => $rows->sum('medium'), 'hard' => $rows->sum('hard'),
                'problems' => $totals,
            ],
            'top' => $rows->take(5)->values(),
            'filters' => $filters,
            'options' => Progress::filterOptions($base),
        ]);
    }

    /** Report: reg, name, solved easy/medium/hard, total (CSV that opens in Excel). */
    public function report(Request $request, Course $course)
    {
        [$rows] = $this->rows($request, $course);
        $name = 'report-' . preg_replace('/[^A-Za-z0-9_-]/', '', $course->code) . '-' . now()->format('Ymd') . '.csv';

        return Progress::csv($name,
            ['Reg No', 'Student Name', 'Dept', 'Year', 'Section', 'Easy', 'Medium', 'Hard', 'Total Solved'],
            $rows->sortBy('reg_no', SORT_NATURAL)->map(fn ($r) => [$r['reg_no'], $r['name'], $r['dept'], $r['year'], $r['section'], $r['easy'], $r['medium'], $r['hard'], $r['total']]));
    }

    private function rows(Request $request, Course $course): array
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->accessibleCourseIds()->contains($course->id), 403, 'This course is not mapped to you.');

        $base = $user->isAdmin()
            ? \App\Models\User::where('role', 'student')
            : Progress::studentsOfFaculty($user, $course->id);
        $base->whereIn('users.id', fn ($s) => $s->select('user_id')->from('course_user')->where('course_id', $course->id));

        $rows = Progress::board(Progress::filter(clone $base, $request->only('year', 'dept', 'section', 'search')), $course->id);
        return [$rows, $base];
    }
}
