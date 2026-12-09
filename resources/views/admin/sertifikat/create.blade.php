@extends('layouts.admin')

@section('title', 'Tambah Template Sertifikat')

@section('content')
<div class="space-y-6">

    <!-- Header Halaman -->
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.sertifikat.index') }}" class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 hover:text-slate-800 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
        </a>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Template Sertifikat</h1>
    </div>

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

    <form action="{{ route('admin.sertifikat.store') }}" method="POST" enctype="multipart/form-data" class="max-w-4xl space-y-6">
        @csrf

        <div class="space-y-6">

                <!-- Kartu 1: Data Periode & Tahun -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-5">
                    <div class="pb-3 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900">Informasi Periode &amp; Tahun</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Tahun Periode -->
                        <div>
                            <label for="tahun" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Tahun Periode <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                name="tahun"
                                id="tahun"
                                min="2020"
                                max="2099"
                                value="{{ old('tahun', $suggestedYear) }}"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('tahun') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm font-bold text-slate-900 transition"
                            >
                            @error('tahun')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Nama Periode -->
                        <div>
                            <label for="nama_periode" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nama Periode / Keterangan Angkatan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="nama_periode"
                                id="nama_periode"
                                value="{{ old('nama_periode', 'Sertifikat Kelulusan Tahun ' . $suggestedYear) }}"
                                placeholder="Contoh: Sertifikat Kelulusan Angkatan 2026"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('nama_periode') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm font-semibold text-slate-800 transition"
                            >
                            @error('nama_periode')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Keterangan Tambahan -->
                    <div>
                        <label for="keterangan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Catatan Kebijakan / Internal (Opsional)
                        </label>
                        <textarea
                            name="keterangan"
                            id="keterangan"
                            rows="2"
                            placeholder="Catatan mengenai desain atau perubahan format tanda tangan pada tahun ini..."
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 transition"
                        >{{ old('keterangan') }}</textarea>
                    </div>
                </div>

                <!-- Kartu 2: Data Pimpinan Penandatangan Periode Ini -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-5">
                    <div class="pb-3 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900">Pimpinan Penandatangan</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Nama Kepala Dinas / Pimpinan -->
                        <div>
                            <label for="nama_penandatangan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nama Lengkap &amp; Gelar Pimpinan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="nama_penandatangan"
                                id="nama_penandatangan"
                                value="{{ old('nama_penandatangan', $pengaturan->nama_kepala_dinas ?? '') }}"
                                placeholder="Contoh: Dr. H. Muhamad Muslim, S.Pd., M.Kes"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm font-bold text-slate-900 transition"
                            >
                            @error('nama_penandatangan')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- NIP Pimpinan -->
                        <div>
                            <label for="nip_penandatangan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                NIP Pimpinan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="nip_penandatangan"
                                id="nip_penandatangan"
                                value="{{ old('nip_penandatangan', $pengaturan->nip_kepala_dinas ?? '') }}"
                                placeholder="Contoh: 19680311 198903 1 003"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm font-semibold text-slate-800 transition"
                            >
                            @error('nip_penandatangan')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Jabatan Pimpinan -->
                        <div>
                            <label for="jabatan_penandatangan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Jabatan Resmi Pimpinan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="jabatan_penandatangan"
                                id="jabatan_penandatangan"
                                value="{{ old('jabatan_penandatangan', 'Kepala ' . ($pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika')) }}"
                                placeholder="Contoh: Kepala Dinas Komunikasi dan Informatika"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm font-semibold text-slate-800 transition"
                            >
                            @error('jabatan_penandatangan')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Pangkat / Golongan Pimpinan -->
                        <div>
                            <label for="pangkat_penandatangan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Pangkat / Golongan Pimpinan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="pangkat_penandatangan"
                                id="pangkat_penandatangan"
                                value="{{ old('pangkat_penandatangan', $pengaturan->pangkat_golongan ?? 'Pembina Utama Muda (IV/c)') }}"
                                placeholder="Contoh: Pembina Utama Muda (IV/c)"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm font-semibold text-slate-800 transition"
                            >
                            @error('pangkat_penandatangan')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Kartu 3: Unggah Berkas Background -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-5">
                    <div class="pb-3 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900">Desain &amp; Tata Letak Sertifikat</h2>
                    </div>

                    <!-- Area Upload Drag & Drop -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Pilih File Gambar Background <span class="text-rose-500">*</span>
                        </label>
                        <div
                            id="dropzone"
                            class="relative border-2 border-dashed border-slate-300 hover:border-blue-500 rounded-2xl p-6 text-center cursor-pointer bg-slate-50/50 hover:bg-blue-50/20 transition group"
                        >
                            <input
                                type="file"
                                name="background"
                                id="background_input"
                                accept="image/png, image/jpeg, image/jpg, image/webp"
                                required
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                            >
                            <div id="dropzone_placeholder" class="space-y-2">
                                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto group-hover:scale-110 transition">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                    </svg>
                                </div>
                                <div class="text-xs text-slate-600">
                                    <span class="font-bold text-blue-600 hover:underline">Klik untuk memilih gambar</span> atau seret file ke sini
                                </div>
                                <p class="text-[11px] text-slate-400">
                                    Format: JPG, PNG, WebP (Rasio A4 Landscape / 3508 x 2480 px, Maks. 5 MB)
                                </p>
                            </div>

                            <!-- Pratinjau Gambar yang Dipilih -->
                            <div id="preview_container" class="hidden space-y-3">
                                <img id="image_preview" src="#" alt="Pratinjau Background" class="max-h-64 mx-auto rounded-xl border border-slate-200 shadow-sm object-contain">
                                <p id="file_name" class="text-xs font-semibold text-slate-700"></p>
                                <span class="text-[11px] text-blue-600 font-bold hover:underline cursor-pointer">Ganti Gambar</span>
                            </div>
                        </div>
                        @error('background')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Upload Logo Sertifikat (Opsional) -->
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-slate-700">
                                Logo Sertifikat (Opsional)
                            </label>
                            <span class="text-[11px] text-slate-400 font-medium">PNG transparan / JPG / SVG, Maks. 2 MB</span>
                        </div>
                        <div
                            id="logo_dropzone"
                            class="relative border-2 border-dashed border-slate-300 hover:border-blue-500 rounded-2xl p-4 text-center cursor-pointer bg-slate-50/50 hover:bg-blue-50/20 transition group"
                        >
                            <input
                                type="file"
                                name="logo"
                                id="logo_input"
                                accept="image/png, image/jpeg, image/jpg, image/webp, image/svg+xml"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                            >
                            <div id="logo_placeholder" class="flex items-center justify-center gap-3 py-1">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 group-hover:scale-110 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                </div>
                                <div class="text-left text-xs text-slate-600">
                                    <span class="font-bold text-blue-600 hover:underline">Pilih berkas logo</span>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Ditampilkan di sisi atas kiri sertifikat.</p>
                                </div>
                            </div>

                            <!-- Pratinjau Logo -->
                            <div id="logo_preview_container" class="hidden flex items-center justify-center gap-3 py-1">
                                <img id="logo_image_preview" src="#" alt="Pratinjau Logo" class="h-12 w-auto max-w-[120px] object-contain rounded-lg border border-slate-200 bg-white p-1 shadow-2xs">
                                <div class="text-left">
                                    <p id="logo_file_name" class="text-xs font-semibold text-slate-700"></p>
                                    <span class="text-[11px] text-blue-600 font-bold hover:underline cursor-pointer">Ganti Logo</span>
                                </div>
                            </div>
                        </div>
                        @error('logo')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tipe Layout Tampilan Sertifikat -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-2">
                            Tipe Layout <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="relative flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-white hover:border-blue-400 cursor-pointer transition has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/20 has-[:checked]:ring-2 has-[:checked]:ring-blue-500/20">
                                <input
                                    type="radio"
                                    name="tipe_layout"
                                    value="penuh"
                                    {{ old('tipe_layout', 'penuh') === 'penuh' ? 'checked' : '' }}
                                    class="text-blue-600 focus:ring-blue-500"
                                >
                                <span class="text-xs font-bold text-slate-900">Latar Belakang Penuh</span>
                            </label>

                            <label class="relative flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-white hover:border-blue-400 cursor-pointer transition has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/20 has-[:checked]:ring-2 has-[:checked]:ring-blue-500/20">
                                <input
                                    type="radio"
                                    name="tipe_layout"
                                    value="kartu"
                                    {{ old('tipe_layout') === 'kartu' ? 'checked' : '' }}
                                    class="text-blue-600 focus:ring-blue-500"
                                >
                                <span class="text-xs font-bold text-slate-900">Kartu Bingkai Putih</span>
                            </label>
                        </div>
                    </div>

                    <!-- Pengaturan Standar Posisi Vertikal Teks Sertifikat -->
                    <div class="pt-4 border-t border-slate-100 space-y-2.5">
                        <label class="block text-xs font-semibold text-slate-700">
                            Posisi Vertikal Konten <span class="text-rose-500">*</span>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="relative flex items-center gap-2 p-3.5 rounded-xl border border-slate-200 bg-white hover:border-blue-400 cursor-pointer transition has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/20 has-[:checked]:ring-2 has-[:checked]:ring-blue-500/20">
                                <input
                                    type="radio"
                                    name="posisi_vertikal"
                                    value="tengah"
                                    {{ old('posisi_vertikal', 'tengah') === 'tengah' ? 'checked' : '' }}
                                    class="text-blue-600 focus:ring-blue-500"
                                >
                                <span class="font-bold text-xs text-slate-900">Tengah</span>
                            </label>

                            <label class="relative flex items-center gap-2 p-3.5 rounded-xl border border-slate-200 bg-white hover:border-blue-400 cursor-pointer transition has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/20 has-[:checked]:ring-2 has-[:checked]:ring-blue-500/20">
                                <input
                                    type="radio"
                                    name="posisi_vertikal"
                                    value="bawah"
                                    {{ old('posisi_vertikal') === 'bawah' ? 'checked' : '' }}
                                    class="text-blue-600 focus:ring-blue-500"
                                >
                                <span class="font-bold text-xs text-slate-900">Turun (+10 mm)</span>
                            </label>

                            <label class="relative flex items-center gap-2 p-3.5 rounded-xl border border-slate-200 bg-white hover:border-blue-400 cursor-pointer transition has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/20 has-[:checked]:ring-2 has-[:checked]:ring-blue-500/20">
                                <input
                                    type="radio"
                                    name="posisi_vertikal"
                                    value="atas"
                                    {{ old('posisi_vertikal') === 'atas' ? 'checked' : '' }}
                                    class="text-blue-600 focus:ring-blue-500"
                                >
                                <span class="font-bold text-xs text-slate-900">Naik (-10 mm)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Status Aktif Toggle -->
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-800">Aktifkan Template</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_aktif" value="1" checked class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                </div>

                <!-- Tombol Aksi Submit -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <a
                        href="{{ route('admin.sertifikat.index') }}"
                        class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md shadow-blue-500/20 hover:shadow-lg transition cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Simpan Template Sertifikat</span>
                    </button>
                </div>

        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('background_input');
        const placeholder = document.getElementById('dropzone_placeholder');
        const previewContainer = document.getElementById('preview_container');
        const imagePreview = document.getElementById('image_preview');
        const fileName = document.getElementById('file_name');

        if (input) {
            input.addEventListener('change', function () {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        imagePreview.src = e.target.result;
                        fileName.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
                        placeholder.classList.add('hidden');
                        previewContainer.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        const logoInput = document.getElementById('logo_input');
        const logoPlaceholder = document.getElementById('logo_placeholder');
        const logoPreviewContainer = document.getElementById('logo_preview_container');
        const logoImagePreview = document.getElementById('logo_image_preview');
        const logoFileName = document.getElementById('logo_file_name');

        if (logoInput) {
            logoInput.addEventListener('change', function () {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        logoImagePreview.src = e.target.result;
                        logoFileName.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
                        logoPlaceholder.classList.add('hidden');
                        logoPreviewContainer.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    });
</script>
@endpush
