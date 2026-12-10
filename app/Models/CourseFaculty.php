<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseFaculty extends Model
{
    protected $table = 'course_faculty';
    protected $fillable = ['course_id', 'user_id', 'dept', 'year', 'section'];

    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function faculty(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
