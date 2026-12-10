<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamResultInquiry extends Model
{
    protected $fillable = [
        'exam_id',
        'campus_student_id',
        'college_admin_id',
        'subject',
        'message',
        'status',
        'admin_response',
        'responded_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
    ];

    public function exam()
    {
        return $this->belongsTo(CollegeExam::class, 'exam_id');
    }

    public function student()
    {
        return $this->belongsTo(CampusStudent::class, 'campus_student_id');
    }
}
