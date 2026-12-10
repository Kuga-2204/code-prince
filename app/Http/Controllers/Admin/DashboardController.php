<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Problem;
use App\Models\Submission;
use App\Models\User;
use App\Services\Progress;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'courses' => Course::count(),
                'problems' => Problem::count(),
                'students' => User::where('role', 'student')->count(),
                'faculty' => User::where('role', 'faculty')->count(),
                'submissions' => Submission::count(),
                'pending' => Submission::whereIn('status', ['processing', 'queued'])->count(),
            ],
            'leaders' => Progress::board(User::where('role', 'student'))->take(10)->values(),
            'courseProgress' => Course::withCount('students')->orderBy('code')->get()->map(function ($c) {
                $rows = Progress::withCounts($c->students()->get(['users.id', 'reg_no', 'name', 'email', 'dept', 'year', 'section']), $c->id);
                return ['id' => $c->id, 'code' => $c->code, 'name' => $c->name, 'students' => $c->students_count,
                    'active' => $rows->where('total', '>', 0)->count(), 'avg' => $rows->count() ? round($rows->avg('total'), 1) : 0,
                    'problems' => Progress::problemTotals($c->id)['total']];
            }),
            'recent' => Submission::with(['user:id,name', 'problem:id,name'])
                ->latest()->limit(10)->get(['id', 'user_id', 'problem_id', 'status', 'created_at']),
        ]);
    }
}
