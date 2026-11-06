@extends('layouts.admin')

@section('title', 'Edit Magang')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Data Peserta Magang</h1>
            <p class="text-sm text-slate-500 mt-1">Perbarui informasi magang, pembimbing, divisi, status, dan akun login.</p>
        </div>
        <a href="{{ route('admin.magang.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Edit Magang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-8">
        <form action="{{ route('admin.magang.update', $magang->id) }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')

            <!-- Section 1: Profil Anak Magang -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">1</span>
                    <span>Profil Peserta Magang</span>
                </h3>
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="nama_lengkap"
                            id="nama_lengkap"
                            value="{{ old('nama_lengkap', $magang->nama_lengkap) }}"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('nama_lengkap') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                        @error('nama_lengkap')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="jenis_kelamin" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Jenis Kelamin (Opsional)
                        </label>
                        <select
                            name="jenis_kelamin"
                            id="jenis_kelamin"
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('jenis_kelamin') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium bg-white"
                        >
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L" {{ old('jenis_kelamin', $magang->jenis_kelamin) === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                            <option value="P" {{ old('jenis_kelamin', $magang->jenis_kelamin) === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                        </select>
                        @error('jenis_kelamin')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="no_induk" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nomor Induk (NIM / NIS) (Opsional)
                        </label>
                        <input
                            type="text"
                            name="no_induk"
                            id="no_induk"
                            value="{{ old('no_induk', $magang->no_induk) }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                    </div>

                    <div>
                        <label for="instansi_pendidikan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Instansi / Sekolah / Kampus (Opsional)
                        </label>
                        <input
                            type="text"
                            name="instansi_pendidikan"
                            id="instansi_pendidikan"
                            value="{{ old('instansi_pendidikan', $magang->instansi_pendidikan) }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                    </div>

                    <div>
                        <label for="jurusan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Jurusan / Program Studi (Opsional)
                        </label>
                        <input
                            type="text"
                            name="jurusan"
                            id="jurusan"
                            value="{{ old('jurusan', $magang->jurusan) }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                    </div>

                    <div>
                        <label for="no_hp" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            No. WhatsApp / HP (Opsional)
                        </label>
                        <input
                            type="text"
                            name="no_hp"
                            id="no_hp"
                            value="{{ old('no_hp', $magang->no_hp) }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                    </div>

                    <div>
                        <label for="foto" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Ganti Foto Profil (Opsional, Max 2MB)
                        </label>
                        <div class="flex items-center gap-3">
                            @if ($magang->foto)
                                <img src="{{ asset('storage/' . $magang->foto) }}" alt="{{ $magang->nama_lengkap }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                            @endif
                            <input
                                type="file"
                                name="foto"
                                id="foto"
                                accept="image/*"
                                class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer"
                            >
                        </div>
                        @error('foto')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 2: Penempatan & Pembimbing -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center text-xs font-bold">2</span>
                    <span>Penempatan Pembimbing & Unit Kerja</span>
                </h3>
                <div class="mt-4 space-y-3">
                    <div>
                        <label for="pembimbing_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Pembimbing Lapangan <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="pembimbing_id"
                            id="pembimbing_id"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('pembimbing_id') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium bg-white"
                        >
                            <option value="" data-divisi-id="" data-divisi-nama="" data-bidang-nama="" data-magang-count="0">-- Pilih Pembimbing --</option>
                            @foreach ($pembimbing as $p)
                                @php
                                    $d = $p->divisi;
                                    $parentNama = $d?->parent?->nama_divisi;
                                    $mCount = $d ? $d->magang->where('status', 'aktif')->count() : 0;
                                @endphp
                                <option
                                    value="{{ $p->id }}"
                                    data-divisi-id="{{ $p->divisi_id ?? '' }}"
                                    data-divisi-nama="{{ $d->nama_divisi ?? 'Belum Ditentukan' }}"
                                    data-bidang-nama="{{ $parentNama ?? ($d ? 'Bidang Utama' : '-') }}"
                                    data-magang-count="{{ $mCount }}"
                                    {{ old('pembimbing_id', $magang->pembimbing_id) == $p->id ? 'selected' : '' }}
                                >
                                    {{ $p->nama_lengkap }} — Unit: {{ $d->nama_divisi ?? 'Belum Ditentukan' }} (Saat ini: {{ $mCount }} peserta magang)
                                </option>
                            @endforeach
                        </select>
                        @error('pembimbing_id')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Input Tersembunyi Divisi (Otomatis Tersinkron) -->
                    <input type="hidden" name="divisi_id" id="divisi_id" value="{{ old('divisi_id', $magang->divisi_id) }}">

                    <!-- Card Info Unit Penempatan Otomatis & Beban Plotting -->
                    <div id="unit_preview_card" class="p-4 rounded-xl bg-blue-50/70 border border-blue-200/80 text-blue-900 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                                </svg>
                                <div>
                                    <span class="font-bold text-slate-700">Unit / Seksi Penempatan:</span>
                                    <span id="unit_preview_name" class="font-bold text-blue-900 ml-1">
                                        {{ $magang->divisi->nama_divisi ?? ($magang->pembimbing?->divisi->nama_divisi ?? 'Pilih pembimbing untuk penempatan unit otomatis') }}
                                    </span>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                Otomatis Terhubung
                            </span>
                        </div>

                        <div id="unit_preview_details" class="pl-6 pt-1 border-t border-blue-200/60 grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                            <div>
                                <span class="text-slate-500">Bidang Induk:</span>
                                <strong id="unit_preview_bidang" class="text-slate-800 ml-1">
                                    {{ $magang->divisi?->parent?->nama_divisi ?? ($magang->pembimbing?->divisi?->parent?->nama_divisi ?? '-') }}
                                </strong>
                            </div>
                            <div>
                                <span class="text-slate-500">Beban Unit:</span>
                                <strong id="unit_preview_count" class="text-emerald-700 ml-1">
                                    {{ $magang->divisi ? $magang->divisi->magang->where('status', 'aktif')->count() : 0 }} Peserta Aktif
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Periode & Status Magang -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xs font-bold">3</span>
                    <span>Periode Pelaksanaan & Status</span>
                </h3>
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="tanggal_mulai" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Tanggal Mulai <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="date"
                            name="tanggal_mulai"
                            id="tanggal_mulai"
                            value="{{ old('tanggal_mulai', $magang->tanggal_mulai ? $magang->tanggal_mulai->format('Y-m-d') : '') }}"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('tanggal_mulai') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                        @error('tanggal_mulai')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal_selesai" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Tanggal Selesai <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="date"
                            name="tanggal_selesai"
                            id="tanggal_selesai"
                            value="{{ old('tanggal_selesai', $magang->tanggal_selesai ? $magang->tanggal_selesai->format('Y-m-d') : '') }}"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('tanggal_selesai') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                        @error('tanggal_selesai')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Status Magang <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="status"
                            id="status"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium bg-white"
                        >
                            <option value="aktif" {{ old('status', $magang->status) === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="selesai" {{ old('status', $magang->status) === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="cuti" {{ old('status', $magang->status) === 'cuti' ? 'selected' : '' }}>Cuti</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 4: Akun Login Magang -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-teal-100 text-teal-700 flex items-center justify-center text-xs font-bold">4</span>
                    <span>Akun Login Peserta Magang</span>
                </h3>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Username Login <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="username"
                            id="username"
                            value="{{ old('username', $magang->pengguna->username ?? '') }}"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('username') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                        @error('username')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Password Baru (Opsional)
                        </label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            placeholder="Biarkan kosong jika tidak ganti"
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                        <p class="text-[11px] text-slate-400 mt-1">Kosongkan jika tidak ingin mengganti password akun.</p>
                        @error('password')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2 pt-2">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                {{ old('is_active', $magang->pengguna->is_active ?? true) ? 'checked' : '' }}
                                class="w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500"
                            >
                            <span class="text-sm font-semibold text-slate-700">Akun Aktif (Dapat Login ke Aplikasi)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.magang.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 text-sm font-semibold transition">
                    Batal
                </a>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-md shadow-blue-500/20 transition cursor-pointer"
                >
                    Perbarui Data Magang
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const pembimbingSelect = document.getElementById('pembimbing_id');
        const divisiInput = document.getElementById('divisi_id');
        const unitPreviewName = document.getElementById('unit_preview_name');

        function updateUnitPreview() {
            if (!pembimbingSelect) return;
            const selectedOption = pembimbingSelect.options[pembimbingSelect.selectedIndex];
            const divisiId = selectedOption ? selectedOption.getAttribute('data-divisi-id') : '';
            const divisiNama = selectedOption ? selectedOption.getAttribute('data-divisi-nama') : '';
            const bidangNama = selectedOption ? selectedOption.getAttribute('data-bidang-nama') : '';
            const magangCount = selectedOption ? selectedOption.getAttribute('data-magang-count') : '0';
            const detailWrap = document.getElementById('unit_preview_details');
            const bidangEl = document.getElementById('unit_preview_bidang');
            const countEl = document.getElementById('unit_preview_count');

            if (divisiId && divisiNama) {
                if (divisiInput) divisiInput.value = divisiId;
                if (unitPreviewName) unitPreviewName.textContent = divisiNama;
                if (bidangEl) bidangEl.textContent = bidangNama || '-';
                if (countEl) countEl.textContent = magangCount + ' Peserta Aktif di unit ini';
                if (detailWrap) detailWrap.classList.remove('hidden');
            } else if (pembimbingSelect.value) {
                if (unitPreviewName) unitPreviewName.textContent = 'Pembimbing belum memiliki unit kerja';
                if (detailWrap) detailWrap.classList.add('hidden');
            } else {
                if (divisiInput) divisiInput.value = '';
                if (unitPreviewName) unitPreviewName.textContent = 'Pilih pembimbing untuk penempatan unit otomatis';
                if (detailWrap) detailWrap.classList.add('hidden');
            }
        }

        if (pembimbingSelect) {
            pembimbingSelect.addEventListener('change', updateUnitPreview);
            updateUnitPreview();
        }
    });
</script>
@endpush
