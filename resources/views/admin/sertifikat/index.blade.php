@extends('layouts.admin')

@section('title', 'Template Sertifikat Magang')

@section('content')
<div class="space-y-6">

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Template Sertifikat Magang</h1>
        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.penilaian.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Pengesahan Sertifikat Peserta</span>
            </a>
            <a
                href="{{ route('admin.sertifikat.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-md shadow-blue-500/20 hover:shadow-lg hover:shadow-blue-500/30 transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Template</span>
            </a>
        </div>
    </div>

    <!-- Alert Notifikasi Sukses -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="text-xs font-bold text-emerald-900">Berhasil!</p>
                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <!-- Daftar Template Sertifikat -->
    @if($templates->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-xs space-y-4">
            <h3 class="text-base font-bold text-slate-800">Belum Ada Template Sertifikat</h3>
            <a
                href="{{ route('admin.sertifikat.create') }}"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Template Tahun {{ $currentYear }}</span>
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($templates as $tmpl)
                @php
                    $isTahunIni = $tmpl->tahun === $currentYear;
                    $hasCustomBg = $tmpl->hasCustomBackground();
                @endphp
                <div class="bg-white rounded-2xl border {{ $isTahunIni ? 'border-blue-300 ring-2 ring-blue-500/10' : 'border-slate-200/80' }} shadow-xs overflow-hidden flex flex-col justify-between transition hover:shadow-md">
                    <div>
                        <!-- Header Kartu: Tahun & Status -->
                        <div class="p-5 border-b border-slate-100 flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-lg font-black text-slate-900 tracking-tight">Tahun {{ $tmpl->tahun }}</span>
                                    @if($isTahunIni)
                                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-blue-100 text-blue-800">
                                            Tahun Berjalan
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs font-semibold text-slate-500 mt-0.5 truncate">{{ $tmpl->nama_periode }}</p>
                            </div>
                            <div>
                                @if($tmpl->is_aktif)
                                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">
                                        Nonaktif
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Pratinjau Thumbnail Background -->
                        <div class="p-5 space-y-4">
                            <div class="relative w-full aspect-[1.414/1] rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shadow-inner group">
                                @if($hasCustomBg)
                                    <img
                                        src="{{ $tmpl->background_url }}"
                                        alt="Background Sertifikat {{ $tmpl->tahun }}"
                                        class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-300"
                                    >
                                @else
                                    <div class="w-full h-full bg-[#ebf1ff] relative flex items-center justify-center p-4">
                                        <img src="{{ asset('images/sertifikat/bahan-1.png') }}" class="absolute top-0 left-0 w-1/4" alt="Dekorasi TL">
                                        <img src="{{ asset('images/sertifikat/bahan-2.png') }}" class="absolute bottom-0 right-0 w-1/3" alt="Dekorasi BR">
                                        <div class="relative z-10 text-center bg-white/90 backdrop-blur-xs p-3 rounded-lg border border-sky-200 shadow-2xs">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-900 block">Template Standar</span>
                                            <span class="text-[9px] text-slate-500">Ornamen Sudut Biru</span>
                                        </div>
                                    </div>
                                @endif

                                <!-- Badge Tipe Layout & Posisi di pojok thumbnail -->
                                <div class="absolute bottom-2.5 left-2.5 z-10 flex flex-wrap gap-1">
                                    @if($tmpl->tipe_layout === 'penuh')
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-900/80 text-white backdrop-blur-xs shadow-xs">
                                            Latar Penuh
                                        </span>
                                    @else
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-white/90 text-slate-800 backdrop-blur-xs shadow-xs border border-slate-200">
                                            Kartu Bingkai
                                        </span>
                                    @endif
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-900/80 text-blue-200 backdrop-blur-xs shadow-xs">
                                        {{ $tmpl->posisi_vertikal === 'bawah' ? 'Turun +10mm' : ($tmpl->posisi_vertikal === 'atas' ? 'Naik -10mm' : 'Tengah (Standar)') }}
                                    </span>
                                    @if($tmpl->hasCustomLogo())
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-900/80 text-emerald-200 backdrop-blur-xs shadow-xs">
                                            ✓ Ada Logo
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Info Metadata & Jumlah Peserta -->
                            <div class="space-y-2 text-xs">
                                <div class="flex items-center justify-between text-slate-600">
                                    <span class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                        </svg>
                                        <span>Peserta Periode Ini:</span>
                                    </span>
                                    <strong class="text-slate-900 font-bold">{{ $tmpl->jumlah_peserta }} Peserta</strong>
                                </div>

                                @if($tmpl->keterangan)
                                    <p class="text-[11px] text-slate-500 line-clamp-2 italic pt-1 border-t border-slate-100">
                                        "{{ $tmpl->keterangan }}"
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi Bawah -->
                    <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
                        <a
                            href="{{ route('admin.sertifikat.preview', $tmpl) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs"
                        >
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Pratinjau</span>
                        </a>

                        <div class="flex items-center gap-1.5">
                            <a
                                href="{{ route('admin.sertifikat.edit', $tmpl) }}"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                </svg>
                                <span>Edit</span>
                            </a>

                            <form action="{{ route('admin.sertifikat.destroy', $tmpl) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus template sertifikat tahun {{ $tmpl->tahun }}? Tindakan ini tidak dapat dibatalkan.');">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition cursor-pointer"
                                    title="Hapus template"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
