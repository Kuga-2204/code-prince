<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();      // e.g. CS101
            $table->string('name', 127);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('course_user', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
            $table->primary(['course_id', 'user_id']);
            $table->foreign('course_id')->references('id')->on('courses')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('topics', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id')->nullable()->index();
        });

        Schema::table('problems', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id')->nullable()->index();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('time_limit_ms')->default(2000);
            $table->unsignedInteger('memory_limit_kb')->default(262144);
        });

        // tinyText can't be indexed on MySQL (SQLite allowed it): make status a short string first
        Schema::table('submissions', function (Blueprint $table) {
            $table->string('status', 16)->change();
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->unsignedInteger('passed_count')->default(0);
            $table->unsignedInteger('total_count')->default(0);
            $table->unsignedInteger('runtime_ms')->nullable();
            $table->index(['user_id', 'problem_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'problem_id']);
            $table->dropIndex(['status']);
            $table->dropColumn(['passed_count', 'total_count', 'runtime_ms']);
        });
        Schema::table('problems', function (Blueprint $table) {
            $table->dropColumn(['course_id', 'is_published', 'time_limit_ms', 'memory_limit_kb']);
        });
        Schema::table('topics', function (Blueprint $table) {
            $table->dropColumn('course_id');
        });
        Schema::dropIfExists('course_user');
        Schema::dropIfExists('courses');
    }
};
