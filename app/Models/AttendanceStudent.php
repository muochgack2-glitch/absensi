<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AttendanceStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'nis', 'nama', 'kelas_id', 'no_hp_ortu', 'no_hp_ortu2',
        'qr_code_path', 'foto_profil', 'is_active', 'tahun_ajaran',
        'face_embedding', 'face_enrolled_at', 'face_quality',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'attendance_students';

    /**
     * Auto-filter siswa berdasarkan tahun ajaran aktif.
     * Bypass dengan: AttendanceStudent::withoutGlobalScope('tahun_ajaran')
     */
    protected static function booted(): void
    {
        static::addGlobalScope('tahun_ajaran', function ($query) {
            $activeTahun = AttendanceSetting::get('active_tahun_ajaran');
            if ($activeTahun) {
                $query->where('tahun_ajaran', $activeTahun);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active'        => 'boolean',
            'face_embedding'   => 'array',
            'face_enrolled_at' => 'datetime',
            'face_quality'     => 'float',
        ];
    }

    /**
     * Apakah siswa sudah enrollment wajah.
     */
    public function hasFaceEnrolled(): bool
    {
        return !empty($this->face_embedding);
    }

    /**
     * Kembalikan semua nomor HP ortu/wali yang terisi (tidak kosong).
     * Digunakan oleh notification service untuk kirim WA ke semua nomor.
     *
     * @return array<string>
     */
    public function getParentPhones(): array
    {
        return array_values(array_filter([
            $this->no_hp_ortu,
            $this->no_hp_ortu2,
        ]));
    }

    /**
     * Get the class that the student belongs to.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(AttendanceClass::class, 'kelas_id');
    }

    /**
     * Get the attendance records for the student.
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'student_id');
    }

    /**
     * Get the logs for the student.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'student_id');
    }

    /**
     * Get the QR code URL attribute.
     *
     * @return string|null
     */
    public function getQrCodeUrlAttribute(): ?string
    {
        if (!$this->qr_code_path) {
            return null;
        }

        return Storage::disk('public')->url($this->qr_code_path);
    }

    /**
     * Get today's attendance record for this student.
     *
     * @return AttendanceRecord|null
     */
    public function getTodayAttendance(): ?AttendanceRecord
    {
        return $this->attendanceRecords()
            ->whereDate('date', Carbon::today())
            ->first();
    }

    /**
     * Check if the student has checked in today.
     *
     * @return bool
     */
    public function hasCheckedInToday(): bool
    {
        $todayAttendance = $this->getTodayAttendance();
        
        return $todayAttendance && $todayAttendance->check_in_time !== null;
    }

    /**
     * Check if the student has checked out today.
     *
     * @return bool
     */
    public function hasCheckedOutToday(): bool
    {
        $todayAttendance = $this->getTodayAttendance();
        
        return $todayAttendance && $todayAttendance->check_out_time !== null;
    }
}
