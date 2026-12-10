<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollegeDepartment extends Model
{
    protected $fillable = [
        'college_admin_id',
        'name',
        'code',
        'head_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function college()
    {
        return $this->belongsTo(CollegeAdmin::class, 'college_admin_id');
    }
}
