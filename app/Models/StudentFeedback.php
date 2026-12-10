<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentFeedback extends Model
{
    protected $table = 'student_feedbacks';

    protected $fillable = [
        'user_id',
        'campus_student_id',
        'student_type',
        'category',
        'rating',
        'subject',
        'message',
        'status',
        'admin_reply',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function campusStudent()
    {
        return $this->belongsTo(CampusStudent::class, 'campus_student_id');
    }
}
