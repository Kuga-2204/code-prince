<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use App\Services\Progress;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;

class ProgressController extends Controller
{
    /** Student dashboard: course-wise progress, daily heat map, per-course leaderboard with rank. */
    public function index(Request $request)
    {
        $user = $request->user();
        $courses = Course::whereIn('id', $user->accessibleCourseIds())->orderBy('code')->get(['id', 'code', 'name']);

        $mine = Progress::withCounts(collect([$user]))->first();
        $perCourse = $courses->map(function ($c) use ($user) {
            $counts = Progress::withCounts(collect([$user]), $c->id)->first();
            return ['id' => $c->id, 'code' => $c->code, 'name' => $c->name,
                'solved' => Arr::only($counts, ['easy', 'medium', 'hard', 'total']),
                'totals' => Progress::problemTotals($c->id)];
        });

        $selected = $courses->firstWhere('id', (int) $request->query('course')) ?? $courses->first();
        $board = null;
        if ($selected) {
            $all = Progress::board(User::where('role', 'student')->whereIn('users.id', fn ($s) => $s->select('user_id')->from('course_user')->where('course_id', $selected->id)), $selected->id);
            $me = $all->firstWhere('id', $user->id);
            $board = [
                'course' => $selected->only('id', 'code', 'name'),
                'size' => $all->count(),
                'rank' => $me['rank'] ?? null,
                'top' => $all->take(10)->map(fn ($r) => Arr::only($r, ['id', 'name', 'dept', 'section', 'easy', 'medium', 'hard', 'total', 'rank']))->values(),
                'me' => $me ? Arr::only($me, ['id', 'name', 'dept', 'section', 'easy', 'medium', 'hard', 'total', 'rank']) : null,
            ];
        }

        return Inertia::render('Progress', [
            'overall' => Arr::only($mine, ['easy', 'medium', 'hard', 'total']),
            'courses' => $perCourse,
            'heatmap' => Progress::heatmap($user),
            'board' => $board,
            'courseOptions' => $courses,
        ]);
    }
}
