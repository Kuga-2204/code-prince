<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('student')->index();   // admin | faculty | student
            $table->string('reg_no', 32)->nullable()->unique();        // students
            $table->string('faculty_id', 32)->nullable()->unique();     // faculty
            $table->string('dept', 64)->nullable()->index();
            $table->unsignedTinyInteger('year')->nullable();
            $table->string('section', 16)->nullable();
            $table->string('phone', 20)->nullable();
        });

        DB::table('users')->where('is_admin', true)->update(['role' => 'admin']);

        // A faculty member handles a course for a dept / year / section (null = all of that).
        Schema::create('course_faculty', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('user_id');
            $table->string('dept', 64)->nullable();
            $table->unsignedTinyInteger('year')->nullable();
            $table->string('section', 16)->nullable();
            $table->timestamps();
            $table->foreign('course_id')->references('id')->on('courses')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        // Explicit faculty <-> student mapping (from the student upload sheet).
        Schema::create('faculty_student', function (Blueprint $table) {
            $table->unsignedBigInteger('faculty_id');
            $table->unsignedBigInteger('student_id');
            $table->primary(['faculty_id', 'student_id']);
            $table->foreign('faculty_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('explored_problems', function (Blueprint $table) {
            $table->timestamps();   // when a student first attempted / solved
        });
    }

    public function down(): void
    {
        Schema::table('explored_problems', fn (Blueprint $t) => $t->dropTimestamps());
        Schema::dropIfExists('faculty_student');
        Schema::dropIfExists('course_faculty');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'reg_no', 'faculty_id', 'dept', 'year', 'section', 'phone']);
        });
    }
};
