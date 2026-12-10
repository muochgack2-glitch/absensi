<?php

namespace App\Console\Commands;

use App\Models\AttendanceStudent;
use App\Services\FaceRecognitionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SeedFaceEmbeddings extends Command
{
    protected $signature = 'face:seed-embeddings
                            {--kelas= : Filter berdasarkan kelas_id (opsional)}
                            {--dry-run : Simulasi tanpa simpan ke DB}
                            {--batch=20 : Jumlah siswa per batch kiriman ke FastAPI}';

    protected $description = 'Seed face embedding dari foto profil siswa yang sudah ada';

    public function __construct(private FaceRecognitionService $faceService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $isDryRun  = $this->option('dry-run');
        $batchSize = (int) $this->option('batch');
        $kelasId   = $this->option('kelas');

        $this->info('=== Face Embedding Seeder ===');
        $this->info('Mode    : ' . ($isDryRun ? 'DRY RUN (tidak simpan)' : 'LIVE'));

        // Cek koneksi ke face service
        if (!$this->faceService->isHealthy()) {
            $this->error('Face service tidak aktif. Jalankan FastAPI dulu.');
            $this->line('  cd /www/wwwroot/face-service');
            $this->line('  source venv/bin/activate');
            $this->line('  uvicorn main:app --host 127.0.0.1 --port 8001');
            return self::FAILURE;
        }

        $this->info('Service : OK ✓');

        // Ambil siswa
        $query = AttendanceStudent::query()
            ->where('is_active', true)
            ->whereNotNull('foto_profil');

        if ($kelasId) {
            $query->where('kelas_id', $kelasId);
            $this->info("Filter  : kelas_id={$kelasId}");
        }

        $students = $query->get();
        $total    = $students->count();

        if ($total === 0) {
            $this->warn('Tidak ada siswa dengan foto profil.');
            return self::SUCCESS;
        }

        $this->info("Target  : {$total} siswa");
        $this->newLine();

        $enrolled = 0;
        $failed   = 0;
        $skipped  = 0;
        $failedList = [];

        // Proses per batch
        $chunks = $students->chunk($batchSize);
        $bar    = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($chunks as $chunk) {
            $payload = [];

            foreach ($chunk as $student) {
                // Skip jika file foto tidak ada di storage
                if (!Storage::disk('public')->exists($student->foto_profil)) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                // Baca foto dan encode ke base64
                $photoContent = Storage::disk('public')->get($student->foto_profil);
                $mimeType     = Storage::disk('public')->mimeType($student->foto_profil);
                $base64       = 'data:' . $mimeType . ';base64,' . base64_encode($photoContent);

                $payload[] = [
                    'student_id' => $student->id,
                    'image'      => $base64,
                ];
            }

            if (empty($payload)) {
                continue;
            }

            // Kirim batch ke FastAPI
            $result = $this->faceService->seed($payload);

            if (!$result) {
                // Semua di batch ini gagal (service error)
                foreach ($payload as $item) {
                    $failed++;
                    $failedList[] = ['id' => $item['student_id'], 'reason' => 'Service error'];
                }
                $bar->advance(count($payload));
                continue;
            }

            // Proses hasil per siswa
            foreach ($result['results'] as $item) {
                $bar->advance();

                if (!$item['success']) {
                    $failed++;
                    $failedList[] = ['id' => $item['student_id'], 'reason' => $item['message']];
                    continue;
                }

                $enrolled++;

                if (!$isDryRun) {
                    AttendanceStudent::withoutGlobalScope('tahun_ajaran')
                        ->where('id', $item['student_id'])
                        ->update([
                            'face_embedding'   => $item['embedding'],
                            'face_enrolled_at' => now(),
                            'face_quality'     => $item['quality_score'],
                        ]);
                }
            }
        }

        $bar->finish();
        $this->newLine(2);

        // Ringkasan
        $this->table(
            ['Status', 'Jumlah'],
            [
                ['✅ Enrolled', $enrolled],
                ['❌ Gagal (tidak ada wajah)', $failed],
                ['⏭️  Dilewati (file tidak ada)', $skipped],
                ['📊 Total', $total],
            ]
        );

        if (!empty($failedList)) {
            $this->newLine();
            $this->warn('Siswa yang gagal enrollment:');
            $this->table(['student_id', 'Alasan'], $failedList);
            $this->line('💡 Lakukan re-enrollment manual untuk siswa di atas via halaman profil siswa.');
        }

        if ($isDryRun) {
            $this->warn('DRY RUN — tidak ada data yang disimpan ke database.');
        }

        return self::SUCCESS;
    }
}
