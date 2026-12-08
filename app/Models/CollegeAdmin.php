<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class CollegeAdmin extends Authenticatable
{
    use Notifiable;

    protected $guard = 'college';

    protected $fillable = [
        'college_name', 'email', 'password', 'phone', 'address',
        'website', 'logo', 'contact_person', 'domain', 'status', 'notes',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    /** Direct relationship — only college_admin_id-linked students */
    public function students()
    {
        return $this->hasMany(CampusStudent::class, 'college_admin_id');
    }

    /**
     * Returns ALL students belonging to this college:
     * - Directly linked by college_admin_id  (new rows)
     * - Legacy rows matched by college_name   (old self-registered rows)
     */
    public function allStudents()
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('campus_students')) {
                return CampusStudent::query()->whereRaw('1=0');
            }

            $collegeId   = $this->id;
            $collegeName = $this->college_name;

            return CampusStudent::where(function ($q) use ($collegeId, $collegeName) {
                $q->where('college_admin_id', $collegeId)
                  ->orWhere(function ($q2) use ($collegeName) {
                      $q2->whereNull('college_admin_id')
                         ->whereRaw('LOWER(TRIM(college_name)) = ?', [strtolower(trim($collegeName))]);
                  });
            });
        } catch (\Throwable $e) {
            return CampusStudent::query()->whereRaw('1=0');
        }
    }

    /**
     * One-time backfill: assign college_admin_id to legacy students matched by college_name.
     * Called on dashboard load so counts become accurate immediately.
     */
    public function backfillStudents(): int
    {
        try {
            return CampusStudent::whereNull('college_admin_id')
                ->whereRaw('LOWER(TRIM(college_name)) = ?', [strtolower(trim($this->college_name))])
                ->update(['college_admin_id' => $this->id]);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function exams()
    {
        return $this->hasMany(CollegeExam::class);
    }

    public function isActive(): bool  { return $this->status === 'active'; }
    public function isPending(): bool { return $this->status === 'pending'; }

    /** Count students by status */
    public function studentsCount(?string $status = null): int
    {
        try {
            $q = $this->allStudents();
            if ($status) {
                $q->where('status', $status);
            }
            return $q->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
