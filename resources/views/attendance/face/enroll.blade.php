@extends('layouts.app')

@section('title', 'Enrollment Wajah — ' . $student->nama)

@section('content')
<div class="max-w-2xl mx-auto px-4 py-8">

    {{-- Header --}}
    <div class="mb-6 flex items-center gap-3">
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

    {{-- Status enrollment saat ini --}}
    <div class="mb-6 p-4 rounded-xl border
        {{ $student->hasFaceEnrolled() ? 'bg-green-50 border-green-200' : 'bg-yellow-50 border-yellow-200' }}">
        <div class="flex items-center gap-2">
            @if($student->hasFaceEnrolled())
                <span class="text-green-600 font-semibold">✅ Sudah enrollment</span>
                <span class="text-green-500 text-sm">
                    — terakhir {{ $student->face_enrolled_at?->diffForHumans() }}
                    (quality: {{ number_format($student->face_quality * 100, 0) }}%)
                </span>
            @else
                <span class="text-yellow-700 font-semibold">⚠️ Belum enrollment</span>
            @endif
        </div>
    </div>

    {{-- Panduan --}}
    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl text-sm text-blue-800">
        <p class="font-semibold mb-1">📋 Cara Enrollment:</p>
        <ol class="list-decimal ml-4 space-y-1">
            <li>Pastikan wajah siswa terlihat jelas, pencahayaan cukup</li>
            <li>Klik <strong>Mulai Kamera</strong>, lalu minta siswa hadap kamera</li>
            <li>Klik <strong>Ambil Foto</strong> hingga 5 foto dari sudut sedikit berbeda</li>
            <li>Klik <strong>Simpan Enrollment</strong></li>
        </ol>
    </div>

    {{-- Kamera --}}
    <div class="mb-4 rounded-xl overflow-hidden bg-black aspect-video relative" x-data="faceEnroll()">

        <video id="enrollCamera" class="w-full h-full object-cover" autoplay playsinline
               x-ref="video"></video>

        {{-- Overlay guide --}}
        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
            <div class="w-48 h-56 border-4 border-white/60 rounded-full opacity-70"></div>
        </div>

        {{-- Counter foto --}}
        <div class="absolute top-3 right-3 bg-black/60 text-white text-sm px-3 py-1 rounded-full">
            <span x-text="photos.length"></span>/5 foto
        </div>

        {{-- Start camera --}}
        <div class="absolute inset-0 flex items-center justify-center bg-black/70"
             x-show="!cameraActive">
            <button @click="startCamera()"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-xl transition">
                📷 Mulai Kamera
            </button>
        </div>
    </div>

    {{-- Preview foto --}}
    <div class="mb-4 grid grid-cols-5 gap-2" x-data="faceEnroll()" id="photoPreview">
        <template x-for="(photo, i) in photos" :key="i">
            <div class="relative aspect-square rounded-lg overflow-hidden bg-gray-100">
                <img :src="photo" class="w-full h-full object-cover">
                <button @click="removePhoto(i)"
                        class="absolute top-1 right-1 bg-red-500 text-white w-5 h-5 rounded-full text-xs flex items-center justify-center">
                    ×
                </button>
            </div>
        </template>
        <template x-for="i in (5 - photos.length)" :key="'empty-' + i">
            <div class="aspect-square rounded-lg bg-gray-100 border-2 border-dashed border-gray-300"></div>
        </template>
    </div>

    {{-- Tombol aksi --}}
    <div class="flex gap-3" x-data="faceEnroll()">
        <button @click="capturePhoto()" :disabled="!cameraActive || photos.length >= 5"
                class="flex-1 bg-gray-800 hover:bg-gray-900 disabled:opacity-40 text-white font-semibold py-3 rounded-xl transition">
            📸 Ambil Foto
        </button>
        <button @click="submitEnroll()" :disabled="photos.length === 0 || loading"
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
    <div class="mt-6 pt-6 border-t border-gray-200">
        <button onclick="deleteEnroll()"
                class="text-sm text-red-500 hover:text-red-700 transition">
            🗑️ Hapus data wajah siswa ini
        </button>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
// Alpine.js component — shared state via store agar satu instance
document.addEventListener('alpine:init', () => {
    Alpine.store('enroll', {
        photos: [],
        cameraActive: false,
        loading: false,
        stream: null,
    });
});

function faceEnroll() {
    return {
        get photos()       { return Alpine.store('enroll').photos; },
        get cameraActive() { return Alpine.store('enroll').cameraActive; },
        get loading()      { return Alpine.store('enroll').loading; },

        async startCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: 640, height: 480 }
                });
                Alpine.store('enroll').stream      = stream;
                Alpine.store('enroll').cameraActive = true;
                // Assign ke semua video element
                document.querySelectorAll('#enrollCamera').forEach(v => v.srcObject = stream);
            } catch (e) {
                alert('Tidak bisa akses kamera: ' + e.message);
            }
        },

        capturePhoto() {
            const video   = document.querySelector('#enrollCamera');
            const canvas  = document.createElement('canvas');
            canvas.width  = video.videoWidth  || 640;
            canvas.height = video.videoHeight || 480;
            canvas.getContext('2d').drawImage(video, 0, 0);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            Alpine.store('enroll').photos.push(dataUrl);
        },

        removePhoto(index) {
            Alpine.store('enroll').photos.splice(index, 1);
        },

        async submitEnroll() {
            const store = Alpine.store('enroll');
            if (store.photos.length === 0) return;

            store.loading = true;
            try {
                const res = await fetch('/api/face/enroll', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        student_id: {{ $student->id }},
                        images:     store.photos,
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
                store.loading = false;
            }
        },
    };
}

async function deleteEnroll() {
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
        alert('Gagal menghapus: ' + data.message);
    }
}
</script>
@endpush
