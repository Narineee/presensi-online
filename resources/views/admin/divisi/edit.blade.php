@extends('layouts.admin')

@section('title', 'Edit Divisi')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Data Divisi</h1>
            <p class="text-sm text-slate-500 mt-1">Perbarui informasi divisi dan pimpinan sub-bagian.</p>
        </div>
        <a href="{{ route('admin.divisi.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Edit Divisi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-8">
        <form action="{{ route('admin.divisi.update', $divisi->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: Data Divisi -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100">
                    1. Informasi Unit Kerja / Divisi
                </h3>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="nama_divisi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Unit Kerja / Divisi / Seksi <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="nama_divisi"
                            id="nama_divisi"
                            value="{{ old('nama_divisi', $divisi->nama_divisi) }}"
                            placeholder="Contoh: Bidang Aplikasi Informatika atau Seksi Pengembangan Aplikasi"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('nama_divisi') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                        @error('nama_divisi')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="parent_id" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Bidang Induk <span class="text-slate-400 font-normal">(Pilih jika unit ini merupakan Subbagian atau Seksi)</span>
                        </label>
                        <select
                            name="parent_id"
                            id="parent_id"
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('parent_id') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium bg-white"
                        >
                            <option value="">-- Unit Tingkat Utama / Bidang Induk / Sekretariat --</option>
                            @foreach ($bidangList as $bidang)
                                <option value="{{ $bidang->id }}" {{ old('parent_id', $divisi->parent_id) == $bidang->id ? 'selected' : '' }}>
                                    {{ $bidang->nama_divisi }} ({{ $bidang->jabatan_pimpinan ?? 'Pimpinan Bidang' }})
                                </option>
                            @endforeach
                        </select>
                        @error('parent_id')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-slate-500 mt-1">Biarkan kosong jika unit kerja ini merupakan Bidang Utama atau Sekretariat yang berdiri sendiri.</p>
                    </div>
                </div>
            </div>

            <!-- Section 2: Data Pimpinan Sub-Bagian / Bidang -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100">
                    2. Data Pimpinan (Untuk Tanda Tangan Laporan PDF & Penilaian)
                </h3>
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="nama_pimpinan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Nama Pimpinan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="nama_pimpinan"
                            id="nama_pimpinan"
                            value="{{ old('nama_pimpinan', $divisi->nama_pimpinan) }}"
                            required
                            class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('nama_pimpinan') ? 'border-rose-400 bg-rose-50/20' : 'border-slate-300' }} focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                        @error('nama_pimpinan')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nip_pimpinan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            NIP Pimpinan (Opsional)
                        </label>
                        <input
                            type="text"
                            name="nip_pimpinan"
                            id="nip_pimpinan"
                            value="{{ old('nip_pimpinan', $divisi->nip_pimpinan) }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                    </div>

                    <div>
                        <label for="jabatan_pimpinan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Jabatan Pimpinan (Opsional)
                        </label>
                        <input
                            type="text"
                            name="jabatan_pimpinan"
                            id="jabatan_pimpinan"
                            value="{{ old('jabatan_pimpinan', $divisi->jabatan_pimpinan) }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-sm text-slate-800 font-medium"
                        >
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.divisi.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 text-sm font-semibold transition">
                    Batal
                </a>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-md shadow-blue-500/20 transition cursor-pointer"
                >
                    Perbarui Data Divisi
                </button>
            </div>
        </form>
    </div>

    <!-- Section 3: Informasi Peserta Magang pada Unit Kerja Ini -->
    @php
        $isBidang = is_null($divisi->parent_id);
        $daftarMagangAktif = $divisi->magang_aktif;
        $jumlahAktif = $divisi->jumlah_magang_aktif;
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $isBidang ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700' }} mb-1">
                    {{ $isBidang ? 'Tingkat: Bidang Utama' : 'Tingkat: Subbagian / Seksi' }}
                </span>
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <span>Informasi Peserta Magang di {{ $divisi->nama_divisi }}</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if ($isBidang)
                        Akumulasi peserta magang yang bertugas langsung di bidang ini dan di seluruh seksi bawahannya.
                    @else
                        Peserta magang yang aktif ditempatkan pada seksi/subbagian ini (Bidang Induk: {{ $divisi->parent->nama_divisi ?? '-' }}).
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $jumlahAktif > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $jumlahAktif > 0 ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    {{ $jumlahAktif }} Peserta Aktif
                </span>
                <a href="{{ route('admin.magang.index', ['divisi_id' => $divisi->id]) }}" class="px-3 py-1 bg-amber-500/10 hover:bg-amber-500/20 text-amber-800 text-xs font-semibold rounded-xl border border-amber-300 transition">
                    Kelola Plotting &rarr;
                </a>
            </div>
        </div>

        @if ($isBidang && $divisi->children->isNotEmpty())
            <!-- Rincian Jumlah Peserta per Seksi di Bawah Bidang Ini -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                    Sebaran Jumlah Peserta per Seksi ({{ $divisi->children->count() }} Seksi)
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                    @foreach ($divisi->children as $child)
                        @php
                            $cCount = $child->jumlah_magang_aktif;
                        @endphp
                        <div class="p-3 rounded-xl border {{ $cCount > 0 ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-white' }} flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate" title="{{ $child->nama_divisi }}">
                                    {{ $child->nama_divisi }}
                                </div>
                                <div class="text-[11px] text-slate-400 truncate">
                                    Pimpinan: {{ $child->nama_pimpinan ?? '-' }}
                                </div>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $cCount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ $cCount }} Peserta
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Daftar Peserta Magang -->
        <div>
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                Daftar Peserta Magang Aktif ({{ $daftarMagangAktif->count() }})
            </h4>

            @if ($daftarMagangAktif->isEmpty())
                <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80 text-center text-slate-400 text-xs">
                    <svg class="w-8 h-8 mx-auto text-slate-300 mb-1.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <p class="font-semibold text-slate-600">Saat ini belum ada peserta magang aktif di unit ini</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Peserta dapat diplotting melalui menu Data Peserta &amp; Plotting.</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($daftarMagangAktif as $magang)
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-white hover:border-blue-300 hover:shadow-xs transition flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($magang->foto)
                                    <img src="{{ asset('storage/' . $magang->foto) }}" alt="{{ $magang->nama_lengkap }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($magang->nama_lengkap, 0, 2)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('admin.magang.show', $magang->id) }}" class="font-bold text-slate-900 text-xs hover:text-blue-600 transition block truncate">
                                        {{ $magang->nama_lengkap }}
                                    </a>
                                    <div class="text-[11px] text-slate-500 truncate">
                                        {{ $magang->instansi_pendidikan ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 flex items-center gap-1.5 mt-0.5">
                                        <span>Unit: <strong class="text-slate-600">{{ $magang->divisi->nama_divisi ?? '-' }}</strong></span>
                                        <span>&bull;</span>
                                        <span>Pembimbing: <strong class="text-slate-600">{{ $magang->pembimbing->nama_lengkap ?? '-' }}</strong></span>
                                    </div>
                                </div>
                            </div>
                            <a href="{{ route('admin.magang.show', $magang->id) }}" class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition shrink-0" title="Detail Peserta">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
