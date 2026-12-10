<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CourseController extends Controller
{
    public function show(Request $request, Course $course)
    {
        $user = $request->user();
        abort_unless($user->accessibleCourseIds()->contains($course->id), 403, 'You are not enrolled in this course.');

        $status = $user->exploredProblems()->get()->mapWithKeys(fn ($p) => [$p->id => $p->pivot->status]);

        $topics = $course->topics()->with(['problems' => function ($q) use ($user) {
            $q->where('course_id', request()->route('course')->id)
              ->when(!$user->is_admin, fn ($q) => $q->where('is_published', true))
              ->with('difficulty')->orderBy('problems.id');
        }])->orderBy('name')->get();

        $topics->each(fn ($t) => $t->problems->each(fn ($p) => $p->status = $status[$p->id] ?? null));

        $untopiced = $course->problems()
            ->when(!$user->is_admin, fn ($q) => $q->where('is_published', true))
            ->doesntHave('topics')->with('difficulty')->orderBy('id')->get()
            ->each(fn ($p) => $p->status = $status[$p->id] ?? null);

        return Inertia::render('Course', [
            'course' => $course->only('id', 'code', 'name', 'description'),
            'topics' => $topics,
            'untopiced' => $untopiced,
        ]);
    }
}
