@php
    $pageTitle = 'Enrollment Wajah - ' . $student->nama;
    $breadcrumbs = [
        ['label' => 'Data Siswa', 'url' => route('attendance.students.index')],
        ['label' => $student->nama, 'url' => route('attendance.students.show', $student)],
        ['label' => 'Enrollment Wajah'],
    ];
@endphp

<x-app-layout>
<div class="space-y-6" x-data="faceEnroll()">

    {{-- ── Header Card ── --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <a href="{{ route('attendance.students.index') }}"
                   class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition text-gray-500">
                    <i class="fas fa-arrow-left text-sm"></i>
                </a>
                {{-- Avatar --}}
                <div class="w-14 h-14 rounded-2xl overflow-hidden bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center shadow-md flex-shrink-0">
                    @if($student->foto_profil)
                        <img src="{{ Storage::url($student->foto_profil) }}" class="w-full h-full object-cover">
                    @else
                        <span class="text-white font-bold text-xl">{{ strtoupper(substr($student->nama, 0, 1)) }}</span>
                    @endif
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-900 dark:text-white">{{ $student->nama }}</h1>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-sm text-gray-500 dark:text-gray-400">{{ $student->nis }}</span>
                        <span class="text-gray-300 dark:text-gray-600">•</span>
                        <span class="text-sm text-gray-500 dark:text-gray-400">{{ $student->kelas->nama_kelas ?? '-' }}</span>
                    </div>
                </div>
            </div>

            {{-- Badge status --}}
            @if($student->hasFaceEnrolled())
                <div class="flex items-center gap-2 px-4 py-2 bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-700 rounded-xl">
                    <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
                    <span class="text-sm font-semibold text-green-700 dark:text-green-400">Terdaftar</span>
                </div>
            @else
                <div class="flex items-center gap-2 px-4 py-2 bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-700 rounded-xl">
                    <div class="w-2 h-2 rounded-full bg-amber-500"></div>
                    <span class="text-sm font-semibold text-amber-700 dark:text-amber-400">Belum Terdaftar</span>
                </div>
            @endif
        </div>

        {{-- Info enrollment terakhir --}}
        @if($student->hasFaceEnrolled())
        <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 grid grid-cols-3 gap-4">
            <div class="text-center">
                <p class="text-xs text-gray-400 dark:text-gray-500 mb-1">Quality Score</p>
                <div class="flex items-center justify-center gap-1">
                    <div class="w-16 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $student->face_quality >= 0.8 ? 'bg-green-500' : ($student->face_quality >= 0.6 ? 'bg-amber-500' : 'bg-red-500') }}"
                             style="width: {{ number_format($student->face_quality * 100, 0) }}%"></div>
                    </div>
                    <span class="text-sm font-bold {{ $student->face_quality >= 0.8 ? 'text-green-600' : ($student->face_quality >= 0.6 ? 'text-amber-600' : 'text-red-600') }}">
                        {{ number_format($student->face_quality * 100, 0) }}%
                    </span>
                </div>
            </div>
            <div class="text-center">
                <p class="text-xs text-gray-400 dark:text-gray-500 mb-1">Terakhir Update</p>
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $student->face_enrolled_at?->diffForHumans() }}</p>
            </div>
            <div class="text-center">
                <p class="text-xs text-gray-400 dark:text-gray-500 mb-1">Tanggal</p>
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $student->face_enrolled_at?->format('d M Y') }}</p>
            </div>
        </div>
        @endif
    </div>

    {{-- ── Layout 2 Kolom ── --}}
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        {{-- Kolom Kiri: Kamera (3/5) --}}
        <div class="lg:col-span-3 space-y-4">

            {{-- Kamera --}}
            <div class="bg-gray-900 dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-700 overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-700 flex items-center justify-between">
                    <h3 class="font-semibold text-white flex items-center gap-2">
                        <i class="fas fa-video text-purple-400"></i> Kamera
                    </h3>
                    <div class="flex items-center gap-3">
                        <span class="text-xs px-2 py-1 rounded-full font-medium"
                              :class="cameraActive ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
                            <span x-text="cameraActive ? '🔴 Live' : 'Off'"></span>
                        </span>
                    </div>
                </div>

                {{-- Video preview dengan overlay — responsive aspect ratio --}}
                <div class="relative bg-black overflow-hidden select-none sm:max-h-[280px] lg:max-h-[320px]"
                     style="aspect-ratio: 16/9; max-height: 320px; cursor: default;">
                    {{-- Video live preview (native — tanpa display:none agar decode frame stabil di semua browser) --}}
                    <video x-ref="video"
                           autoplay playsinline muted
                           tabindex="-1"
                           class="w-full h-full object-cover pointer-events-none select-none"
                           style="transform: scaleX(-1); outline: none; caret-color: transparent;"></video>

                    {{-- Frame guide SVG --}}
                    <svg class="absolute inset-0 w-full h-full pointer-events-none" x-show="cameraActive" style="z-index: 10; display: none;" viewBox="0 0 640 360" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            <style>
                                .frame-corner { stroke: rgb(192, 132, 252); stroke-width: 8; fill: none; stroke-linecap: round; }
                            </style>
                        </defs>
                        <!-- Center frame: 128x176 centered in 640x360 → x: 256, y: 92 -->
                        <path class="frame-corner" d="M 256 116 L 256 92 L 280 92" />
                        <path class="frame-corner" d="M 360 92 L 384 92 L 384 116" />
                        <path class="frame-corner" d="M 256 244 L 256 268 L 280 268" />
                        <path class="frame-corner" d="M 384 244 L 384 268 L 360 268" />
                    </svg>

                    {{-- Counter foto --}}
                    <div class="absolute top-2 right-2 bg-black/70 backdrop-blur-sm text-white text-xs px-2.5 py-1 rounded-full flex items-center gap-1.5 pointer-events-none" x-show="cameraActive" style="z-index: 20; display: none;">
                        <i class="fas fa-images text-purple-400 text-xs"></i>
                        <span x-text="photos.length + '/5'"></span>
                    </div>

                    {{-- Progress bar foto --}}
                    <div class="absolute bottom-0 left-0 right-0 h-1 bg-black/30 pointer-events-none" x-show="cameraActive" style="z-index: 20; display: none;">
                        <div class="h-full bg-purple-500 transition-all duration-300"
                             :style="'width: ' + (photos.length / 5 * 100) + '%'"></div>
                    </div>

                    {{-- Overlay mulai kamera --}}
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-gray-900/95 gap-3"
                         style="z-index: 15;"
                         x-show="!cameraActive">
                        <div class="w-14 h-14 rounded-full bg-purple-500/20 flex items-center justify-center">
                            <i class="fas fa-camera text-purple-400 text-2xl"></i>
                        </div>
                        <div class="text-center">
                            <p class="text-white font-semibold">Kamera Belum Aktif</p>
                            <p class="text-gray-400 text-xs mt-0.5">Klik tombol di bawah untuk mulai</p>
                        </div>
                    </div>

                    {{-- Flash effect --}}
                    <div class="absolute inset-0 bg-white pointer-events-none"
                         x-show="flashing"
                         x-transition:enter="transition-opacity duration-75"
                         x-transition:leave="transition-opacity duration-150"
                         style="z-index: 30; display: none;"></div>
                </div>

                {{-- Tombol di bawah video — selalu terlihat tanpa scroll --}}
                <div class="p-3 flex gap-2 bg-gray-900 relative" style="z-index: 25;">
                    <button type="button"
                            @click="startCamera()"
                            x-show="!cameraActive"
                            class="flex-1 py-2.5 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2
                                   bg-purple-600 hover:bg-purple-700 text-white shadow shadow-purple-500/30">
                        <i class="fas fa-play"></i> Mulai Kamera
                    </button>
                    <button type="button"
                            @click="capturePhoto()"
                            x-show="cameraActive"
                            :disabled="photos.length >= 5"
                            class="flex-1 py-2.5 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2
                                   disabled:opacity-40 disabled:cursor-not-allowed
                                   bg-gray-700 hover:bg-gray-600 text-white">
                        <i class="fas fa-camera"></i>
                        <span class="hidden sm:inline" x-text="photos.length >= 5 ? 'Foto Penuh (5/5)' : 'Ambil Foto (' + photos.length + '/5)'"></span>
                        <span class="sm:hidden" x-text="photos.length + '/5'"></span>
                    </button>
                    <button type="button"
                            @click="stopCamera()"
                            x-show="cameraActive"
                            class="px-3 py-2.5 rounded-xl text-sm transition bg-gray-700 hover:bg-gray-600 text-gray-300"
                            title="Matikan Kamera">
                        <i class="fas fa-stop"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Preview + Aksi (2/5) --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Preview Foto --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                        <i class="fas fa-images text-purple-500"></i> Foto Diambil
                    </h3>
                </div>
                <div class="p-4 grid grid-cols-3 sm:grid-cols-5 gap-2">
                    <template x-for="(photo, i) in photos" :key="photo.id">
                        <div class="relative aspect-square rounded-lg overflow-hidden bg-gray-100 group">
                            <img :src="photo.url" class="w-full h-full object-cover" :alt="'Foto ' + (i + 1)">
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                <button type="button"
                                        @click="photos.splice(i, 1)"
                                        class="w-6 h-6 bg-red-500 hover:bg-red-600 text-white rounded-full text-xs flex items-center justify-center transition">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            {{-- Nomor foto --}}
                            <div class="absolute bottom-0.5 left-0.5 w-4 h-4 bg-black/60 text-white rounded text-xs flex items-center justify-center"
                                 x-text="i + 1"></div>
                        </div>
                    </template>
                    <template x-for="i in Math.max(0, 5 - photos.length)" :key="'e'+i">
                        <div class="aspect-square rounded-lg bg-gray-50 dark:bg-gray-700 border-2 border-dashed border-gray-200 dark:border-gray-600 flex items-center justify-center">
                            <i class="fas fa-plus text-gray-300 dark:text-gray-600 text-xs"></i>
                        </div>
                    </template>
                </div>
                <div class="px-4 pb-3">
                    <p class="text-xs text-gray-400 dark:text-gray-500 text-center">
                        Minimal 1 foto, disarankan 3–5 foto dari sudut berbeda
                    </p>
                </div>
            </div>

            {{-- Tips --}}
            <div class="bg-blue-50 dark:bg-blue-900/20 rounded-2xl border border-blue-100 dark:border-blue-800 p-4">
                <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-2 flex items-center gap-1">
                    <i class="fas fa-lightbulb"></i> Tips Foto Bagus
                </p>
                <ul class="space-y-1.5">
                    @foreach([
                        ['fas fa-sun', 'Pencahayaan cukup, hindari backlight'],
                        ['fas fa-face-smile', 'Wajah lurus ke kamera'],
                        ['fas fa-rotate', 'Variasikan sudut sedikit (kiri, kanan, lurus)'],
                        ['fas fa-mask', 'Lepas masker/kacamata jika memungkinkan'],
                    ] as [$icon, $tip])
                    <li class="flex items-start gap-2 text-xs text-blue-700 dark:text-blue-300">
                        <i class="{{ $icon }} mt-0.5 text-blue-400 w-3 flex-shrink-0"></i>
                        {{ $tip }}
                    </li>
                    @endforeach
                </ul>
            </div>

            {{-- Tombol Simpan --}}
            <button type="button"
                    @click="submitEnroll()"
                    :disabled="photos.length === 0 || loading"
                    class="w-full py-4 rounded-2xl font-bold text-white transition shadow-lg flex items-center justify-center gap-2
                           disabled:opacity-40 disabled:cursor-not-allowed disabled:shadow-none
                           bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700
                           shadow-purple-500/30">
                <template x-if="loading">
                    <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                </template>
                <template x-if="!loading">
                    <i class="fas fa-fingerprint"></i>
                </template>
                <span x-text="loading ? 'Memproses AI...' : 'Simpan Enrollment'"></span>
            </button>

            {{-- Hapus enrollment --}}
            @if($student->hasFaceEnrolled())
            <button type="button"
                    @click="deleteEnroll()"
                    :disabled="loading"
                    class="w-full py-2.5 rounded-xl text-sm text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300
                           border border-red-200 dark:border-red-800 hover:bg-red-50 dark:hover:bg-red-900/20 transition flex items-center justify-center gap-2
                           disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fas fa-trash-alt"></i> Hapus Data Wajah
            </button>
            @endif

        </div>
    </div>

    {{-- Toast notifikasi --}}
    <div x-show="toast.show"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed bottom-6 right-6 z-50 max-w-sm w-full"
         style="display: none;">
        <div class="rounded-2xl shadow-xl p-4 flex items-start gap-3"
             :class="toast.type === 'success' ? 'bg-green-50 dark:bg-green-900 border border-green-200 dark:border-green-700' : 'bg-red-50 dark:bg-red-900 border border-red-200 dark:border-red-700'">
            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                 :class="toast.type === 'success' ? 'bg-green-100 dark:bg-green-800' : 'bg-red-100 dark:bg-red-800'">
                <i :class="toast.type === 'success' ? 'fas fa-check text-green-600' : 'fas fa-times text-red-600'"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-sm" :class="toast.type === 'success' ? 'text-green-800 dark:text-green-200' : 'text-red-800 dark:text-red-200'"
                   x-text="toast.title"></p>
                <p class="text-xs mt-0.5" :class="toast.type === 'success' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'"
                   x-text="toast.message"></p>
            </div>
        </div>
    </div>

</div>

<script>
function faceEnroll() {
    return {
        photos: [],
        nextPhotoId: 1,
        cameraActive: false,
        loading: false,
        flashing: false,
        stream: null,
        toastTimer: null,
        toast: { show: false, type: 'success', title: '', message: '' },

        init() {
            window.addEventListener('beforeunload', () => this.stopCamera());
        },

        async startCamera() {
            this.stopCamera();

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.showToast('error', 'Kamera Tidak Didukung', 'Browser ini tidak mendukung akses kamera atau halaman bukan HTTPS.');
                return;
            }

            try {
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
                        audio: false,
                    });
                } catch (err) {
                    if (err.name === 'OverconstrainedError' || err.name === 'NotFoundError') {
                        this.stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                    } else {
                        throw err;
                    }
                }

                const video = this.$refs.video;
                video.srcObject = this.stream;
                await video.play();
                this.cameraActive = true;
            } catch (e) {
                this.stopCamera();
                this.showToast('error', 'Kamera Gagal', e.message || 'Izin kamera ditolak atau tidak tersedia.');
            }
        },

        stopCamera() {
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
                this.stream = null;
            }
            const video = this.$refs?.video;
            if (video) {
                video.srcObject = null;
            }
            this.cameraActive = false;
        },

        capturePhoto() {
            if (!this.cameraActive || this.photos.length >= 5) return;

            const video = this.$refs.video;
            if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
                this.showToast('error', 'Kamera Belum Siap', 'Tunggu sebentar hingga gambar kamera muncul.');
                return;
            }

            this.flashing = true;
            setTimeout(() => this.flashing = false, 150);

            try {
                // Capture langsung dari <video> pada resolusi asli agar wajah tidak terdistorsi
                const offscreen = document.createElement('canvas');
                offscreen.width = video.videoWidth;
                offscreen.height = video.videoHeight;
                const ctx = offscreen.getContext('2d');
                ctx.drawImage(video, 0, 0, offscreen.width, offscreen.height);

                const dataUrl = offscreen.toDataURL('image/jpeg', 0.85);
                if (!dataUrl || dataUrl === 'data:,') {
                    throw new Error('Frame kamera kosong');
                }

                this.photos.push({ id: this.nextPhotoId++, url: dataUrl });
            } catch (e) {
                this.showToast('error', 'Gagal Ambil Foto', e.message || 'Coba lagi dalam beberapa detik.');
            }
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        },

        async parseJsonResponse(res) {
            const contentType = res.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                return await res.json();
            }
            return { success: false, message: `Server mengembalikan respons tidak valid (HTTP ${res.status})` };
        },

        async submitEnroll() {
            if (this.photos.length === 0 || this.loading) return;
            this.loading = true;
            try {
                const res = await fetch('/api/face/enroll', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify({
                        student_id: {{ $student->id }},
                        images: this.photos.map(p => p.url),
                    }),
                });
                const data = await this.parseJsonResponse(res);
                if (res.ok && data.success) {
                    this.stopCamera();
                    this.showToast('success', 'Enrollment Berhasil!',
                        `Quality ${(data.quality_score * 100).toFixed(0)}% · ${data.faces_used} foto diproses`);
                    setTimeout(() => location.reload(), 1800);
                } else {
                    this.showToast('error', 'Enrollment Gagal', data.message || 'Tidak ada wajah terdeteksi');
                }
            } catch (e) {
                this.showToast('error', 'Error', e.message || 'Koneksi ke server gagal');
            } finally {
                this.loading = false;
            }
        },

        async deleteEnroll() {
            if (this.loading) return;
            if (!confirm('Hapus data wajah siswa ini? Siswa harus enrollment ulang.')) return;
            this.loading = true;
            try {
                const res = await fetch('/api/face/enroll/{{ $student->id }}', {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                const data = await this.parseJsonResponse(res);
                if (res.ok && data.success) {
                    this.showToast('success', 'Data Wajah Dihapus', 'Siswa perlu enrollment ulang');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    this.showToast('error', 'Gagal', data.message || 'Gagal menghapus data wajah');
                }
            } catch (e) {
                this.showToast('error', 'Error', e.message || 'Koneksi ke server gagal');
            } finally {
                this.loading = false;
            }
        },

        showToast(type, title, message) {
            this.toast = { show: true, type, title, message };
            if (this.toastTimer) clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => this.toast.show = false, 4000);
        },
    };
}
</script>
</x-app-layout>
