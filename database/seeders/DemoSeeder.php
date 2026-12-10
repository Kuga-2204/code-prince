<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Example;
use App\Models\Constraint;
use App\Models\Problem;
use App\Models\Scaffholding;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data (all passwords: password):
 *   admin@uni.edu   faculty@uni.edu (F001)   student@uni.edu (21CS001) + 5 more students
 * Problems read from stdin and write to stdout (the judge compares stdout).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uni.edu', 'password' => 'password']);
        $admin->is_admin = true;
        $admin->save();
        $faculty = new User(['name' => 'Dr. Ravi', 'email' => 'faculty@uni.edu', 'password' => 'password', 'faculty_id' => 'F001', 'dept' => 'CSE']);
        $faculty->role = 'faculty';
        $faculty->save();

        $student = null;
        $names = ['Student', 'Asha Kumar', 'Bala Singh', 'Chitra Iyer', 'Dev Patel', 'Esha Rao'];
        $students = [];
        foreach ($names as $i => $n) {
            $u = new User(['name' => $n, 'email' => $i === 0 ? 'student@uni.edu' : strtolower(explode(' ', $n)[0]) . '@uni.edu', 'password' => 'password',
                'reg_no' => sprintf('21CS%03d', $i + 1), 'dept' => 'CSE', 'year' => 2, 'section' => $i < 3 ? 'A' : 'B', 'phone' => '98765432' . sprintf('%02d', $i)]);
            $u->role = 'student';
            $u->save();
            $students[] = $u;
        }
        $student = $students[0];

        $course = Course::create([
            'code' => 'CS101',
            'name' => 'Introduction to Programming',
            'description' => 'Fundamentals of programming: input/output, loops, arrays and strings.',
        ]);
        $course->students()->attach(collect($students)->pluck('id'));
        $faculty->assignments()->create(['course_id' => $course->id, 'dept' => 'CSE', 'year' => 2, 'section' => null]);

        $arrays = Topic::create(['name' => 'Arrays', 'course_id' => $course->id]);
        $math = Topic::create(['name' => 'Math', 'course_id' => $course->id]);

        $this->problem($course, [$math], 1, 'Sum of Numbers',
            "<p>You are given an integer <code>n</code> followed by <code>n</code> integers. Print their sum.</p><p><b>Input:</b> first line <code>n</code>, second line <code>n</code> space-separated integers.</p><p><b>Output:</b> a single integer.</p>",
            [["3\n1 2 3", "6", "1 + 2 + 3 = 6"], ["2\n-5 5", "0", null]],
            ['1 <= n <= 10^5', '-10^9 <= a[i] <= 10^9'],
            [["3\n1 2 3", "6", 1], ["2\n5 5", "10", 1], ["1\n-7", "-7", 0], ["5\n1000000000 1000000000 1000000000 1000000000 1000000000", "5000000000", 0], ["4\n10 20 30 40", "100", 0]],
            [71 => "n = int(input())\nnums = list(map(int, input().split()))\n# print the sum\n",
             54 => "#include <iostream>\nusing namespace std;\n\nint main() {\n    int n;\n    cin >> n;\n    // read n numbers and print their sum\n    return 0;\n}\n",
             62 => "import java.util.*;\n\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n        int n = sc.nextInt();\n        // read n numbers and print their sum\n    }\n}\n",
             50 => "#include <stdio.h>\n\nint main() {\n    int n;\n    scanf(\"%d\", &n);\n    /* read n numbers and print their sum */\n    return 0;\n}\n",
             63 => "const lines = require('fs').readFileSync(0, 'utf8').split('\\n');\nconst n = parseInt(lines[0]);\n// print the sum\n"]);

        $this->problem($course, [$arrays], 2, 'Maximum Element',
            "<p>Given <code>n</code> integers, print the largest one.</p><p><b>Input:</b> first line <code>n</code>, second line <code>n</code> integers.</p><p><b>Output:</b> the maximum value.</p>",
            [["4\n3 9 2 7", "9", null]],
            ['1 <= n <= 10^5'],
            [["4\n3 9 2 7", "9", 1], ["1\n-3", "-3", 1], ["3\n-1 -2 -3", "-1", 0]],
            [71 => "n = int(input())\nnums = list(map(int, input().split()))\n"]);
    
        // Some activity so dashboards, heat map and leaderboard have data.
        $problems = $course->problems()->orderBy('id')->get();
        foreach ($students as $i => $u) {
            foreach ($problems->take(max(0, 2 - intdiv($i, 2))) as $j => $p) {
                $when = now()->subDays($i * 3 + $j * 5);
                \DB::table('explored_problems')->insert(['user_id' => $u->id, 'problem_id' => $p->id, 'status' => 'solved', 'created_at' => $when, 'updated_at' => $when]);
                \DB::table('submissions')->insert(['user_id' => $u->id, 'problem_id' => $p->id, 'language_id' => 71, 'status' => 'right', 'code' => '# demo',
                    'passed_count' => $p->testcases()->count(), 'total_count' => $p->testcases()->count(), 'created_at' => $when, 'updated_at' => $when]);
            }
        }
    }

    private function problem(Course $course, array $topics, int $difficulty, string $name, string $desc, array $examples, array $constraints, array $cases, array $scaffolds): void
    {
        $p = new Problem(['name' => $name, 'description' => $desc, 'course_id' => $course->id, 'tc_parameters' => '']);
        $p->difficulty_id = $difficulty;
        $p->save();
        $p->topics()->sync(collect($topics)->pluck('id'));
        foreach ($examples as [$in, $out, $why]) {
            $p->examples()->save(new Example(['input' => $in, 'output' => $out, 'explaination' => $why]));
        }
        foreach ($constraints as $c) {
            $m = new Constraint(); $m->constraint = $c; $p->constraints()->save($m);
        }
        foreach ($cases as [$in, $out, $sample]) {
            $p->testcases()->create(['testcase' => $in, 'expected_output' => $out, 'is_trivial' => (bool) $sample]);
        }
        foreach ($scaffolds as $lang => $code) {
            $p->scaffholdings()->save(new Scaffholding(['language_id' => $lang, 'scaffholding' => $code]));
        }
    }
}
