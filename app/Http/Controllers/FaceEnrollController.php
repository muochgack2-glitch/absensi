<?php

namespace App\Http\Controllers;

use App\Models\AttendanceStudent;
use App\Services\FaceRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaceEnrollController extends Controller
{
    public function __construct(private FaceRecognitionService $faceService) {}

    /**
     * Halaman enrollment wajah per siswa.
     * GET /attendance/students/{student}/face-enroll
     */
    public function show(int $student)
    {
        $student = AttendanceStudent::withoutGlobalScope('tahun_ajaran')
            ->findOrFail($student);

        return view('attendance.face.enroll', compact('student'));
    }

    /**
     * Proses enrollment dari 1–5 foto yang dikirim browser.
     * POST /api/face-enroll
     */
    public function enroll(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:attendance_students,id',
            'images'     => 'required|array|min:1|max:5',
            'images.*'   => 'required|string',   // base64
        ]);

        $student = AttendanceStudent::withoutGlobalScope('tahun_ajaran')
            ->findOrFail($validated['student_id']);

        // Kirim ke FastAPI
        $result = $this->faceService->enroll($validated['images']);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Face service tidak tersedia. Coba lagi nanti.',
            ], 503);
        }

        if (empty($result['success'])) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Tidak ada wajah terdeteksi',
            ]);
        }

        // Simpan embedding ke database
        $student->update([
            'face_embedding'   => $result['embedding'],
            'face_enrolled_at' => now(),
            'face_quality'     => $result['quality_score'],
        ]);

        return response()->json([
            'success'       => true,
            'message'       => 'Enrollment wajah berhasil!',
            'quality_score' => $result['quality_score'],
            'faces_used'    => $result['faces_used'],
        ]);
    }

    /**
     * Hapus embedding wajah siswa.
     * DELETE /api/face-enroll/{student}
     */
    public function destroy(int $student): JsonResponse
    {
        $student = AttendanceStudent::withoutGlobalScope('tahun_ajaran')
            ->findOrFail($student);

        $student->update([
            'face_embedding'   => null,
            'face_enrolled_at' => null,
            'face_quality'     => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data wajah siswa berhasil dihapus.',
        ]);
    }

    /**
     * Status enrollment semua siswa (untuk dashboard admin).
     * GET /api/face-enroll/status
     */
    public function status(): JsonResponse
    {
        $total    = AttendanceStudent::where('is_active', true)->count();
        $enrolled = AttendanceStudent::where('is_active', true)
                        ->whereNotNull('face_embedding')
                        ->count();

        return response()->json([
            'total'        => $total,
            'enrolled'     => $enrolled,
            'not_enrolled' => $total - $enrolled,
            'percentage'   => $total > 0 ? round(($enrolled / $total) * 100, 1) : 0,
            'service_ok'   => $this->faceService->isHealthy(),
        ]);
    }
}
