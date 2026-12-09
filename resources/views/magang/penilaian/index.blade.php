@extends('layouts.mobile')
@section('title', 'Lembar Nilai Magang')

@push('head')
<style>
    @media print {
        header, footer, nav, aside, .no-print, #modal-presensi-flow { display: none !important; }
        html, body { background: white !important; color: black !important; margin: 0; padding: 0; width: 100% !important; max-width: 100% !important; }
        main { max-width: 100% !important; padding: 0 !important; margin: 0 !important; }
        .print-sheet { display: block !important; border: none !important; box-shadow: none !important; padding: 0 !important; width: 100% !important; }
        .screen-view { display: none !important; }
        .page-break { page-break-after: always; }
    }
    .nilai-table { width:100%; border-collapse:collapse; font-size:10pt; margin-top:6px; }
    .nilai-table th, .nilai-table td { border:1px solid #000; padding:5px 7px; vertical-align:middle; }
    .nilai-table th { background:#e5e5e5; text-align:center; font-weight:bold; }
    .nilai-table td.c { text-align:center; }
    .nilai-table tfoot td { font-weight:bold; background:#f3f3f3; }
    .judul-bagian { font-size:10.5pt; font-weight:bold; margin:14px 0 4px; }
    .kualifikasi { font-size:9pt; margin-top:10px; }
    .kualifikasi table { border-collapse:collapse; }
    .kualifikasi td { padding:0 14px 0 0; }
    .ttd-nilai { width:100%; margin-top:24px; border-collapse:collapse; page-break-inside:avoid; font-size:10.5pt; }
    .ttd-nilai td { width:50%; text-align:center; vertical-align:top; line-height:1.4; padding:0 10px; border:0; }
    .ttd-nilai .ruang { height:70px; }
    .ttd-nilai .nm { font-weight:bold; text-decoration:underline; }
</style>
@endpush

@section('content')
<header class="no-print sticky-top-nav -mx-4 mb-4 flex items-center gap-3 border-b border-slate-200/80 bg-white/85 px-4 pb-3 backdrop-blur-xl lg:mx-0 lg:rounded-2xl lg:border">
    <a href="{{ route('magang.rekap') }}" class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-slate-300 bg-white text-lg hover:bg-slate-50 transition shadow-xs" aria-label="Kembali ke Riwayat">
        <svg class="w-5 h-5 text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
    </a>
    <div class="min-w-0 flex-1">
        <h1 class="text-base font-extrabold leading-tight text-slate-900 truncate">Riwayat & Cetak Dokumen</h1>
        <p class="text-xs text-slate-500 font-medium truncate">Lembar Nilai Magang</p>
    </div>
</header>

@include('layouts.partials.mobile-alerts')

<div class="space-y-4">

    @if(!$penilaian)
        {{-- Belum Dinilai Card --}}
        <section class="rounded-3xl glass-card p-8 shadow-sm text-center min-h-[340px] flex flex-col items-center justify-center space-y-3">
            <div class="w-16 h-16 rounded-3xl bg-amber-50 text-amber-500 mx-auto flex items-center justify-center shadow-2xs border border-amber-200">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Penilaian Belum Diterbitkan</h2>
                <p class="text-xs text-slate-500 max-w-xs mx-auto mt-1 leading-relaxed">
                    Pembimbing lapangan belum menginput evaluasi nilai akhir. Pastikan presensi dan aktivitas Anda telah lengkap.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('magang.rekap') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-300 text-slate-700 rounded-xl text-xs font-bold shadow-xs hover:bg-slate-50 transition">
                    Kembali ke Riwayat
                </a>
            </div>
        </section>
    @else
        {{-- Screen View (Mobile Card Layout) --}}
        <div class="screen-view space-y-4">
            {{-- Summary Card --}}
            <section class="rounded-3xl glass-card p-5 shadow-sm space-y-4">
                <div class="rounded-2xl glass-subcard p-5 border border-white text-center space-y-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">
                        {{ $penilaian->is_akumulasi ? 'NILAI AKHIR MAGANG (AKUMULASI)' : 'NILAI AKHIR MAGANG' }}
                    </span>
                    <p class="text-4xl font-black text-brand">{{ $penilaian->total_nilai }} <span class="text-sm font-semibold text-slate-400">/ 100</span></p>
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-800">
                        Predikat: {{ $penilaian->predikat }} ({{ $penilaian->keterangan_predikat }})
                    </div>
                    @if ($penilaian->is_akumulasi)
                        <p class="text-[11px] text-purple-700 font-bold mt-1">
                            Nilai diakumulasikan dari {{ $penilaian->jumlah_pembimbing }} Pembimbing Lapangan
                        </p>
                    @endif
                </div>

                {{-- Identitas Singkat --}}
                <div class="rounded-2xl glass-subcard p-4 border border-white space-y-2.5 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-slate-200/60">
                        <span class="text-slate-500 shrink-0">Nama Lengkap</span>
                        <span class="font-bold text-slate-900 text-right min-w-0 break-words ml-2">{{ $penilaian->magang->nama_lengkap }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200/60">
                        <span class="text-slate-500 shrink-0">NIM / NIS</span>
                        <span class="font-bold text-slate-900 text-right min-w-0 break-words ml-2">{{ $penilaian->magang->no_induk }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-200/60">
                        <span class="text-slate-500 shrink-0">Lembaga</span>
                        <span class="font-bold text-slate-900 text-right min-w-0 break-words ml-2">{{ $penilaian->magang->instansi_pendidikan }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-500 shrink-0">Pembimbing Lapangan</span>
                        <span class="font-bold text-slate-900 text-right min-w-0 break-words ml-2">
                            @if ($penilaian->is_akumulasi)
                                {{ $penilaian->jumlah_pembimbing }} Pembimbing (Multi-Unit)
                            @else
                                {{ $penilaian->pembimbing->nama_lengkap ?? ($magang->pembimbing->nama_lengkap ?? '-') }}
                            @endif
                        </span>
                    </div>
                </div>

                {{-- Rincian Kriteria Penilaian --}}
                <div class="rounded-2xl glass-subcard p-4 border border-white space-y-2.5">
                    <p class="text-xs font-extrabold text-slate-900">
                        {{ $penilaian->is_akumulasi ? 'Rincian Nilai Akumulasi Kriteria' : 'Rincian Kriteria Penilaian' }}
                    </p>
                    <div class="space-y-2">
                        @foreach($penilaian->detail as $detail)
                            @php
                                $bobot = $detail->kriteria->bobot ?? 0;
                                $terbobot = $detail->terbobot ?? round(($detail->nilai * $bobot) / 100, 2);
                            @endphp
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-white/70 border border-white text-xs">
                                <div class="min-w-0 flex-1 pr-2">
                                    <p class="font-bold text-slate-900 truncate">{{ $detail->kriteria->nama ?? 'Kriteria #' . $detail->kriteria_id }}</p>
                                    <p class="text-[11px] text-slate-500">Bobot {{ $bobot }}%</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-sm font-black text-brand">{{ $detail->nilai }}</span>
                                    <span class="text-[10px] text-slate-400 block">({{ $terbobot }})</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Riwayat Evaluasi Masing-Masing Pembimbing (Khusus Multi-Pembimbing) --}}
                @if ($penilaian->is_akumulasi && isset($evaluasiList) && $evaluasiList->count() > 1)
                    <div class="rounded-2xl glass-subcard p-4 border border-white space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-extrabold text-slate-900">Riwayat Nilai per Pembimbing &amp; Unit</p>
                            <span class="text-[10px] font-bold text-purple-700 bg-purple-50 border border-purple-200 px-2 py-0.5 rounded-full">
                                {{ $evaluasiList->count() }} Evaluasi
                            </span>
                        </div>

                        <div class="space-y-2.5">
                            @foreach($evaluasiList as $ev)
                                <div class="p-3 rounded-xl bg-white/80 border border-slate-200/80 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="text-xs font-bold text-slate-900 block">
                                                {{ $ev->penempatanMagang?->divisi?->nama_divisi ?? ($magang->divisi->nama_divisi ?? 'Unit Kerja') }}
                                            </span>
                                            <span class="text-[11px] text-slate-500">
                                                Pembimbing: <strong>{{ $ev->pembimbing->nama_lengkap ?? '-' }}</strong>
                                            </span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-sm font-black text-brand">{{ $ev->total_nilai }}</span>
                                            <span class="text-[10px] font-bold text-emerald-700 block">({{ $ev->predikat }})</span>
                                        </div>
                                    </div>

                                    {{-- Kriteria Mini Grid --}}
                                    <div class="pt-2 border-t border-slate-100 grid grid-cols-2 gap-1.5 text-[11px]">
                                        @foreach($ev->detail as $evDetail)
                                            <div class="flex items-center justify-between text-slate-600">
                                                <span class="truncate mr-1">{{ $evDetail->kriteria?->nama ?? 'Kriteria' }}:</span>
                                                <span class="font-bold text-slate-800">{{ $evDetail->nilai }}</span>
                                            </div>
                                        @endforeach
                                    </div>

                                    {{-- Rincian Hasil Karya per Pembimbing / Unit --}}
                                    @if(!empty($ev->hasil_karya) && count(array_filter($ev->hasil_karya)) > 0)
                                        <div class="pt-2 border-t border-slate-100 text-[11px] space-y-1">
                                            <span class="font-bold text-slate-700 block">Hasil Karya pada Unit / Pembimbing Ini:</span>
                                            <ol class="list-decimal list-inside space-y-0.5 text-slate-600 pl-1">
                                                @foreach(array_filter($ev->hasil_karya) as $hk)
                                                    <li class="font-medium leading-relaxed">{{ $hk }}</li>
                                                @endforeach
                                            </ol>
                                        </div>
                                    @endif

                                    <div class="text-[10px] text-slate-400 text-right">
                                        Dinilai: {{ $ev->created_at ? $ev->created_at->format('d M Y') : '-' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Hasil Karya Peserta Magang (Gabungan / Tunggal) --}}
                @if(!empty($penilaian->hasil_karya) && count(array_filter($penilaian->hasil_karya)) > 0)
                    <div class="rounded-2xl glass-subcard p-4 border border-white space-y-2 text-xs">
                        <div class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-brand" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                            <p class="font-extrabold text-slate-900">
                                {{ ($penilaian->is_akumulasi && isset($evaluasiList) && $evaluasiList->count() > 1) ? 'Hasil Karya Gabungan (Seluruh Unit / Pembimbing)' : 'Hasil Karya Peserta Magang' }}
                            </p>
                        </div>
                        <ol class="list-decimal list-inside space-y-1 text-slate-700 bg-white/70 p-3 rounded-xl border border-white">
                            @foreach(array_filter($penilaian->hasil_karya) as $karya)
                                <li class="font-medium leading-relaxed">{{ $karya }}</li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                @if(isset($penilaian->catatan) && $penilaian->catatan)
                    <div class="rounded-2xl glass-subcard p-4 border border-white space-y-1.5 text-xs">
                        <p class="font-extrabold text-slate-900">Catatan Evaluasi Pembimbing</p>
                        <p class="text-slate-600 leading-relaxed bg-white/70 p-3 rounded-xl border border-white whitespace-pre-line">{{ $penilaian->catatan }}</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Printable Sheet (Official Print Version) --}}
        <div class="print-sheet hidden bg-white p-8 border border-slate-300">
            @include('admin.cetak.partials.kop-surat')

            <div class="text-center my-4">
                <h3 class="text-base font-bold uppercase tracking-wider">LEMBAR PENILAIAN AKHIR MAGANG</h3>
                <p class="text-xs text-slate-600">Praktik Kerja Lapangan (PKL) / Program Internship</p>
            </div>

            <table class="info-table" style="width: 100%; margin-bottom: 14px;">
                <colgroup>
                    <col style="width: 185px;">
                    <col style="width: 15px;">
                    <col>
                </colgroup>
                <tr><td class="k" style="width: 185px; white-space: nowrap;">Nama Peserta Magang</td><td class="s" style="width: 15px; text-align: center;">:</td><td><strong>{{ $penilaian->magang->nama_lengkap }}</strong></td></tr>
                <tr><td class="k" style="white-space: nowrap;">Nomor Induk (NIS/NIM)</td><td class="s" style="text-align: center;">:</td><td>{{ $penilaian->magang->no_induk ?? '-' }}</td></tr>
                <tr><td class="k" style="white-space: nowrap;">Asal Lembaga / Kampus</td><td class="s" style="text-align: center;">:</td><td>{{ $penilaian->magang->instansi_pendidikan ?? '-' }}</td></tr>
                <tr><td class="k" style="white-space: nowrap;">Program Studi / Jurusan</td><td class="s" style="text-align: center;">:</td><td>{{ $penilaian->magang->jurusan ?? '-' }}</td></tr>
                <tr><td class="k" style="white-space: nowrap;">Unit / Divisi Penempatan</td><td class="s" style="text-align: center;">:</td><td>{{ $penilaian->penempatanMagang->divisi->nama_divisi ?? ($penilaian->magang->divisi->nama_divisi ?? '-') }}</td></tr>
                <tr>
                    <td class="k" style="white-space: nowrap;">Periode Magang</td>
                    <td class="s" style="text-align: center;">:</td>
                    <td>
                        @if($penilaian->magang->tanggal_mulai && $penilaian->magang->tanggal_selesai)
                            {{ \Carbon\Carbon::parse($penilaian->magang->tanggal_mulai)->locale('id')->isoFormat('D MMMM Y') }} sampai {{ \Carbon\Carbon::parse($penilaian->magang->tanggal_selesai)->locale('id')->isoFormat('D MMMM Y') }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            </table>

            <table class="nilai-table">
                <thead>
                    <tr>
                        <th style="width:8%">No</th>
                        <th>Unsur / Kriteria Penilaian</th>
                        <th style="width:25%">Nilai Angka</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penilaian->detail as $index => $detail)
                        <tr>
                            <td class="c">{{ $loop->iteration }}</td>
                            <td>{{ $detail->kriteria->nama ?? 'Kriteria #' . $detail->kriteria_id }}</td>
                            <td class="c"><strong>{{ $detail->nilai }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align:right">TOTAL NILAI AKHIR</td>
                        <td class="c font-bold">{{ $penilaian->total_nilai }}</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align:right">PREDIKAT KELULUSAN</td>
                        <td class="c font-bold">{{ $penilaian->predikat }} ({{ $penilaian->keterangan_predikat }})</td>
                    </tr>
                </tfoot>
            </table>

            {{-- Hasil Karya Peserta Magang (Opsional) --}}
            @if(!empty($penilaian->hasil_karya) && count(array_filter($penilaian->hasil_karya)) > 0)
                <div style="margin-top: 10px; font-size: 9.5pt; page-break-inside: avoid;">
                    <div style="font-weight: bold; color: #000; margin-bottom: 4px;">Hasil Karya Peserta Magang:</div>
                    <ol style="margin: 0; padding-left: 20px; color: #111; line-height: 1.5;">
                        @foreach(array_filter($penilaian->hasil_karya) as $karya)
                            <li>{{ $karya }}</li>
                        @endforeach
                    </ol>
                </div>
            @endif

            @php
                $penandatanganNama = $magang->penandatangan_nama_sertifikat;
                $penandatanganNip = $magang->penandatangan_nip_sertifikat;
                $penandatanganJabatan = $magang->penandatangan_jabatan_sertifikat;
            @endphp
            <table class="ttd-nilai">
                <tr>
                    <td>
                        <div>Mengetahui &amp; Mengesahkan,</div>
                        <div>Pembimbing Lapangan</div>
                        <div class="ruang"></div>
                        <div class="nm">{{ $penilaian->pembimbing->nama_lengkap }}</div>
                        <div>NIP. {{ $penilaian->pembimbing->nip ?? '-' }}</div>
                    </td>
                    <td>
                        <div>{{ $pengaturan->kota_surat ?? 'Banjarbaru' }}, {{ \Carbon\Carbon::now()->locale('id')->isoFormat('D MMMM Y') }}</div>
                        <div>{{ $penandatanganJabatan }}</div>
                        <div class="ruang" style="display: flex; align-items: center; justify-content: center;">
                            @if(!empty($qrCodeDataUri))
                                <img src="{{ $qrCodeDataUri }}" style="height: 17mm; width: 17mm; object-fit: contain;" alt="QR Code Pengesahan Pimpinan">
                            @endif
                        </div>
                        <div class="nm">{{ $penandatanganNama }}</div>
                        <div>NIP. {{ $penandatanganNip }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Cetak Penilaian Action Button --}}
        <div class="no-print pt-1">
            <a href="{{ route('magang.penilaian.cetak') }}" target="_blank"
               class="w-full flex items-center justify-center gap-2 rounded-2xl bg-brand hover:bg-brand-dark py-3.5 text-sm font-extrabold text-white shadow-xs transition active:scale-[.99]">
                <span>📄 Cetak Lembar Penilaian (PDF)</span>
            </a>
        </div>
    @endif

</div>
@endsection