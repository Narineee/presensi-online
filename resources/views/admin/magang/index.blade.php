@extends('layouts.admin')

@section('title', 'Data Magang & Plotting Penempatan')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman & Tombol Tambah -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Peserta &amp; Plotting Penempatan</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola data anak magang, plotting penempatan unit kerja (bidang &amp; seksi), pembimbing, dan akun login.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.divisi.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-sm font-semibold rounded-xl border border-blue-200 transition">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
                <span>Kelola Data Unit Kerja</span>
            </a>
            <a href="{{ route('admin.magang.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-blue-500/20 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Magang</span>
            </a>
        </div>
    </div>

    <!-- Notifikasi Sukses -->
    @if (session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 1. Panel Ringkasan Plotting Penempatan per Bidang & Seksi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <span>Informasi Plotting Penempatan per Bidang &amp; Seksi</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Pantau jumlah beban peserta magang yang aktif ditempatkan pada masing-masing bidang dan subbagian/seksi.</p>
            </div>
            @if (request('divisi_id'))
                <a href="{{ route('admin.magang.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Tampilkan Semua Plotting</span>
                </a>
            @endif
        </div>

        <!-- Grid Plotting Bidang & Seksi -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mt-5">
            @foreach ($bidangPlotting as $bidang)
                @php
                    $bAktif = $bidang->jumlah_magang_aktif;
                    $isBidangSelected = request('divisi_id') == $bidang->id;
                @endphp
                <div class="rounded-2xl border {{ $isBidangSelected ? 'border-amber-400 bg-amber-50/30 ring-2 ring-amber-400/20' : ($bAktif > 0 ? 'border-blue-200 bg-blue-50/15' : 'border-slate-200/90 bg-white') }} p-4 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <!-- Header Bidang -->
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                                    Bidang
                                </span>
                                <h3 class="font-bold text-slate-900 text-sm mt-1 leading-snug">
                                    {{ $bidang->nama_divisi }}
                                </h3>
                            </div>
                            <a href="{{ route('admin.magang.index', ['divisi_id' => $bidang->id]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold shrink-0 transition {{ $bAktif > 0 ? 'bg-blue-100 text-blue-800 hover:bg-blue-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}" title="Filter peserta di seluruh bidang ini">
                                <span class="w-1.5 h-1.5 rounded-full {{ $bAktif > 0 ? 'bg-blue-600' : 'bg-slate-400' }}"></span>
                                <span>{{ $bAktif }} Terplotting</span>
                            </a>
                        </div>

                        <!-- Daftar Seksi & Beban Plotting -->
                        <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                                <span>Seksi Penempatan</span>
                                <span>Peserta Aktif</span>
                            </div>
                            @forelse ($bidang->children as $seksi)
                                @php
                                    $sAktif = $seksi->magang_aktif_count ?? $seksi->magang->where('status', 'aktif')->count();
                                    $isSeksiSelected = request('divisi_id') == $seksi->id;
                                @endphp
                                <a
                                    href="{{ route('admin.magang.index', ['divisi_id' => $seksi->id]) }}"
                                    class="flex items-center justify-between text-xs py-1.5 px-2.5 rounded-xl transition {{ $isSeksiSelected ? 'bg-amber-100 text-amber-900 font-bold border border-amber-300' : ($sAktif > 0 ? 'bg-white shadow-2xs border border-blue-200/80 hover:bg-blue-50/50' : 'hover:bg-slate-50 text-slate-600') }}"
                                    title="Klik untuk filter peserta magang di seksi ini"
                                >
                                    <span class="truncate mr-2 {{ $sAktif > 0 ? 'font-semibold text-slate-800' : 'text-slate-600' }}">
                                        {{ $seksi->nama_divisi }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $sAktif > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $sAktif }}
                                    </span>
                                </a>
                            @empty
                                <p class="text-[11px] text-slate-400 italic">Tidak ada seksi di bawah bidang ini.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                        <span class="text-slate-400">Total: {{ $bidang->children->count() }} Seksi</span>
                        <a href="{{ route('admin.magang.index', ['divisi_id' => $bidang->id]) }}" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center gap-0.5">
                            <span>Lihat Semua di Bidang Ini</span>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 2. Filter & Pencarian Peserta Magang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
        <form method="GET" action="{{ route('admin.magang.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Search Input -->
                <div class="relative min-w-[240px]">
                    <svg class="w-4 h-4 absolute left-3 top-3 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama, NIM, instansi, jurusan..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 font-medium"
                    >
                </div>

                <!-- Filter Unit Kerja / Plotting -->
                <select name="divisi_id" class="text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 font-medium text-slate-700 max-w-[280px]">
                    <option value="">-- Semua Unit Penempatan --</option>
                    @foreach ($bidangPlotting as $b)
                        <optgroup label="[Bidang] {{ $b->nama_divisi }} ({{ $b->jumlah_magang_aktif }} peserta)">
                            <option value="{{ $b->id }}" {{ request('divisi_id') == $b->id ? 'selected' : '' }}>
                                Semua di {{ $b->nama_divisi }}
                            </option>
                            @foreach ($b->children as $s)
                                <option value="{{ $s->id }}" {{ request('divisi_id') == $s->id ? 'selected' : '' }}>
                                    &nbsp;&nbsp;&bull; {{ $s->nama_divisi }} ({{ $s->magang_aktif_count ?? $s->magang->where('status', 'aktif')->count() }} peserta)
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>

                <!-- Filter Status -->
                <select name="status" class="text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 font-medium text-slate-700">
                    <option value="">-- Semua Status --</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="cuti" {{ request('status') === 'cuti' ? 'selected' : '' }}>Cuti</option>
                </select>

                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer">
                    Filter
                </button>

                @if (request()->hasAny(['search', 'divisi_id', 'status']))
                    <a href="{{ route('admin.magang.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">
                        Reset
                    </a>
                @endif
            </div>

            <div class="text-xs text-slate-500 font-medium">
                @if ($selectedDivisi)
                    Plotting di: <strong class="text-slate-800">{{ $selectedDivisi->nama_divisi }}</strong> &bull;
                @endif
                Total <strong>{{ $magang->total() }}</strong> Peserta
            </div>
        </form>
    </div>

    <!-- 3. Tabel Data Magang & Plotting -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">No</th>
                        <th class="px-6 py-4">Peserta Magang</th>
                        <th class="px-6 py-4">Instansi &amp; Jurusan</th>
                        <th class="px-6 py-4">Plotting Penempatan &amp; Pembimbing</th>
                        <th class="px-6 py-4">Akun Login</th>
                        <th class="px-6 py-4 text-center">Periode &amp; Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($magang as $index => $item)
                        @php
                            $penempatanAktif = $item->penempatanAktif;
                            $divisiTampil = $penempatanAktif ? $penempatanAktif->divisi : $item->divisi;
                            $pembimbingTampil = $penempatanAktif ? ($penempatanAktif->pembimbingEfektif ?? $item->pembimbing) : $item->pembimbing;
                            $bidangIndukTampil = $divisiTampil?->bidang_induk;
                            $jumlahDiUnit = $divisiTampil ? $divisiTampil->magang->where('status', 'aktif')->count() : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 font-semibold text-slate-900">
                                {{ $magang->firstItem() + $index }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($item->foto)
                                        <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama_lengkap }}" class="w-10 h-10 rounded-full object-cover border border-slate-200">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs">
                                            {{ strtoupper(substr($item->nama_lengkap, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('admin.magang.show', $item->id) }}" class="font-bold text-slate-900 hover:text-blue-600 transition" title="Lihat Detail Peserta & Plotting Penempatan">
                                                {{ $item->nama_lengkap }}
                                            </a>
                                            @if ($item->jenis_kelamin === 'L')
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/60" title="Laki-laki">L</span>
                                            @elseif ($item->jenis_kelamin === 'P')
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-pink-50 text-pink-700 border border-pink-200/60" title="Perempuan">P</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-400">No. Induk: {{ $item->no_induk ?? '-' }}</div>
                                        @if ($item->no_hp)
                                            <div class="text-[11px] text-slate-500">HP: {{ $item->no_hp }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <div class="font-semibold text-slate-800">{{ $item->instansi_pendidikan ?? '-' }}</div>
                                <div class="text-slate-500">{{ $item->jurusan ?? '-' }}</div>
                            </td>

                            <!-- Kolom Plotting Penempatan & Pembimbing -->
                            <td class="px-6 py-4 text-xs">
                                <div class="space-y-1">
                                    <!-- Unit / Seksi -->
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-slate-900 text-sm">
                                            {{ $divisiTampil->nama_divisi ?? 'Belum Diplotting' }}
                                        </span>
                                        @if ($penempatanAktif)
                                            <span class="inline-flex items-center gap-0.5 text-[9px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                                <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                                                Rotasi
                                            </span>
                                        @endif
                                    </div>

                                    <!-- Bidang Induk jika unit ini merupakan seksi -->
                                    @if ($divisiTampil && $divisiTampil->parent_id)
                                        <div class="text-[11px] text-slate-500 flex items-center gap-1">
                                            <span class="text-slate-400">Bidang:</span>
                                            <span class="font-medium text-slate-700">{{ $bidangIndukTampil->nama_divisi ?? '-' }}</span>
                                        </div>
                                    @endif

                                    <!-- Pembimbing Lapangan -->
                                    <div class="text-[11px] text-slate-600 pt-0.5">
                                        <span class="text-slate-400">Pembimbing:</span>
                                        <span class="font-semibold text-slate-800">{{ $pembimbingTampil->nama_lengkap ?? '-' }}</span>
                                    </div>

                                    <!-- Badge Jumlah Rekan Magang di Unit Ini -->
                                    @if ($divisiTampil)
                                        <div class="pt-0.5">
                                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                Total di unit ini: {{ $jumlahDiUnit }} peserta magang
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-6 py-4 text-xs">
                                <div class="font-mono font-semibold text-slate-800">
                                    {{ $item->pengguna->username ?? '-' }}
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                    @if ($item->pengguna && $item->pengguna->is_active)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            Non-Aktif
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-2 text-[11px]">
                                    @if ($item->face_registered_at)
                                        <span class="text-emerald-700">Wajah terdaftar</span>
                                        <span class="text-slate-300">&middot;</span>
                                        <a href="{{ route('admin.magang.wajah.foto', $item->id) }}" target="_blank" class="text-blue-600 hover:underline">Lihat foto</a>
                                        <span class="text-slate-300">&middot;</span>
                                        <form action="{{ route('admin.magang.wajah.reset', $item->id) }}" method="POST" class="inline"
                                            onsubmit="return confirm('Reset data wajah {{ $item->nama_lengkap }}? Peserta harus mendaftarkan wajah lagi.');">
                                            @csrf
                                            <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Reset</button>
                                        </form>
                                    @else
                                        <span class="text-amber-700">Belum mendaftarkan wajah</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center text-xs">
                                <div class="font-medium text-slate-600">
                                    {{ $item->tanggal_mulai ? $item->tanggal_mulai->format('d/m/Y') : '-' }} &ndash;
                                    {{ $item->tanggal_selesai ? $item->tanggal_selesai->format('d/m/Y') : '-' }}
                                </div>
                                <div class="mt-1">
                                    @if ($item->status === 'aktif')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            Aktif
                                        </span>
                                    @elseif ($item->status === 'selesai')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800">
                                            Selesai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                            Cuti
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <!-- Tombol Detail / Plotting Penempatan Divisi -->
                                    <a href="{{ route('admin.magang.show', $item->id) }}" class="p-2 rounded-lg text-emerald-600 hover:bg-emerald-50 border border-transparent hover:border-emerald-200 transition" title="Plotting & Penempatan Divisi">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </a>

                                    <!-- Tombol Edit -->
                                    <a href="{{ route('admin.magang.edit', $item->id) }}" class="p-2 rounded-lg text-blue-600 hover:bg-blue-50 border border-transparent hover:border-blue-200 transition" title="Edit Data Magang">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                        </svg>
                                    </a>

                                    <!-- Tombol Nonaktifkan / Aktifkan Akun -->
                                    <form action="{{ route('admin.magang.toggle-status', $item->id) }}" method="POST" class="inline">
                                        @csrf
                                        @if ($item->pengguna && $item->pengguna->is_active)
                                            <button type="submit" class="p-2 rounded-lg text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-200 transition cursor-pointer" title="Nonaktifkan Akun" onclick="return confirm('Nonaktifkan akun login {{ $item->nama_lengkap }}? Peserta tidak akan bisa login ke sistem.');">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                </svg>
                                            </button>
                                        @else
                                            <button type="submit" class="p-2 rounded-lg text-emerald-600 hover:bg-emerald-50 border border-transparent hover:border-emerald-200 transition cursor-pointer" title="Aktifkan Akun" onclick="return confirm('Aktifkan kembali akun login {{ $item->nama_lengkap }} agar dapat login ke sistem?');">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342" />
                                </svg>
                                <p class="text-base font-semibold text-slate-600">Belum ada data anak magang</p>
                                <p class="text-xs text-slate-400 mt-1">Silakan klik tombol "Tambah Magang" atau sesuaikan filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($magang->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $magang->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
