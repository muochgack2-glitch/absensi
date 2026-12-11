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

                {{-- Canvas dengan overlay — responsive aspect ratio --}}
                <div class="relative bg-black" style="aspect-ratio: 16/9; max-height: 320px; cursor: default; overflow: hidden;" class="sm:max-h-[280px] lg:max-h-[320px]">
                    {{-- Video hidden — hanya untuk stream source --}}
                    <video style="display: none;" autoplay playsinline muted x-ref="video"></video>
                    
                    {{-- Canvas — display yang dilihat user --}}
                    <canvas class="w-full h-full object-cover" x-ref="canvas" style="display: block;"></canvas>

                    {{-- Frame guide — SVG approach untuk avoid DOM rendering artifacts --}}
                    <svg class="absolute inset-0 pointer-events-none" x-show="cameraActive" style="z-index: 10;" viewBox="0 0 640 360" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            <style>
                                .frame-corner { stroke: rgb(192, 132, 252); stroke-width: 8; fill: none; stroke-linecap: round; }
                            </style>
                        </defs>
                        <!-- Center frame: 128x176 centered in 640x360 → x: 256, y: 92 -->
                        <!-- Top-left corner -->
                        <path class="frame-corner" d="M 256 116 L 256 92 L 280 92" />
                        <!-- Top-right corner -->
                        <path class="frame-corner" d="M 360 92 L 384 92 L 384 116" />
                        <!-- Bottom-left corner -->
                        <path class="frame-corner" d="M 256 244 L 256 268 L 280 268" />
                        <!-- Bottom-right corner -->
                        <path class="frame-corner" d="M 384 244 L 384 268 L 360 268" />
                    </svg>

                    {{-- Counter foto --}}
                    <div class="absolute top-2 right-2 bg-black/70 backdrop-blur-sm text-white text-xs px-2.5 py-1 rounded-full flex items-center gap-1.5" x-show="cameraActive" style="z-index: 20;">
                        <i class="fas fa-images text-purple-400 text-xs"></i>
                        <span x-text="photos.length + '/5'"></span>
                    </div>

                    {{-- Progress bar foto --}}
                    <div class="absolute bottom-0 left-0 right-0 h-1 bg-black/30" x-show="cameraActive" style="z-index: 20;">
                        <div class="h-full bg-purple-500 transition-all duration-300"
                             :style="'width: ' + (photos.length / 5 * 100) + '%'"></div>
                    </div>

                    {{-- Overlay mulai kamera --}}
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-gray-900/95 gap-3"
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
                         style="display:none;"></div>
                </div>

                {{-- Tombol di bawah video — selalu terlihat tanpa scroll --}}
                <div class="p-3 flex gap-2 bg-gray-900">
                    <button @click="startCamera()"
                            x-show="!cameraActive"
                            class="flex-1 py-2.5 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2
                                   bg-purple-600 hover:bg-purple-700 text-white shadow shadow-purple-500/30">
                        <i class="fas fa-play"></i> Mulai Kamera
                    </button>
                    <button @click="console.log('[CLICK TEST] Button clicked!'); capturePhoto()"
                            x-show="cameraActive"
                            :disabled="photos.length >= 5"
                            class="flex-1 py-2.5 rounded-xl font-semibold text-sm transition flex items-center justify-center gap-2
                                   disabled:opacity-40 disabled:cursor-not-allowed
                                   bg-gray-700 hover:bg-gray-600 text-white"
                            style="pointer-events: auto !important;">
                        <i class="fas fa-camera"></i>
                        <span class="hidden sm:inline" x-text="photos.length >= 5 ? 'Foto Penuh (5/5)' : 'Ambil Foto (' + photos.length + '/5)'"></span>
                        <span class="sm:hidden" x-text="photos.length + '/5'"></span>
                    </button>
                    <button @click="stopCamera()"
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
                    <template x-for="(photo, i) in photos" :key="i">
                        <div class="relative aspect-square rounded-lg overflow-hidden bg-gray-100 group">
                            <img :src="photo" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                <button @click="photos.splice(i, 1)"
                                        class="w-6 h-6 bg-red-500 hover:bg-red-600 text-white rounded-full text-xs flex items-center justify-center transition">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            {{-- Nomor foto --}}
                            <div class="absolute bottom-0.5 left-0.5 w-4 h-4 bg-black/60 text-white rounded text-xs flex items-center justify-center"
                                 x-text="i + 1"></div>
                        </div>
                    </template>
                    <template x-for="i in (5 - photos.length)" :key="'e'+i">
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
            <button @click="submitEnroll()"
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
            <button @click="deleteEnroll()"
                    class="w-full py-2.5 rounded-xl text-sm text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300
                           border border-red-200 dark:border-red-800 hover:bg-red-50 dark:hover:bg-red-900/20 transition flex items-center justify-center gap-2">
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
        cameraActive: false,
        loading: false,
        flashing: false,
        stream: null,
        animationId: null,
        toast: { show: false, type: 'success', title: '', message: '' },

        async startCamera() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }
                });
                const video = this.$refs.video;
                video.srcObject = this.stream;
                
                // Wait for video ready, then start render loop
                video.addEventListener('loadedmetadata', () => {
                    this.cameraActive = true;
                    this.startRenderLoop();
                }, { once: true });
            } catch (e) {
                this.showToast('error', 'Kamera Gagal', e.message);
            }
        },

        startRenderLoop() {
            console.log('[DEBUG] startRenderLoop called');
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            
            // Wait for video dimensions to be available
            if (!video.videoWidth || !video.videoHeight) {
                console.log('[DEBUG] Video not ready, retry in 100ms...');
                setTimeout(() => this.startRenderLoop(), 100);
                return;
            }
            
            console.log('[DEBUG] Video ready:', video.videoWidth, 'x', video.videoHeight);
            
            // Set canvas size to match container (maintaining aspect ratio)
            const container = canvas.parentElement;
            canvas.width = container.clientWidth;
            canvas.height = container.clientHeight;
            
            console.log('[DEBUG] Canvas size set to:', canvas.width, 'x', canvas.height);

            const render = () => {
                if (!this.cameraActive) {
                    console.log('[DEBUG] Render loop stopped (camera inactive)');
                    return;
                }
                
                // Draw video frame to canvas (fill entire canvas)
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                
                // Continue loop
                this.animationId = requestAnimationFrame(render);
            };
            
            console.log('[DEBUG] Starting render loop...');
            render();
        },

        stopCamera() {
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
                this.stream = null;
            }
            if (this.animationId) {
                cancelAnimationFrame(this.animationId);
                this.animationId = null;
            }
            this.cameraActive = false;
            
            // Clear canvas
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        },

        capturePhoto() {
            console.log('[DEBUG] capturePhoto called, cameraActive:', this.cameraActive, 'photos.length:', this.photos.length);
            
            if (!this.cameraActive || this.photos.length >= 5) return;

            const canvas = this.$refs.canvas;
            const video = this.$refs.video;
            
            console.log('[DEBUG] Canvas:', canvas.width, 'x', canvas.height);
            console.log('[DEBUG] Video:', video.videoWidth, 'x', video.videoHeight);
            
            // Validate canvas has content
            if (!canvas.width || !canvas.height || !video.videoWidth) {
                console.error('[DEBUG] Validation failed - canvas or video not ready');
                this.showToast('error', 'Gagal', 'Kamera belum siap, tunggu sebentar');
                return;
            }

            // Flash effect
            this.flashing = true;
            setTimeout(() => this.flashing = false, 150);

            try {
                // Capture dari canvas
                const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
                console.log('[DEBUG] DataURL length:', dataUrl.length, 'First 100 chars:', dataUrl.substring(0, 100));
                
                // Validate data URL tidak kosong
                if (!dataUrl || dataUrl === 'data:,') {
                    throw new Error('Canvas kosong');
                }
                
                this.photos.push(dataUrl);
                console.log('[DEBUG] Photo added, total photos:', this.photos.length);
                console.log('[DEBUG] Photos array:', this.photos);
            } catch (e) {
                console.error('[DEBUG] Capture error:', e);
                this.showToast('error', 'Gagal Ambil Foto', 'Coba lagi dalam beberapa detik');
            }
        },

        async submitEnroll() {
            if (this.photos.length === 0 || this.loading) return;
            this.loading = true;
            try {
                const res = await fetch('/api/face/enroll', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        student_id: {{ $student->id }},
                        images: this.photos,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast('success', 'Enrollment Berhasil!',
                        `Quality ${(data.quality_score * 100).toFixed(0)}% · ${data.faces_used} foto diproses`);
                    setTimeout(() => location.reload(), 1800);
                } else {
                    this.showToast('error', 'Enrollment Gagal', data.message || 'Tidak ada wajah terdeteksi');
                }
            } catch (e) {
                this.showToast('error', 'Error', e.message);
            } finally {
                this.loading = false;
            }
        },

        async deleteEnroll() {
            if (!confirm('Hapus data wajah siswa ini? Siswa harus enrollment ulang.')) return;
            const res = await fetch('/api/face/enroll/{{ $student->id }}', {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            });
            const data = await res.json();
            if (data.success) {
                this.showToast('success', 'Data Wajah Dihapus', 'Siswa perlu enrollment ulang');
                setTimeout(() => location.reload(), 1500);
            } else {
                this.showToast('error', 'Gagal', data.message);
            }
        },

        showToast(type, title, message) {
            this.toast = { show: true, type, title, message };
            setTimeout(() => this.toast.show = false, 4000);
        },
    };
}
</script>

<style>
/* Canvas approach — no browser video artifacts */
canvas {
    display: block;
    background: #000;
}
</style>
</x-app-layout>
