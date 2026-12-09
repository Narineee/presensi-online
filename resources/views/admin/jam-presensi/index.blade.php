@extends('layouts.admin')

@section('title', 'Ketentuan Jam Presensi')

@section('content')
<div class="space-y-6">

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ketentuan Jam Presensi</h1>
        <a
            href="{{ route('admin.pengaturan.index') }}"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
        >
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Pengaturan Aplikasi</span>
        </a>
    </div>

    <!-- Alert Notifikasi Sukses -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="text-xs font-bold text-emerald-900">Pengaturan Jam Berhasil Disimpan!</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- Alert Notifikasi Error Form -->
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 8.25h.008v.008H12v-.008z" />
            </svg>
            <div>
                <p class="text-xs font-bold text-rose-900">Terdapat Kesalahan Pengisian Formulir:</p>
                <ul class="text-xs text-rose-700 list-disc list-inside mt-1 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form action="{{ route('admin.jam-presensi.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Kolom Kiri & Tengah: Form Input (2 Kolom) -->
            <div class="lg:col-span-2 space-y-6">

                <!-- KARTU 1: Ketentuan Presensi Masuk -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900">Ketentuan Presensi Masuk</h2>
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Jam Masuk Mulai (Buka Presensi) -->
                        <div>
                            <label for="jam_masuk_mulai" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jam Buka Presensi Masuk <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="time"
                                name="jam_masuk_mulai"
                                id="jam_masuk_mulai"
                                value="{{ old('jam_masuk_mulai', $pengaturan->getJamMasukMulaiFormat(':')) }}"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('jam_masuk_mulai') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-semibold transition"
                            >
                            @error('jam_masuk_mulai')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Jam Masuk Selesai (Batas Tepat Waktu / Terlambat) -->
                        <div>
                            <label for="jam_masuk_selesai" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Batas Masuk Tepat Waktu (Jam Masuk Standar) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="time"
                                name="jam_masuk_selesai"
                                id="jam_masuk_selesai"
                                value="{{ old('jam_masuk_selesai', $pengaturan->getJamMasukSelesaiFormat(':')) }}"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('jam_masuk_selesai') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-semibold transition"
                            >
                            @error('jam_masuk_selesai')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- KARTU 2: Ketentuan Presensi Pulang & Tutup Hari -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900">Ketentuan Presensi Pulang &amp; Batas Akhir</h2>
                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Jam Pulang Mulai (Buka Pulang Normal) -->
                        <div>
                            <label for="jam_pulang_mulai" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jam Buka Presensi Pulang Normal <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="time"
                                name="jam_pulang_mulai"
                                id="jam_pulang_mulai"
                                value="{{ old('jam_pulang_mulai', $pengaturan->getJamPulangMulaiFormat(':')) }}"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('jam_pulang_mulai') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-semibold transition"
                            >
                            @error('jam_pulang_mulai')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Jam Pulang Selesai (Batas Akhir / Tutup Presensi) -->
                        <div>
                            <label for="jam_pulang_selesai" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jam Tutup Presensi (Batas Akhir Hari) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="time"
                                name="jam_pulang_selesai"
                                id="jam_pulang_selesai"
                                value="{{ old('jam_pulang_selesai', $pengaturan->getJamPulangSelesaiFormat(':')) }}"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('jam_pulang_selesai') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-semibold transition"
                            >
                            @error('jam_pulang_selesai')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Tombol Submit Form -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md shadow-blue-500/20 hover:shadow-lg hover:shadow-blue-500/30 transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Simpan Perubahan Ketentuan Jam</span>
                    </button>
                </div>

            </div>

            <!-- Kolom Kanan: Pratinjau Alur Jam Operasional & Panduan (1 Kolom) -->
            <div class="space-y-6">

                <!-- Kartu Pratinjau Interaktif Alur Harian -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 text-slate-800 font-bold text-sm">
                            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Ringkasan Alur Harian</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                            WITA
                        </span>
                    </div>

                    <!-- Alur Garis Waktu Interaktif -->
                    <div class="space-y-2.5">
                        <!-- Item 1: Buka Masuk -->
                        <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-blue-50/60 border border-blue-100">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs font-bold shrink-0">1</span>
                                <span class="text-xs font-bold text-slate-800">Presensi Masuk Dibuka</span>
                            </div>
                            <span id="preview-buka-masuk" class="text-xs font-mono font-bold text-blue-700 bg-blue-100/80 px-2 py-0.5 rounded-md">
                                {{ $pengaturan->getJamMasukMulaiFormat('.') }}
                            </span>
                        </div>

                        <!-- Item 2: Batas Tepat Waktu -->
                        <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/60 border border-amber-100">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-amber-600 text-white flex items-center justify-center text-xs font-bold shrink-0">2</span>
                                <span class="text-xs font-bold text-slate-800">Batas Tepat Waktu</span>
                            </div>
                            <span id="preview-batas-masuk" class="text-xs font-mono font-bold text-amber-700 bg-amber-100/80 px-2 py-0.5 rounded-md">
                                {{ $pengaturan->getJamMasukSelesaiFormat('.') }}
                            </span>
                        </div>

                        <!-- Item 3: Pulang Normal Dibuka -->
                        <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-emerald-50/60 border border-emerald-100">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">3</span>
                                <span class="text-xs font-bold text-slate-800">Pulang Normal</span>
                            </div>
                            <span id="preview-buka-pulang" class="text-xs font-mono font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md">
                                {{ $pengaturan->getJamPulangMulaiFormat('.') }}
                            </span>
                        </div>

                        <!-- Item 4: Tutup Presensi -->
                        <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-rose-50/60 border border-rose-100">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg bg-rose-600 text-white flex items-center justify-center text-xs font-bold shrink-0">4</span>
                                <span class="text-xs font-bold text-slate-800">Presensi Ditutup</span>
                            </div>
                            <span id="preview-tutup-pulang" class="text-xs font-mono font-bold text-rose-700 bg-rose-100/80 px-2 py-0.5 rounded-md">
                                {{ $pengaturan->getJamPulangSelesaiFormat('.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Ringkasan Kalkulasi Otomatis -->
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Jendela Presensi Masuk:</span>
                            <strong id="calc-jendela-masuk" class="text-slate-900">-</strong>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Target Jam Kerja Standar:</span>
                            <strong id="calc-jam-kerja" class="text-slate-900">-</strong>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Jendela Presensi Pulang:</span>
                            <strong id="calc-jendela-pulang" class="text-slate-900">-</strong>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputBukaMasuk = document.getElementById('jam_masuk_mulai');
        const inputBatasMasuk = document.getElementById('jam_masuk_selesai');
        const inputBukaPulang = document.getElementById('jam_pulang_mulai');
        const inputTutupPulang = document.getElementById('jam_pulang_selesai');

        const previewBukaMasuk = document.getElementById('preview-buka-masuk');
        const previewBatasMasuk = document.getElementById('preview-batas-masuk');
        const previewBukaPulang = document.getElementById('preview-buka-pulang');
        const previewTutupPulang = document.getElementById('preview-tutup-pulang');

        const calcJendelaMasuk = document.getElementById('calc-jendela-masuk');
        const calcJamKerja = document.getElementById('calc-jam-kerja');
        const calcJendelaPulang = document.getElementById('calc-jendela-pulang');

        function formatDot(timeStr) {
            if (!timeStr) return '--.--';
            return timeStr.replace(':', '.');
        }

        function toMinutes(timeStr) {
            if (!timeStr) return 0;
            const parts = timeStr.split(':');
            return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
        }

        function minutesToDuration(minutes) {
            if (isNaN(minutes) || minutes <= 0) return 'Tidak valid';
            const hours = Math.floor(minutes / 60);
            const mins = minutes % 60;
            if (hours > 0 && mins > 0) {
                return `${hours} Jam ${mins} Menit`;
            } else if (hours > 0) {
                return `${hours} Jam`;
            } else {
                return `${mins} Menit`;
            }
        }

        function updateAllPreviews() {
            const v1 = inputBukaMasuk.value;
            const v2 = inputBatasMasuk.value;
            const v3 = inputBukaPulang.value;
            const v4 = inputTutupPulang.value;

            if (previewBukaMasuk) previewBukaMasuk.textContent = formatDot(v1);
            if (previewBatasMasuk) previewBatasMasuk.textContent = formatDot(v2);
            if (previewBukaPulang) previewBukaPulang.textContent = formatDot(v3);
            if (previewTutupPulang) previewTutupPulang.textContent = formatDot(v4);

            const m1 = toMinutes(v1);
            const m2 = toMinutes(v2);
            const m3 = toMinutes(v3);
            const m4 = toMinutes(v4);

            if (calcJendelaMasuk) {
                calcJendelaMasuk.textContent = (m2 > m1) ? minutesToDuration(m2 - m1) : 'Periksa urutan jam';
            }
            if (calcJamKerja) {
                calcJamKerja.textContent = (m3 > m2) ? minutesToDuration(m3 - m2) : 'Periksa urutan jam';
            }
            if (calcJendelaPulang) {
                calcJendelaPulang.textContent = (m4 > m3) ? minutesToDuration(m4 - m3) : 'Periksa urutan jam';
            }
        }

        [inputBukaMasuk, inputBatasMasuk, inputBukaPulang, inputTutupPulang].forEach(input => {
            if (input) {
                input.addEventListener('input', updateAllPreviews);
                input.addEventListener('change', updateAllPreviews);
            }
        });

        updateAllPreviews();
    });
</script>
@endpush
