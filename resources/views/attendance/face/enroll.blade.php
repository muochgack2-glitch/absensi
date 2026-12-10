@php
    $pageTitle = 'Enrollment Wajah - ' . $student->nama;
    $breadcrumbs = [
        ['label' => 'Data Siswa', 'url' => route('attendance.students.index')],
        ['label' => $student->nama, 'url' => route('attendance.students.show', $student)],
        ['label' => 'Enrollment Wajah'],
    ];
@endphp

<x-app-layout>
<div class="max-w-2xl mx-auto space-y-6" x-data="faceEnroll()">

    {{-- Header --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('attendance.students.show', $student) }}"
           class="text-gray-400 hover:text-gray-600 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-900">Enrollment Wajah</h1>
            <p class="text-sm text-gray-500">{{ $student->nama }} — {{ $student->kelas->nama_kelas ?? '-' }}</p>
        </div>
    </div>

    {{-- Status enrollment --}}
    <div class="p-4 rounded-xl border
        {{ $student->hasFaceEnrolled() ? 'bg-green-50 border-green-200' : 'bg-yellow-50 border-yellow-200' }}">
        @if($student->hasFaceEnrolled())
            <span class="text-green-600 font-semibold">✅ Sudah enrollment</span>
            <span class="text-green-500 text-sm ml-1">
                — terakhir {{ $student->face_enrolled_at?->diffForHumans() }}
                (quality: {{ number_format($student->face_quality * 100, 0) }}%)
            </span>
        @else
            <span class="text-yellow-700 font-semibold">⚠️ Belum enrollment</span>
        @endif
    </div>

    {{-- Panduan --}}
    <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl text-sm text-blue-800">
        <p class="font-semibold mb-1">📋 Cara Enrollment:</p>
        <ol class="list-decimal ml-4 space-y-1">
            <li>Pastikan wajah siswa terlihat jelas, pencahayaan cukup</li>
            <li>Klik <strong>Mulai Kamera</strong>, lalu minta siswa hadap kamera</li>
            <li>Klik <strong>Ambil Foto</strong> hingga 5 foto dari sudut sedikit berbeda</li>
            <li>Klik <strong>Simpan Enrollment</strong></li>
        </ol>
    </div>

    {{-- Kamera --}}
    <div class="rounded-xl overflow-hidden bg-black aspect-video relative">
        <video id="enrollCamera" class="w-full h-full object-cover"
               autoplay playsinline x-ref="video"></video>

        {{-- Overlay lingkaran panduan wajah --}}
        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
            <div class="w-48 h-56 border-4 border-white/60 rounded-full opacity-70"></div>
        </div>

        {{-- Counter foto --}}
        <div class="absolute top-3 right-3 bg-black/60 text-white text-sm px-3 py-1 rounded-full">
            <span x-text="photos.length"></span>/5 foto
        </div>

        {{-- Tombol mulai kamera --}}
        <div class="absolute inset-0 flex items-center justify-center bg-black/70"
             x-show="!cameraActive">
            <button @click="startCamera()"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-xl transition">
                📷 Mulai Kamera
            </button>
        </div>
    </div>

    {{-- Preview foto --}}
    <div class="grid grid-cols-5 gap-2">
        <template x-for="(photo, i) in photos" :key="i">
            <div class="relative aspect-square rounded-lg overflow-hidden bg-gray-100">
                <img :src="photo" class="w-full h-full object-cover">
                <button @click="photos.splice(i, 1)"
                        class="absolute top-1 right-1 bg-red-500 text-white w-5 h-5 rounded-full text-xs flex items-center justify-center">
                    ×
                </button>
            </div>
        </template>
        <template x-for="i in (5 - photos.length)" :key="'e'+i">
            <div class="aspect-square rounded-lg bg-gray-100 border-2 border-dashed border-gray-300"></div>
        </template>
    </div>

    {{-- Tombol aksi --}}
    <div class="flex gap-3">
        <button @click="capturePhoto()"
                :disabled="!cameraActive || photos.length >= 5"
                class="flex-1 bg-gray-800 hover:bg-gray-900 disabled:opacity-40 text-white font-semibold py-3 rounded-xl transition">
            📸 Ambil Foto
        </button>
        <button @click="submitEnroll()"
                :disabled="photos.length === 0 || loading"
                class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white font-semibold py-3 rounded-xl transition flex items-center justify-center gap-2">
            <svg x-show="loading" class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
            <span x-text="loading ? 'Memproses...' : 'Simpan Enrollment'"></span>
        </button>
    </div>

    {{-- Hapus enrollment --}}
    @if($student->hasFaceEnrolled())
    <div class="pt-4 border-t border-gray-200">
        <button @click="deleteEnroll()"
                class="text-sm text-red-500 hover:text-red-700 transition">
            🗑️ Hapus data wajah siswa ini
        </button>
    </div>
    @endif

</div>

<script>
function faceEnroll() {
    return {
        photos: [],
        cameraActive: false,
        loading: false,
        stream: null,

        async startCamera() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: 640, height: 480 }
                });
                this.$refs.video.srcObject = this.stream;
                this.cameraActive = true;
            } catch (e) {
                alert('Tidak bisa akses kamera: ' + e.message);
            }
        },

        capturePhoto() {
            const video  = this.$refs.video;
            const canvas = document.createElement('canvas');
            canvas.width  = video.videoWidth  || 640;
            canvas.height = video.videoHeight || 480;
            canvas.getContext('2d').drawImage(video, 0, 0);
            this.photos.push(canvas.toDataURL('image/jpeg', 0.85));
        },

        async submitEnroll() {
            if (this.photos.length === 0) return;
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
                    alert(`✅ Enrollment berhasil!\nQuality: ${(data.quality_score * 100).toFixed(0)}%\nFoto dipakai: ${data.faces_used}`);
                    location.reload();
                } else {
                    alert('❌ ' + (data.message || 'Enrollment gagal'));
                }
            } catch (e) {
                alert('Error: ' + e.message);
            } finally {
                this.loading = false;
            }
        },

        async deleteEnroll() {
            if (!confirm('Hapus data wajah siswa ini?')) return;
            const res = await fetch('/api/face/enroll/{{ $student->id }}', {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            });
            const data = await res.json();
            if (data.success) {
                alert('Data wajah berhasil dihapus.');
                location.reload();
            } else {
                alert('Gagal: ' + data.message);
            }
        },
    };
}
</script>
</x-app-layout>
