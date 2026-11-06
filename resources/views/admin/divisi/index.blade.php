@extends('layouts.admin')

@section('title', 'Data Divisi & Unit Kerja')

@section('content')
<div class="space-y-6">
    <!-- Header Halaman & Tombol Tambah -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Unit Kerja &amp; Bidang</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola struktur bidang, seksi/subbagian, pimpinan, dan sebaran peserta magang yang bertugas.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.magang.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-amber-500/10 hover:bg-amber-500/20 text-amber-700 text-sm font-semibold rounded-xl border border-amber-300 transition">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
                <span>Lihat Plotting Magang</span>
            </a>
            <a href="{{ route('admin.divisi.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-blue-500/20 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Unit Kerja</span>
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

    <!-- 1. Ringkasan Statistik & Distribusi Peserta Magang per Bidang & Seksi -->
    @php
        $totalBidang = $semuaBidang->count();
        $totalSeksi = $semuaBidang->sum(fn($b) => $b->children->count());
        $totalMagangAktif = $semuaBidang->sum(fn($b) => $b->jumlah_magang_aktif);
        $totalUnitTerisi = $semuaBidang->filter(fn($b) => $b->jumlah_magang_aktif > 0)->count();
    @endphp

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Bidang Utama</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totalBidang }} <span class="text-xs font-normal text-slate-400">Bidang</span></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Subbagian / Seksi</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totalSeksi }} <span class="text-xs font-normal text-slate-400">Seksi</span></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Peserta Aktif</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $totalMagangAktif }} <span class="text-xs font-normal text-slate-400">Peserta</span></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Bidang Berpenempatan</div>
            <div class="text-2xl font-bold text-blue-600 mt-1">{{ $totalUnitTerisi }} / {{ $totalBidang }} <span class="text-xs font-normal text-slate-400">Bidang</span></div>
        </div>
    </div>

    <!-- 2. Accordion/Card: Sebaran Peserta Magang pada Bidang & Seksi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                    <span>Struktur Bidang &amp; Jumlah Peserta Magang pada Seksi</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Informasi ringkas berapa banyak peserta magang yang bertugas pada setiap bidang dan seksi-seksinya.</p>
            </div>
            <div class="text-xs text-slate-500">
                Klik tombol <span class="font-semibold text-blue-600">Filter</span> pada bidang untuk memfilter tabel di bawah
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mt-5">
            @foreach ($semuaBidang as $b)
                @php
                    $bidangAktif = $b->jumlah_magang_aktif;
                    $hasInterns = $bidangAktif > 0;
                @endphp
                <div class="rounded-xl border {{ $hasInterns ? 'border-blue-200 bg-blue-50/20' : 'border-slate-200/90 bg-white' }} p-4 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <!-- Header Bidang -->
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                                    Bidang Utama
                                </span>
                                <h3 class="font-bold text-slate-900 text-sm mt-1 leading-snug">
                                    {{ $b->nama_divisi }}
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Pimpinan: {{ $b->nama_pimpinan ?? '-' }}
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold shrink-0 {{ $hasInterns ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-slate-100 text-slate-600' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $hasInterns ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $bidangAktif }} Peserta
                            </span>
                        </div>

                        <!-- Daftar Seksi di Bawah Bidang Ini -->
                        <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                Seksi / Subbagian ({{ $b->children->count() }}):
                            </div>
                            @forelse ($b->children as $seksi)
                                @php
                                    $seksiAktif = $seksi->jumlah_magang_aktif;
                                @endphp
                                <div class="flex items-center justify-between text-xs py-1 px-2 rounded-lg {{ $seksiAktif > 0 ? 'bg-white shadow-2xs border border-emerald-200/60' : 'hover:bg-slate-50' }}">
                                    <span class="text-slate-700 font-medium truncate mr-2" title="{{ $seksi->nama_divisi }}">
                                        {{ $seksi->nama_divisi }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $seksiAktif > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $seksiAktif }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-[11px] text-slate-400 italic">Belum ada seksi di bawah bidang ini.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- Footer Kartu -->
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <a href="{{ route('admin.divisi.index', ['bidang_id' => $b->id]) }}" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center gap-1 transition">
                            <span>Filter Tabel</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                        @if ($bidangAktif > 0)
                            <button
                                type="button"
                                onclick="openPesertaModalFromElement(this)"
                                data-title="{{ $b->nama_divisi }}"
                                data-tingkat="Bidang Utama"
                                data-pimpinan="{{ $b->nama_pimpinan ?? '-' }}"
                                data-peserta="{{ json_encode($b->magang_list_formatted) }}"
                                class="text-slate-600 hover:text-slate-900 font-medium inline-flex items-center gap-1 cursor-pointer"
                            >
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>Lihat ({{ $bidangAktif }})</span>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 3. Filter & Pencarian Tabel -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
        <form method="GET" action="{{ route('admin.divisi.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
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
                        placeholder="Cari nama unit kerja / pimpinan..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 font-medium"
                    >
                </div>

                <!-- Filter Tingkat -->
                <select name="tingkat" class="text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 font-medium text-slate-700">
                    <option value="">-- Semua Tingkat Unit --</option>
                    <option value="bidang" {{ request('tingkat') === 'bidang' ? 'selected' : '' }}>Hanya Bidang Utama / Sekretariat</option>
                    <option value="seksi" {{ request('tingkat') === 'seksi' ? 'selected' : '' }}>Hanya Subbagian / Seksi</option>
                </select>

                <!-- Filter Bidang Induk -->
                <select name="bidang_id" class="text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 font-medium text-slate-700">
                    <option value="">-- Pilih Bidang Induk --</option>
                    @foreach ($bidangFilterList as $bf)
                        <option value="{{ $bf->id }}" {{ request('bidang_id') == $bf->id ? 'selected' : '' }}>
                            {{ $bf->nama_divisi }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer">
                    Terapkan Filter
                </button>

                @if (request()->hasAny(['search', 'tingkat', 'bidang_id']))
                    <a href="{{ route('admin.divisi.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">
                        Reset
                    </a>
                @endif
            </div>

            <div class="text-xs text-slate-500 font-medium">
                Menampilkan <strong>{{ $divisi->total() }}</strong> unit kerja
            </div>
        </form>
    </div>

    <!-- 4. Tabel Data Unit Kerja Lengkap dengan Kolom Peserta Magang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4">No</th>
                        <th class="px-6 py-4">Nama Unit Kerja</th>
                        <th class="px-6 py-4">Tingkat / Bidang Induk</th>
                        <th class="px-6 py-4 text-center">Peserta Magang</th>
                        <th class="px-6 py-4">Pimpinan Unit</th>
                        <th class="px-6 py-4">NIP &amp; Jabatan</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($divisi as $index => $item)
                        @php
                            $isBidang = is_null($item->parent_id);
                            $jumlahAktif = $item->jumlah_magang_aktif;
                            $daftarMagang = $item->magang_aktif;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 font-semibold text-slate-900">
                                {{ $divisi->firstItem() + $index }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-900">
                                <div class="flex items-center gap-2">
                                    <span>{{ $item->nama_divisi }}</span>
                                    @if ($isBidang)
                                        <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0" title="Bidang Utama"></span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if ($isBidang)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                        Bidang / Sekretariat
                                    </span>
                                @else
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">
                                            Subbagian / Seksi
                                        </span>
                                        <div class="text-xs font-semibold text-slate-800 flex items-center gap-1">
                                            <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                            <span>{{ $item->parent->nama_divisi ?? '-' }}</span>
                                        </div>
                                    </div>
                                @endif
                            </td>

                            <!-- Kolom Informasi Peserta Magang -->
                            <td class="px-6 py-4 text-center">
                                @if ($isBidang)
                                    <!-- Jika Bidang: Tampilkan total akumulasi bidang + seksi bawahannya -->
                                    <div class="inline-flex flex-col items-center">
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold {{ $jumlahAktif > 0 ? 'bg-indigo-100 text-indigo-800 border border-indigo-300' : 'bg-slate-100 text-slate-600' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $jumlahAktif > 0 ? 'bg-indigo-600' : 'bg-slate-400' }}"></span>
                                            {{ $jumlahAktif }} Peserta
                                        </span>
                                        <span class="text-[10px] text-slate-400 mt-1 block">
                                            (Total Bidang &amp; Seksi)
                                        </span>
                                        @if ($jumlahAktif > 0)
                                            <button
                                                type="button"
                                                onclick="openPesertaModalFromElement(this)"
                                                data-title="{{ $item->nama_divisi }}"
                                                data-tingkat="Bidang Utama"
                                                data-pimpinan="{{ $item->nama_pimpinan ?? '-' }}"
                                                data-peserta="{{ json_encode($item->magang_list_formatted) }}"
                                                class="text-[11px] text-blue-600 hover:text-blue-800 font-semibold underline mt-1 cursor-pointer"
                                            >
                                                Lihat Rincian
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <!-- Jika Seksi: Tampilkan peserta pada seksi ini -->
                                    <div class="inline-flex flex-col items-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold {{ $jumlahAktif > 0 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-slate-100 text-slate-500' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $jumlahAktif > 0 ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $jumlahAktif }} Peserta
                                        </span>
                                        @if ($jumlahAktif > 0)
                                            <button
                                                type="button"
                                                onclick="openPesertaModalFromElement(this)"
                                                data-title="{{ $item->nama_divisi }}"
                                                data-tingkat="Seksi ({{ $item->parent->nama_divisi ?? '-' }})"
                                                data-pimpinan="{{ $item->nama_pimpinan ?? '-' }}"
                                                data-peserta="{{ json_encode($item->magang_list_formatted) }}"
                                                class="text-[11px] text-blue-600 hover:text-blue-800 font-semibold underline mt-1 cursor-pointer"
                                            >
                                                Lihat Rincian
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="px-6 py-4 font-medium text-slate-800">
                                {{ $item->nama_pimpinan ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500">
                                <div><span class="font-semibold text-slate-700">NIP:</span> {{ $item->nip_pimpinan ?? '-' }}</div>
                                <div><span class="font-semibold text-slate-700">Jabatan:</span> {{ $item->jabatan_pimpinan ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <!-- Tombol Edit -->
                                    <a href="{{ route('admin.divisi.edit', $item->id) }}" class="p-2 rounded-lg text-blue-600 hover:bg-blue-50 border border-transparent hover:border-blue-200 transition" title="Edit Divisi & Lihat Magang">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                        </svg>
                                    </a>

                                    <!-- Tombol Hapus -->
                                    <form action="{{ route('admin.divisi.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus divisi {{ $item->nama_divisi }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-lg text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-200 transition cursor-pointer" title="Hapus Divisi">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                                </svg>
                                <p class="text-base font-semibold text-slate-600">Belum ada data unit kerja</p>
                                <p class="text-xs text-slate-400 mt-1">Silakan sesuaikan filter atau klik tombol "Tambah Unit Kerja" untuk menambahkan unit baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($divisi->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $divisi->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal: Rincian Peserta Magang pada Unit Kerja -->
<div id="modal-peserta-divisi" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
        <!-- Modal Header -->
        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
            <div>
                <span id="modal-tingkat-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200/60 mb-1">
                    Tingkat Unit
                </span>
                <h3 id="modal-unit-title" class="text-lg font-bold text-slate-900">Nama Unit Kerja</h3>
                <p id="modal-pimpinan-text" class="text-xs text-slate-500 mt-0.5">Pimpinan Unit</p>
            </div>
            <button type="button" onclick="closePesertaModal()" class="text-slate-400 hover:text-slate-700 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Modal Body: Daftar Peserta -->
        <div class="p-6 max-h-[65vh] overflow-y-auto">
            <div id="modal-peserta-list" class="space-y-3">
                <!-- Diisi via JavaScript -->
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
            <span id="modal-total-count" class="text-xs text-slate-500 font-medium">Total: 0 Peserta</span>
            <button type="button" onclick="closePesertaModal()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function openPesertaModalFromElement(btn) {
        const title = btn.getAttribute('data-title');
        const tingkat = btn.getAttribute('data-tingkat');
        const pimpinan = btn.getAttribute('data-pimpinan');
        const peserta = JSON.parse(btn.getAttribute('data-peserta') || '[]');

        document.getElementById('modal-unit-title').textContent = title;
        document.getElementById('modal-tingkat-badge').textContent = tingkat;
        document.getElementById('modal-pimpinan-text').textContent = 'Pimpinan: ' + pimpinan;
        document.getElementById('modal-total-count').textContent = 'Total: ' + peserta.length + ' Peserta Aktif';

        const listContainer = document.getElementById('modal-peserta-list');
        listContainer.innerHTML = '';

        if (peserta.length === 0) {
            listContainer.innerHTML = `
                <div class="p-8 text-center text-slate-400">
                    <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <p class="text-sm font-semibold text-slate-600">Tidak ada peserta magang aktif</p>
                    <p class="text-xs text-slate-400 mt-0.5">Belum ada peserta yang ditempatkan pada unit kerja ini.</p>
                </div>
            `;
        } else {
            peserta.forEach(p => {
                const fotoHtml = p.foto
                    ? `<img src="${p.foto}" alt="${p.nama}" class="w-11 h-11 rounded-xl object-cover border border-slate-200">`
                    : `<div class="w-11 h-11 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center font-bold text-sm">${p.nama.substring(0, 2).toUpperCase()}</div>`;

                const itemCard = document.createElement('div');
                itemCard.className = 'p-3.5 rounded-2xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50/20 transition flex items-center justify-between gap-3';
                itemCard.innerHTML = `
                    <div class="flex items-center gap-3 min-w-0">
                        ${fotoHtml}
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <a href="/admin/magang/${p.id}" class="font-bold text-slate-900 text-sm hover:text-blue-600 transition truncate">
                                    ${p.nama}
                                </a>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    ${p.status}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 truncate">
                                ${p.instansi} ${p.jurusan !== '-' ? '&bull; ' + p.jurusan : ''}
                            </p>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-[11px] text-slate-600">
                                <span><strong class="text-slate-400 font-normal">Seksi:</strong> ${p.seksi}</span>
                                <span><strong class="text-slate-400 font-normal">Pembimbing:</strong> ${p.pembimbing}</span>
                                <span><strong class="text-slate-400 font-normal">Periode:</strong> ${p.periode}</span>
                            </div>
                        </div>
                    </div>
                    <a href="/admin/magang/${p.id}" class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold shrink-0 transition" title="Lihat Profil & Penempatan">
                        Detail &rarr;
                    </a>
                `;
                listContainer.appendChild(itemCard);
            });
        }

        const modal = document.getElementById('modal-peserta-divisi');
        modal.classList.remove('hidden');
    }

    function closePesertaModal() {
        const modal = document.getElementById('modal-peserta-divisi');
        modal.classList.add('hidden');
    }

    // Tutup modal jika klik di luar box
    document.getElementById('modal-peserta-divisi')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closePesertaModal();
        }
    });
</script>
@endsection
