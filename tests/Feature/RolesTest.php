<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Difficulty;
use App\Models\Problem;
use App\Models\User;
use App\Services\SpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        $u = User::factory()->make($extra);
        $u->role = $role;
        $u->save();
        return $u;
    }

    /** Builds a minimal real .xlsx (shared strings + one sheet). */
    private function xlsx(array $rows): UploadedFile
    {
        $strings = [];
        $sheet = '';
        foreach ($rows as $r => $row) {
            $sheet .= '<row r="' . ($r + 1) . '">';
            foreach ($row as $c => $v) {
                $ref = chr(65 + $c) . ($r + 1);
                if (is_int($v)) { $sheet .= "<c r=\"$ref\"><v>$v</v></c>"; continue; }
                $strings[] = $v;
                $sheet .= "<c r=\"$ref\" t=\"s\"><v>" . (count($strings) - 1) . '</v></c>';
            }
            $sheet .= '</row>';
        }
        $ss = '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . implode('', array_map(fn ($s) => '<si><t>' . htmlspecialchars($s) . '</t></si>', $strings)) . '</sst>';
        $ws = '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheet . '</sheetData></worksheet>';

        $path = tempnam(sys_get_temp_dir(), 'x') . '.xlsx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('xl/sharedStrings.xml', $ss);
        $zip->addFromString('xl/worksheets/sheet1.xml', $ws);
        $zip->close();
        return new UploadedFile($path, 'sheet.xlsx', null, null, true);
    }

    private function solve(User $u, Problem $p): void
    {
        DB::table('explored_problems')->insert(['user_id' => $u->id, 'problem_id' => $p->id, 'status' => 'solved', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function problem(Course $c, int $difficulty): Problem
    {
        foreach ([1 => 'Easy', 2 => 'Medium', 3 => 'Hard'] as $id => $n) Difficulty::query()->find($id) ?: Difficulty::forceCreate(['id' => $id, 'difficulty' => $n]);
        $p = new Problem(['name' => 'P' . uniqid(), 'description' => 'd', 'tc_parameters' => '', 'course_id' => $c->id]);
        $p->difficulty_id = $difficulty;
        $p->save();
        return $p;
    }

    public function test_admin_imports_faculty_then_students_from_xlsx(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $admin = $this->user('admin');
        $cs = Course::create(['code' => 'CS101', 'name' => 'Intro']);

        $this->actingAs($admin)->post('/admin/faculty/import', ['file' => $this->xlsx([
            ['Faculty id', 'Name', 'Gmail id', 'Mobile no', 'Course handled', 'Dept', 'Year', 'Section'],
            ['F001', 'Dr Ravi', 'ravi@gmail.com', 9876500000, 'CS101', 'CSE', 2, 'A'],
            ['F001', 'Dr Ravi', 'ravi@gmail.com', 9876500000, 'CS101', 'CSE', 2, 'B'],
        ])])->assertSessionHas('success');

        $f = User::where('faculty_id', 'F001')->first();
        $this->assertSame('faculty', $f->role);
        $this->assertCount(2, $f->assignments);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\AccountCreated::class, fn ($m) => $m->hasTo('ravi@gmail.com') && password_verify($m->password, $f->password));

        $this->actingAs($admin)->post('/admin/students/import', ['file' => $this->xlsx([
            ['Reg. No', 'Name', 'Year', 'Dept', 'Section', 'Gmail Id', 'Phone No', 'List of courses mapped', 'List of faculties mapped'],
            ['21CS001', 'Asha', 2, 'CSE', 'A', 'asha@gmail.com', 9876543210, 'CS101', 'F001'],
            ['21CS002', 'Bad', 2, 'CSE', 'A', 'not-an-email', 1, 'CS101', ''],
            ['21CS003', 'Ghost', 2, 'CSE', 'B', 'ghost@gmail.com', 1, 'NOPE', ''],
        ])]);

        $s = User::where('reg_no', '21CS001')->first();
        $this->assertSame('student', $s->role);
        $this->assertSame('9876543210', $s->phone);
        $this->assertEquals([$cs->id], $s->courses()->pluck('courses.id')->all());
        $this->assertEquals([$f->id], $s->mappedFaculty()->pluck('users.id')->all());
        $this->assertNull(User::where('reg_no', '21CS002')->first());          // invalid email rejected
        $this->assertNotNull(User::where('reg_no', '21CS003')->first());       // created, bad course reported
    }

    public function test_reupload_updates_instead_of_duplicating(): void
    {
        $admin = $this->user('admin');
        $sheet = fn ($name) => $this->xlsx([['Reg No', 'Name', 'Gmail', 'Year'], ['R1', $name, 'r1@gmail.com', '2nd']]);
        $this->actingAs($admin)->post('/admin/students/import', ['file' => $sheet('Old')]);
        $this->actingAs($admin)->post('/admin/students/import', ['file' => $sheet('New')]);
        $this->assertSame(1, User::where('reg_no', 'R1')->count());
        $this->assertSame('New', User::where('reg_no', 'R1')->value('name'));
        $this->assertSame(2, (int) User::where('reg_no', 'R1')->value('year'));
    }

    public function test_template_headers_with_brackets_still_map_courses(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $cs = Course::create(['code' => 'CS1010E', 'name' => 'Intro']);
        $admin = $this->user('admin');
        $f = "Faculty Id,Name,Gmail Id,Mobile No,Course Handled (code),Dept,Year,Section\nF001,Test Faculty,fac@gmail.com,9876500000,CS1010E,CSE,2,A\n";
        $s = "Reg No,Name,Year,Dept,Section,Gmail Id,Phone No,Courses (codes),Faculty Ids\n21CS001,Test Student,2,CSE,A,stu@gmail.com,9876543210,CS1010E,F001\n";
        $this->actingAs($admin)->post('/admin/faculty/import', ['file' => UploadedFile::fake()->createWithContent('f.csv', $f)]);
        $this->actingAs($admin)->post('/admin/students/import', ['file' => UploadedFile::fake()->createWithContent('s.csv', $s)]);

        $stu = User::where('reg_no', '21CS001')->first();
        $this->assertEquals([$cs->id], $stu->courses()->pluck('courses.id')->all());
        $this->assertCount(1, User::where('faculty_id', 'F001')->first()->assignments);
    }

    public function test_csv_import_works_too(): void
    {
        $csv = UploadedFile::fake()->createWithContent('f.csv', "Faculty Id,Name,Email,Course\nF9,Dr Nine,nine@gmail.com,\n");
        $this->actingAs($this->user('admin'))->post('/admin/faculty/import', ['file' => $csv]);
        $this->assertNotNull(User::where('faculty_id', 'F9')->first());
    }

    public function test_no_public_signup_and_reupload_does_not_resend_password(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@y.com', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertStatus(404);

        \Illuminate\Support\Facades\Mail::fake();
        $admin = $this->user('admin');
        $sheet = fn () => $this->xlsx([['Reg No', 'Name', 'Gmail'], ['R9', 'Nine', 'nine@college.edu']]);
        $this->actingAs($admin)->post('/admin/students/import', ['file' => $sheet()]);
        $this->actingAs($admin)->post('/admin/students/import', ['file' => $sheet()]);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\AccountCreated::class, 1);
    }

    public function test_only_admin_can_import_or_see_admin_pages(): void
    {
        foreach (['student', 'faculty'] as $role) {
            $u = $this->user($role);
            $this->actingAs($u)->get('/admin/students')->assertForbidden();
            $this->actingAs($u)->post('/admin/students/import', [])->assertForbidden();
        }
        $this->actingAs($this->user('admin'))->get('/admin/students')->assertOk();
        $this->actingAs($this->user('admin'))->get('/admin/faculty')->assertOk();
    }

    public function test_home_redirects_by_role(): void
    {
        $this->actingAs($this->user('admin'))->get('/dashboard')->assertRedirect('/admin');
        $this->actingAs($this->user('faculty'))->get('/dashboard')->assertRedirect('/faculty');
        $this->actingAs($this->user('student'))->get('/dashboard')->assertOk();
        $this->actingAs($this->user('faculty'))->get('/progress')->assertForbidden();
    }

    public function test_faculty_only_sees_their_courses_and_students_and_report_counts(): void
    {
        $mine = Course::create(['code' => 'A1', 'name' => 'Mine']);
        $other = Course::create(['code' => 'B1', 'name' => 'Other']);
        $fac = $this->user('faculty', ['faculty_id' => 'F1']);
        $fac->assignments()->create(['course_id' => $mine->id, 'dept' => 'CSE', 'year' => 2, 'section' => 'A']);

        $inScope = $this->user('student', ['reg_no' => 'S1', 'name' => 'In Scope', 'dept' => 'CSE', 'year' => 2, 'section' => 'A']);
        $wrongSection = $this->user('student', ['reg_no' => 'S2', 'name' => 'Wrong Section', 'dept' => 'CSE', 'year' => 2, 'section' => 'B']);
        $mapped = $this->user('student', ['reg_no' => 'S3', 'name' => 'Mapped', 'dept' => 'ECE', 'year' => 3, 'section' => 'C']);
        foreach ([$inScope, $wrongSection, $mapped] as $s) $s->courses()->attach($mine->id);
        $fac->mappedStudents()->attach($mapped->id);

        $e = $this->problem($mine, 1); $m = $this->problem($mine, 2); $h = $this->problem($mine, 3);
        $this->solve($inScope, $e); $this->solve($inScope, $m); $this->solve($inScope, $h);
        $this->solve($wrongSection, $e);

        $this->actingAs($fac)->get("/faculty/courses/{$other->id}")->assertForbidden();
        $this->actingAs($fac)->get("/faculty/courses/{$other->id}/report")->assertForbidden();

        $csv = $this->actingAs($fac)->get("/faculty/courses/{$mine->id}/report")->assertOk()->streamedContent();
        $this->assertStringContainsString('"Reg No","Student Name",Dept', $csv);
        $this->assertStringContainsString('S1,"In Scope",CSE,2,A,1,1,1,3', $csv);
        $this->assertStringContainsString('S3,Mapped', $csv);
        $this->assertStringNotContainsString('Wrong Section', $csv);

        // page renders last: Vite preloads state is per-process and the preload-header middleware can't wrap streams
        $this->actingAs($fac)->get('/faculty')->assertOk();
        $this->actingAs($fac)->get("/faculty/courses/{$mine->id}")->assertOk();
    }

    public function test_student_progress_rank_within_course(): void
    {
        $c = Course::create(['code' => 'C1', 'name' => 'Course']);
        [$a, $b, $outsider] = [$this->user('student'), $this->user('student'), $this->user('student')];
        $c->students()->attach([$a->id, $b->id]);
        $p1 = $this->problem($c, 1); $p2 = $this->problem($c, 2);
        $this->solve($b, $p1); $this->solve($b, $p2); $this->solve($a, $p1);

        $this->actingAs($a)->get('/progress')->assertOk()->assertInertia(fn ($page) => $page
            ->where('board.rank', 2)->where('board.size', 2)->where('overall.total', 1));
        $this->actingAs($outsider)->get('/progress')->assertOk();
    }

    public function test_csv_injection_guard_in_report(): void
    {
        $c = Course::create(['code' => 'X', 'name' => 'X']);
        $fac = $this->user('faculty');
        $fac->assignments()->create(['course_id' => $c->id]);
        $s = $this->user('student', ['name' => '=HYPERLINK("http://evil")', 'reg_no' => 'Z1']);
        $s->courses()->attach($c->id);
        $csv = $this->actingAs($fac)->get("/faculty/courses/{$c->id}/report")->streamedContent();
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
    }

    public function test_admin_can_add_edit_and_delete_students_and_faculty_manually(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $admin = $this->user('admin');
        $cs = Course::create(['code' => 'CS1', 'name' => 'One']);
        $other = Course::create(['code' => 'CS2', 'name' => 'Two']);

        $this->actingAs($admin)->post('/admin/faculty', [
            'faculty_id' => 'F7', 'name' => 'Dr Seven', 'email' => 'f7@gmail.com',
            'assignments' => [['course_id' => $cs->id, 'dept' => 'CSE', 'year' => 2, 'section' => 'A']],
        ])->assertSessionHasNoErrors();
        $fac = User::where('faculty_id', 'F7')->first();
        $this->assertSame('faculty', $fac->role);
        $this->assertCount(1, $fac->assignments);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\AccountCreated::class, fn ($m) => $m->hasTo('f7@gmail.com'));

        $this->actingAs($admin)->post('/admin/students', [
            'reg_no' => 'R7', 'name' => 'Stu Seven', 'email' => 's7@gmail.com', 'year' => 2, 'dept' => 'CSE', 'section' => 'A',
            'course_ids' => [$cs->id], 'faculty_ids' => [$fac->id],
        ])->assertSessionHasNoErrors();
        $stu = User::where('reg_no', 'R7')->first();
        $this->assertSame('student', $stu->role);
        $this->assertEquals([$cs->id], $stu->courses()->pluck('courses.id')->all());

        // duplicate reg no / email are rejected
        $this->actingAs($admin)->post('/admin/students', ['reg_no' => 'R7', 'name' => 'Dup', 'email' => 'dup@gmail.com'])->assertSessionHasErrors('reg_no');
        $this->actingAs($admin)->post('/admin/students', ['reg_no' => 'R8', 'name' => 'Dup', 'email' => 's7@gmail.com'])->assertSessionHasErrors('email');

        // edit: change courses + name, keep password
        $hash = $stu->password;
        $this->actingAs($admin)->put("/admin/students/{$stu->id}", [
            'reg_no' => 'R7', 'name' => 'Renamed', 'email' => 's7@gmail.com', 'course_ids' => [$other->id], 'faculty_ids' => [],
        ])->assertSessionHasNoErrors();
        $stu->refresh();
        $this->assertSame('Renamed', $stu->name);
        $this->assertEquals([$other->id], $stu->courses()->pluck('courses.id')->all());
        $this->assertSame($hash, $stu->password);

        // edit faculty assignments
        $this->actingAs($admin)->put("/admin/faculty/{$fac->id}", [
            'faculty_id' => 'F7', 'name' => 'Dr Seven', 'email' => 'f7@gmail.com', 'assignments' => [],
        ])->assertSessionHasNoErrors();
        $this->assertCount(0, $fac->fresh()->assignments);

        // reset password emails a new one and changes the hash
        $this->actingAs($admin)->post("/admin/accounts/{$stu->id}/reset-password")->assertSessionHas('success');
        $this->assertNotSame($hash, $stu->fresh()->password);

        // an admin account can't be edited or deleted through the student routes
        $this->actingAs($admin)->delete("/admin/students/{$admin->id}")->assertNotFound();

        $this->actingAs($admin)->delete("/admin/students/{$stu->id}")->assertSessionHasNoErrors();
        $this->assertNull(User::find($stu->id));
        $this->actingAs($admin)->delete("/admin/faculty/{$fac->id}");
        $this->assertNull(User::find($fac->id));
    }

    public function test_creating_a_problem_can_import_test_cases_and_always_lands_on_tests_page(): void
    {
        foreach ([1 => 'Easy', 2 => 'Medium', 3 => 'Hard'] as $id => $n) \App\Models\Difficulty::forceCreate(['id' => $id, 'difficulty' => $n]);
        $admin = $this->user('admin');
        $c = Course::create(['code' => 'P1', 'name' => 'P']);
        $base = ['course_id' => $c->id, 'name' => 'Adds', 'difficulty_id' => 1, 'description' => '<p>d</p>', 'is_published' => true,
            'time_limit_ms' => 2000, 'memory_limit_kb' => 262144, 'examples' => [['input' => '1', 'output' => '1']]];

        $csv = "input,expected_output,is_sample\n\"3\n1 2 3\",6,1\n\"1\n5\",5,0\n";
        $res = $this->actingAs($admin)->post('/admin/problems', $base + ['testcases_file' => UploadedFile::fake()->createWithContent('t.csv', $csv)]);
        $p = Problem::where('name', 'Adds')->first();
        $res->assertRedirect("/admin/problems/{$p->id}/testcases");
        $this->assertSame(2, $p->testcases()->count());
        $this->assertSame(1, $p->testcases()->where('is_trivial', true)->count());

        // no file: still created, still sent to the Tests page to upload
        $res = $this->actingAs($admin)->post('/admin/problems', array_merge($base, ['name' => 'NoTests']));
        $q = Problem::where('name', 'NoTests')->first();
        $res->assertRedirect("/admin/problems/{$q->id}/testcases");

        // a bad file creates nothing
        $this->actingAs($admin)->post('/admin/problems', array_merge($base, ['name' => 'Broken', 'testcases_file' => UploadedFile::fake()->createWithContent('t.csv', "a,b\n1,2\n")]))
            ->assertSessionHasErrors('testcases_file');
        $this->assertNull(Problem::where('name', 'Broken')->first());
    }

    public function test_stuck_submissions_are_closed_out_when_polled(): void
    {
        foreach ([1 => 'Easy'] as $id => $n) \App\Models\Difficulty::forceCreate(['id' => $id, 'difficulty' => $n]);
        $c = Course::create(['code' => 'S1', 'name' => 'S']);
        $u = $this->user('student');
        $u->courses()->attach($c->id);
        $p = $this->problem($c, 1);

        $fresh = \App\Models\Submission::create(['user_id' => $u->id, 'problem_id' => $p->id, 'language_id' => 71, 'code' => 'x', 'status' => 'processing']);
        $stuck = \App\Models\Submission::create(['user_id' => $u->id, 'problem_id' => $p->id, 'language_id' => 71, 'code' => 'x', 'status' => 'processing']);
        $stuck->forceFill(['created_at' => now()->subMinutes(6)])->save();

        $this->actingAs($u)->getJson("/submissions/{$fresh->id}")->assertOk()->assertJsonPath('status', 'processing');
        $this->actingAs($u)->getJson("/submissions/{$stuck->id}")->assertOk()->assertJsonPath('status', 'error');
    }

    public function test_run_is_queued_then_polled_and_only_visible_to_its_owner(): void
    {
        \App\Models\Difficulty::forceCreate(['id' => 1, 'difficulty' => 'Easy']);
        $c = Course::create(['code' => 'R1', 'name' => 'R']);
        $a = $this->user('student'); $b = $this->user('student');
        $a->courses()->attach($c->id); $b->courses()->attach($c->id);
        $p = $this->problem($c, 1);
        $p->testcases()->create(['testcase' => '3', 'expected_output' => '6', 'is_trivial' => true]);

        \Illuminate\Support\Facades\Http::fake([
            '*/submissions/batch*' => fn ($req) => $req->method() === 'POST'
                ? \Illuminate\Support\Facades\Http::response([['token' => 't1']], 201)
                : \Illuminate\Support\Facades\Http::response(['submissions' => [['status_id' => 3, 'stdout' => base64_encode("6\n"), 'time' => '0.01']]]),
        ]);

        $id = $this->actingAs($a)->postJson("/problems/{$p->id}/run", ['language_id' => 71, 'code' => 'print(6)', 'inputs' => ['3']])
            ->assertStatus(202)->json('id');

        $done = $this->actingAs($a)->getJson("/problems/{$p->id}/run/$id")->assertOk()->json();
        $this->assertSame('done', $done['status']);
        $this->assertTrue($done['results'][0]['passed']);
        $this->assertArrayNotHasKey('user_id', $done);

        $this->actingAs($b)->getJson("/problems/{$p->id}/run/$id")->assertNotFound();   // not yours
    }

    public function test_run_reports_a_friendly_error_when_the_judge_is_down(): void
    {
        \App\Models\Difficulty::forceCreate(['id' => 1, 'difficulty' => 'Easy']);
        $c = Course::create(['code' => 'R2', 'name' => 'R']);
        $u = $this->user('student'); $u->courses()->attach($c->id);
        $p = $this->problem($c, 1);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('', 503)]);

        $id = $this->actingAs($u)->postJson("/problems/{$p->id}/run", ['language_id' => 71, 'code' => 'x', 'inputs' => ['1']])->json('id');
        $state = $this->actingAs($u)->getJson("/problems/{$p->id}/run/$id")->json();
        $this->assertSame('error', $state['status']);
        $this->assertStringContainsString('busy or unavailable', $state['message']);
    }
}
