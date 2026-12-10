<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseFaculty;
use App\Models\User;
use App\Mail\AccountCreated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Bulk-creates students / faculty from parsed spreadsheet rows. Re-uploading updates existing people. */
class Roster
{
    /** @return array{created:int, updated:int, errors:array<int,string>} */
    public static function importStudents(array $rows): array
    {
        $out = ['created' => 0, 'updated' => 0, 'mailed' => 0, 'errors' => []];
        $courses = Course::pluck('id', 'code')->mapWithKeys(fn ($id, $c) => [strtolower($c) => $id]);
        $faculty = User::where('role', 'faculty')->pluck('id', 'faculty_id')->mapWithKeys(fn ($id, $f) => [strtolower($f) => $id]);

        if ($rows && !array_key_exists('courses', $rows[0])) {
            $out['errors'][] = 'No "Courses" column was recognised, so nobody was enrolled in a course. Name the column "Courses" (course codes separated by commas) and upload again.';
        }

        foreach ($rows as $i => $r) {
            $line = $i + 2;
            $reg = $r['reg_no'] ?? '';
            $email = strtolower($r['email'] ?? '');
            if ($reg === '' || ($r['name'] ?? '') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $out['errors'][] = "Row $line: reg no, name and a valid email are required.";
                continue;
            }

            $user = User::where('reg_no', $reg)->first() ?? User::where('email', $email)->first();
            if ($user && $user->role !== 'student') {
                $out['errors'][] = "Row $line: $email already belongs to a {$user->role} account.";
                continue;
            }
            $clash = User::where('email', $email)->where('id', '!=', $user?->id)->exists();
            if ($clash) {
                $out['errors'][] = "Row $line: email $email is used by another account.";
                continue;
            }

            DB::transaction(function () use (&$out, $user, $r, $reg, $email, $courses, $faculty, $line) {
                $new = !$user;
                $password = null;
                if (!$user) { $password = Str::password(10, symbols: false); $user = new User(['password' => $password]); }
                $user->fill([
                    'name' => $r['name'], 'email' => $email, 'reg_no' => $reg,
                    'dept' => self::nullable($r['dept'] ?? ''), 'year' => self::year($r['year'] ?? ''),
                    'section' => self::nullable($r['section'] ?? ''), 'phone' => self::nullable($r['phone'] ?? ''),
                ]);
                $user->role = 'student';
                $user->save();
                $new ? $out['created']++ : $out['updated']++;
                if ($password) self::sendCredentials($user, $password, $out, $line);

                if (($r['courses'] ?? '') !== '') {
                    [$ids, $unknown] = self::resolve($r['courses'], $courses);
                    $user->courses()->sync($ids);
                    if ($unknown) $out['errors'][] = "Row $line: unknown course code(s): " . implode(', ', $unknown);
                }
                if (($r['faculties'] ?? '') !== '') {
                    [$ids, $unknown] = self::resolve($r['faculties'], $faculty);
                    $user->mappedFaculty()->sync($ids);
                    if ($unknown) $out['errors'][] = "Row $line: unknown faculty id(s): " . implode(', ', $unknown) . ' (upload faculty first)';
                }
            });
        }
        return $out;
    }

    /** One row per faculty + course (+ dept/year/section); the sheet replaces that faculty's previous assignments. */
    public static function importFaculty(array $rows): array
    {
        $out = ['created' => 0, 'updated' => 0, 'mailed' => 0, 'errors' => []];
        $courses = Course::pluck('id', 'code')->mapWithKeys(fn ($id, $c) => [strtolower($c) => $id]);
        $seen = [];
        if ($rows && !array_key_exists('courses', $rows[0])) {
            $out['errors'][] = 'No "Course Handled" column was recognised, so no courses were assigned. Name the column "Course Handled" and upload again.';
        }

        DB::transaction(function () use ($rows, $courses, &$out, &$seen) {
            foreach ($rows as $i => $r) {
                $line = $i + 2;
                $fid = $r['faculty_id'] ?? '';
                $email = strtolower($r['email'] ?? '');
                if ($fid === '' || ($r['name'] ?? '') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $out['errors'][] = "Row $line: faculty id, name and a valid email are required.";
                    continue;
                }

                $user = User::where('faculty_id', $fid)->first() ?? User::where('email', $email)->first();
                if ($user && $user->role !== 'faculty') {
                    $out['errors'][] = "Row $line: $email already belongs to a {$user->role} account.";
                    continue;
                }
                if (User::where('email', $email)->where('id', '!=', $user?->id)->exists()) {
                    $out['errors'][] = "Row $line: email $email is used by another account.";
                    continue;
                }

                if (!isset($seen[$fid])) {
                    $new = !$user;
                    $password = null;
                    if (!$user) { $password = Str::password(10, symbols: false); $user = new User(['password' => $password]); }
                    $user->fill(['name' => $r['name'], 'email' => $email, 'faculty_id' => $fid, 'phone' => self::nullable($r['phone'] ?? ''), 'dept' => self::nullable($r['dept'] ?? '')]);
                    $user->role = 'faculty';
                    $user->save();
                    $new ? $out['created']++ : $out['updated']++;
                    if ($password) self::sendCredentials($user, $password, $out, $line);
                    $user->assignments()->delete();
                    $seen[$fid] = $user;
                }

                [$ids, $unknown] = self::resolve($r['courses'] ?? '', $courses);
                if ($unknown) $out['errors'][] = "Row $line: unknown course code(s): " . implode(', ', $unknown);
                foreach ($ids as $cid) {
                    CourseFaculty::firstOrCreate([
                        'user_id' => $seen[$fid]->id, 'course_id' => $cid,
                        'dept' => self::nullable($r['dept'] ?? ''), 'year' => self::year($r['year'] ?? ''), 'section' => self::nullable($r['section'] ?? ''),
                    ]);
                }
            }
        });
        return $out;
    }

    /** Sends the login email; returns false (and logs) instead of throwing when mail is down. */
    public static function mailPassword(User $user, string $password): bool
    {
        try {
            Mail::to($user->email)->send(new AccountCreated($user, $password));
            return true;
        } catch (\Throwable $e) {
            Log::warning("Credential mail failed for {$user->email}: " . $e->getMessage());
            return false;
        }
    }

    /** Emails the temporary password; a mail failure never aborts the import. */
    private static function sendCredentials(User $user, string $password, array &$out, int $line): void
    {
        try {
            Mail::to($user->email)->send(new AccountCreated($user, $password));
            $out['mailed']++;
        } catch (\Throwable $e) {
            Log::warning("Credential mail failed for {$user->email}: " . $e->getMessage());
            $out['errors'][] = "Row $line: account created but the email to {$user->email} could not be sent.";
        }
    }

    /** @return array{0: array<int,int>, 1: array<int,string>} ids and unknown tokens */
    private static function resolve(string $cell, $lookup): array
    {
        $ids = $unknown = [];
        foreach (preg_split('/[,;\/\n|]+/', $cell) as $tok) {
            $tok = trim($tok);
            if ($tok === '') continue;
            isset($lookup[strtolower($tok)]) ? $ids[] = $lookup[strtolower($tok)] : $unknown[] = $tok;
        }
        return [array_values(array_unique($ids)), $unknown];
    }

    private static function nullable(string $v): ?string
    {
        return trim($v) === '' ? null : trim($v);
    }

    /** "2", "2nd", "II", "Second" -> 2 */
    public static function year(string $v): ?int
    {
        $v = strtolower(trim($v));
        if ($v === '') return null;
        if (preg_match('/\d+/', $v, $m)) return (int) $m[0];
        return ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, 'first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4][$v] ?? null;
    }
}
