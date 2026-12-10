<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Solved-problem statistics shared by the admin, faculty and student dashboards. */
class Progress
{
    /** Students a faculty member is responsible for (explicit mapping, or matching a course assignment). */
    public static function studentsOfFaculty(User $faculty, ?int $courseId = null): Builder
    {
        $assignments = $faculty->assignments()->when($courseId, fn ($q) => $q->where('course_id', $courseId))->get();

        return User::query()->where('role', 'student')->where(function ($q) use ($faculty, $assignments, $courseId) {
            $q->whereIn('users.id', fn ($s) => $s->select('student_id')->from('faculty_student')->where('faculty_id', $faculty->id)
                ->when($courseId, fn ($s) => $s->whereIn('student_id', fn ($c) => $c->select('user_id')->from('course_user')->where('course_id', $courseId))));
            foreach ($assignments as $a) {
                $q->orWhere(function ($w) use ($a) {
                    $w->whereIn('users.id', fn ($s) => $s->select('user_id')->from('course_user')->where('course_id', $a->course_id));
                    foreach (['dept', 'year', 'section'] as $col) {
                        if ($a->$col !== null && $a->$col !== '') $w->where("users.$col", $a->$col);
                    }
                });
            }
        });
    }

    /**
     * Attach easy/medium/hard/total solved counts to each student.
     * @param Collection<int, User> $students
     * @return Collection<int, array>
     */
    public static function withCounts(Collection $students, ?int $courseId = null): Collection
    {
        $counts = DB::table('explored_problems as ep')
            ->join('problems as p', 'p.id', '=', 'ep.problem_id')
            ->where('ep.status', 'solved')
            ->whereIn('ep.user_id', $students->pluck('id'))
            ->when($courseId, fn ($q) => $q->where('p.course_id', $courseId))
            ->groupBy('ep.user_id', 'p.difficulty_id')
            ->selectRaw('ep.user_id, p.difficulty_id, COUNT(*) as n')
            ->get()->groupBy('user_id');

        return $students->map(function (User $s) use ($counts) {
            $by = ($counts[$s->id] ?? collect())->pluck('n', 'difficulty_id');
            $easy = (int) ($by[1] ?? 0); $medium = (int) ($by[2] ?? 0); $hard = (int) ($by[3] ?? 0);
            return [
                'id' => $s->id, 'reg_no' => $s->reg_no, 'name' => $s->name, 'email' => $s->email,
                'dept' => $s->dept, 'year' => $s->year, 'section' => $s->section,
                'easy' => $easy, 'medium' => $medium, 'hard' => $hard, 'total' => $easy + $medium + $hard,
            ];
        });
    }

    /** Sorted best-first and numbered (ties share a rank). */
    public static function rank(Collection $rows): Collection
    {
        $sorted = $rows->sortBy([['total', 'desc'], ['hard', 'desc'], ['medium', 'desc'], ['name', 'asc']])->values();
        $rank = 0; $prev = null;
        return $sorted->map(function ($r, $i) use (&$rank, &$prev) {
            $key = $r['total'] . '-' . $r['hard'] . '-' . $r['medium'];
            if ($key !== $prev) { $rank = $i + 1; $prev = $key; }
            return $r + ['rank' => $rank];
        });
    }

    /** Published problems per difficulty for one course (or all). */
    public static function problemTotals(?int $courseId = null): array
    {
        $by = DB::table('problems')->where('is_published', true)
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->groupBy('difficulty_id')->selectRaw('difficulty_id, COUNT(*) n')->pluck('n', 'difficulty_id');
        return ['easy' => (int) ($by[1] ?? 0), 'medium' => (int) ($by[2] ?? 0), 'hard' => (int) ($by[3] ?? 0), 'total' => (int) $by->sum()];
    }

    /** Daily submission counts for the last year: [ 'YYYY-MM-DD' => ['total'=>n, 'accepted'=>n] ]. */
    public static function heatmap(User $user): array
    {
        return DB::table('submissions')->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(364)->startOfDay())
            ->selectRaw("date(created_at) as d, COUNT(*) as total, SUM(CASE WHEN status = 'right' THEN 1 ELSE 0 END) as accepted")
            ->groupBy('d')->get()
            ->mapWithKeys(fn ($r) => [$r->d => ['total' => (int) $r->total, 'accepted' => (int) $r->accepted]])->all();
    }

    /** Every student in the query, with counts, ranked. Optionally scoped to one course's problems. */
    public static function board(Builder $students, ?int $courseId = null): Collection
    {
        $list = $students->orderBy('name')->get(['users.id', 'reg_no', 'name', 'email', 'dept', 'year', 'section']);
        return self::rank(self::withCounts($list, $courseId));
    }

    /** Apply the year / dept / section / search filters used on the admin and faculty tables. */
    public static function filter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['year'] ?? null, fn ($q, $v) => $q->where('users.year', $v))
            ->when($f['dept'] ?? null, fn ($q, $v) => $q->where('users.dept', $v))
            ->when($f['section'] ?? null, fn ($q, $v) => $q->where('users.section', $v))
            ->when($f['search'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('users.name', 'like', "%$v%")->orWhere('users.reg_no', 'like', "%$v%")->orWhere('users.email', 'like', "%$v%")));
    }

    /** Distinct values for the filter dropdowns. */
    public static function filterOptions(Builder $students): array
    {
        $rows = (clone $students)->reorder()->get(['users.year', 'users.dept', 'users.section']);
        $uniq = fn ($col) => $rows->pluck($col)->filter(fn ($v) => $v !== null && $v !== '')->unique()->sort()->values();
        return ['years' => $uniq('year'), 'depts' => $uniq('dept'), 'sections' => $uniq('section')];
    }

    public static function paginate(Collection $rows, int $perPage, \Illuminate\Http\Request $request): \Illuminate\Pagination\LengthAwarePaginator
    {
        $page = max(1, (int) $request->query('page', 1));
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    /** CSV download that Excel opens cleanly (UTF-8 BOM, formula-injection guarded). */
    public static function csv(string $filename, array $header, iterable $rows): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $safe = fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $v : $v;
        return response()->streamDownload(function () use ($header, $rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            foreach ($rows as $r) fputcsv($out, array_map($safe, $r));
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
