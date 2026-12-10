<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Difficulty;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CourseAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->is_admin = true;
        $u->save();
        return $u;
    }

    private function problemIn(Course $course, bool $published = true): Problem
    {
        Difficulty::query()->exists() || Difficulty::forceCreate(['difficulty' => 'Easy']);
        $p = new Problem(['name' => 'P' . uniqid(), 'description' => 'd', 'tc_parameters' => '', 'course_id' => $course->id, 'is_published' => $published]);
        $p->difficulty_id = 1;
        $p->save();
        return $p;
    }

    public function test_student_cannot_open_admin_area(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_student_only_sees_enrolled_course_problems(): void
    {
        $student = User::factory()->create();
        $mine = Course::create(['code' => 'A1', 'name' => 'Mine']);
        $other = Course::create(['code' => 'B1', 'name' => 'Other']);
        $mine->students()->attach($student->id);

        $okProblem = $this->problemIn($mine);
        $hiddenProblem = $this->problemIn($other);
        $draft = $this->problemIn($mine, published: false);

        $this->actingAs($student);
        $this->get("/problems/{$okProblem->id}")->assertOk();
        $this->get("/problems/{$hiddenProblem->id}")->assertForbidden();
        $this->get("/problems/{$draft->id}")->assertForbidden();
        $this->get("/courses/{$other->id}")->assertForbidden();
        $this->get("/courses/{$mine->id}")->assertOk();

        $listed = $this->get('/problems')->viewData('page')['props']['problems']['data'];
        $this->assertSame([$okProblem->id], array_column($listed, 'id'));
    }

    public function test_admin_enrolls_students_by_email_list(): void
    {
        $course = Course::create(['code' => 'A1', 'name' => 'Mine']);
        $s1 = User::factory()->create(['email' => 'one@uni.edu']);
        User::factory()->create(['email' => 'two@uni.edu']);

        $this->actingAs($this->admin())
            ->post("/admin/courses/{$course->id}/students", ['emails' => "ONE@uni.edu, two@uni.edu\nghost@uni.edu"])
            ->assertSessionHas('success');

        $this->assertSame(2, $course->students()->count());
        $this->assertTrue($course->students->contains($s1));
    }

    public function test_csv_import_replaces_and_rejects_bad_rows(): void
    {
        $course = Course::create(['code' => 'A1', 'name' => 'Mine']);
        $problem = $this->problemIn($course);
        $admin = $this->admin();

        $good = UploadedFile::fake()->createWithContent('tc.csv', "input,expected_output,is_sample\n\"3\n1 2 3\",6,1\n\"2\n5 5\",10,0\n");
        $this->actingAs($admin)->post("/admin/problems/{$problem->id}/testcases", ['file' => $good, 'mode' => 'replace'])->assertSessionHas('success');
        $this->assertSame(2, $problem->testcases()->count());
        $this->assertSame("3\n1 2 3", $problem->testcases()->first()->testcase);
        $this->assertTrue((bool) $problem->testcases()->first()->is_trivial);

        $bad = UploadedFile::fake()->createWithContent('tc.csv', "input,expected_output\n1,\n");
        $this->actingAs($admin)->post("/admin/problems/{$problem->id}/testcases", ['file' => $bad, 'mode' => 'replace'])->assertSessionHasErrors('file');
        $this->assertSame(2, $problem->testcases()->count(), 'a failed import must not change existing cases');
    }
}
