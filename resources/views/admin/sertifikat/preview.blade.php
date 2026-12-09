@extends('layouts.admin')

@section('title', 'Pratinjau Sertifikat A4 — Tahun ' . $template->tahun)

@push('head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,700&display=swap" rel="stylesheet">

<style>
    /* Format Kertas A4 Landscape Presisi: 297mm x 210mm */
    .a4-sheet-landscape {
        width: 297mm;
        height: 210mm;
        min-width: 297mm;
        min-height: 210mm;
        max-width: 297mm;
        max-height: 210mm;
        position: relative;
        box-sizing: border-box;
        background-color: #ebf1ff;
        overflow: hidden;
        color: #0c3773;
        font-family: 'Plus Jakarta Sans', Arial, Helvetica, sans-serif;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25), 0 0 0 1px rgba(15, 23, 42, 0.08);
        user-select: text;
        transform-origin: top center;
    }

    .font-cert-script {
        font-family: 'Great Vibes', 'Brush Script MT', cursive;
    }

    /* Dekorasi Sudut Presisi mm */
    .a4-corner-tl {
        position: absolute;
        top: 0;
        left: 0;
        width: 60mm;
        z-index: 2;
        pointer-events: none;
    }

    .a4-corner-br {
        position: absolute;
        top: 138mm;
        left: 212mm;
        width: 85mm;
        z-index: 2;
        pointer-events: none;
    }

    /* Kartu Sertifikat Utama (Absolut mm) */
    .a4-cert-card {
        position: absolute;
        left: 10mm;
        width: 277mm;
        box-sizing: border-box;
        z-index: 5;
        transition: top 0.2s ease;
    }

    .a4-section-table {
        width: 100%;
        height: 100%;
        border-collapse: collapse;
    }

    /* Viewport Area Pembungkus dengan Grid Background Blueprint/Canvas */
    .preview-canvas-viewport {
        background-color: #0f172a;
        background-image: 
            radial-gradient(circle at 50% 50%, rgba(30, 41, 59, 0.8) 0%, rgba(15, 23, 42, 1) 100%),
            linear-gradient(to right, rgba(255, 255, 255, 0.04) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
        background-size: 100% 100%, 20px 20px, 20px 20px;
        min-height: 580px;
        position: relative;
    }

    /* Media Print */
    @media print {
        header, aside, .no-print, nav, .preview-toolbar {
            display: none !important;
        }
        body, html {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .preview-canvas-viewport {
            background: transparent !important;
            padding: 0 !important;
            min-height: auto !important;
        }
        #a4-scale-container {
            transform: none !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 297mm !important;
            height: 210mm !important;
        }
        .a4-sheet-landscape {
            box-shadow: none !important;
            margin: 0 !important;
            page-break-after: avoid !important;
        }
    }
</style>
@endpush

@section('content')
<div class="space-y-5">

    <!-- Top Action Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.sertifikat.index') }}" class="p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg font-black text-slate-900 tracking-tight">Pratinjau Sertifikat — Periode {{ $template->tahun }}</h1>
                    <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full {{ $template->tipe_layout === 'penuh' ? 'bg-indigo-100 text-indigo-800 border border-indigo-200' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                        Layout: {{ ucfirst($template->tipe_layout) }}
                    </span>
                    <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                        Posisi: {{ $template->label_posisi_vertikal }}
                    </span>
                    @if($template->hasCustomLogo())
                        <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-800 border border-sky-200">
                            ✓ Logo Terpasang
                        </span>
                    @endif
                    @if($template->is_aktif)
                        <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Aktif
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">{{ $template->nama_periode }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Zoom Controls -->
            <div class="flex items-center bg-slate-100 border border-slate-200 rounded-xl p-1 text-xs">
                <button type="button" onclick="setCertZoom('fit')" id="btn-zoom-fit" class="px-2.5 py-1.5 font-bold rounded-lg transition bg-white text-slate-900 shadow-xs cursor-pointer">
                    Sesuai Layar
                </button>
                <button type="button" onclick="setCertZoom(0.7)" id="btn-zoom-70" class="px-2.5 py-1.5 font-bold text-slate-600 hover:text-slate-900 rounded-lg transition cursor-pointer">
                    70%
                </button>
                <button type="button" onclick="setCertZoom(1.0)" id="btn-zoom-100" class="px-2.5 py-1.5 font-bold text-slate-600 hover:text-slate-900 rounded-lg transition cursor-pointer">
                    100% (A4 Asli)
                </button>
            </div>

            <!-- Tombol Unduh PDF Asli mPDF -->
            <a
                href="{{ route('admin.sertifikat.preview', ['sertifikat' => $template, 'format' => 'pdf']) }}"
                target="_blank"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 hover:shadow-lg transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>Unduh PDF Resmi</span>
            </a>

            <!-- Tombol Edit Template -->
            <a
                href="{{ route('admin.sertifikat.edit', $template) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition shadow-xs"
            >
                <span>Edit Template</span>
            </a>
        </div>
    </div>

    @php
        $isCustomBg = !empty($customBackgroundUrl);
        $isLayoutPenuh = $template->tipe_layout === 'penuh' && $isCustomBg;
        $cardTopMm = !empty($template) ? $template->card_top_mm : 22.0;
        $cardHeightMm = 166.0;
        $logoUrl = !empty($customLogoUrl) ? $customLogoUrl : ($template?->logo_url ?? null);
        $penandatanganNama = $template->effective_nama_penandatangan;
        $penandatanganNip = $template->effective_nip_penandatangan;
        $penandatanganJabatan = $template->effective_jabatan_penandatangan;
        $penandatanganPangkat = $template->effective_pangkat_penandatangan;
        $qrUrl = $verificationUrl ?? null;
    @endphp

    <!-- Canvas Preview Board -->
    <div class="rounded-3xl border border-slate-800 overflow-hidden shadow-2xl">
        <!-- Sub-header Toolbar inside Canvas -->
        <div class="preview-toolbar bg-slate-900/90 border-b border-slate-800 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
                <span class="font-semibold text-slate-200">Pratinjau Kertas A4 Landscape (297mm &times; 210mm)</span>
            </div>
            <div class="flex items-center gap-3 text-slate-300">
                <span id="zoom-indicator-text" class="font-mono text-[11px] bg-slate-800 px-2 py-0.5 rounded border border-slate-700">Skala: Fit</span>
                <span class="font-mono text-[11px] bg-blue-900/60 text-blue-300 px-2 py-0.5 rounded border border-blue-700">
                    Margin Atas: {{ $cardTopMm }} mm
                </span>
            </div>
        </div>

        <!-- Scrollable / Scalable Canvas Viewport -->
        <div id="viewport-wrapper" class="preview-canvas-viewport p-4 sm:p-8 flex justify-center items-start overflow-auto">
            
            <!-- Scalable Container -->
            <div id="a4-scale-container" style="width: 297mm; height: 210mm; transform-origin: top center; transition: transform 0.15s ease-out;">

                <!-- Lembar Sertifikat A4 Asli -->
                <div class="a4-sheet-landscape rounded-xs">

                    @if($isCustomBg)
                        {{-- Background Custom Template Per-Periode --}}
                        <div style="position: absolute; top: 0; left: 0; width: 297mm; height: 210mm; z-index: 1;">
                            <img src="{{ $customBackgroundUrl }}" style="width: 297mm; height: 210mm; object-fit: fill;" alt="Background Sertifikat">
                        </div>
                    @else
                        {{-- Background Default: Dekorasi Sudut Kiri Atas --}}
                        <div class="a4-corner-tl">
                            <img src="{{ asset('images/sertifikat/bahan-1.png') }}" style="width: 60mm;" alt="Dekorasi Sudut Kiri Atas">
                        </div>

                        {{-- Dekorasi Sudut Kanan Bawah --}}
                        <div class="a4-corner-br">
                            <img src="{{ asset('images/sertifikat/bahan-2.png') }}" style="width: 85mm;" alt="Dekorasi Sudut Kanan Bawah">
                        </div>
                    @endif

                    {{-- Kartu Sertifikat Utama (Standar Presisi Pas di Tengah Lembar A4) --}}
                    <div id="cert-card-element" class="a4-cert-card" style="top: {{ $cardTopMm }}mm; height: {{ $cardHeightMm }}mm; {{ $isLayoutPenuh ? 'background: transparent; border: none;' : ($isCustomBg ? 'background: rgba(255, 255, 255, 0.94); border: 3.5px solid #bae6fd;' : 'background: #ffffff; border: 3.5px solid #bae6fd;') }}">
                        <div style="padding: 2mm; height: {{ $cardHeightMm - 4 }}mm;">
                            <div style="{{ $isLayoutPenuh ? 'border: none;' : 'border: 1.5px solid #e0f2fe;' }} height: {{ $cardHeightMm - 8 }}mm; padding: 4mm 10mm 2mm 10mm; box-sizing: border-box; text-align: center;">

                                <table class="a4-section-table">
                                    {{-- 1. Header Judul --}}
                                    <tr>
                                        <td style="text-align: center; vertical-align: top; height: 23mm;">
                                            <h1 style="font-size: 38pt; font-weight: 900; letter-spacing: 0.18em; color: #0c3773; margin: 0; line-height: 1; text-transform: uppercase;">
                                                SERTIFIKAT
                                            </h1>
                                            <p style="font-size: 13pt; font-weight: bold; color: #0c3773; margin: 2.5mm 0 0 0; letter-spacing: 0.05em;">
                                                Diberikan kepada:
                                            </p>
                                        </td>
                                    </tr>

                                    {{-- 2. Nama Peserta & Identitas --}}
                                    <tr>
                                        <td style="text-align: center; vertical-align: middle; height: 35mm;">
                                            <p class="font-cert-script" style="font-size: 44pt; color: #c48a28; margin: 0; line-height: 1.1;">
                                                <span style="text-decoration: underline;"><u>{{ $magang->nama_lengkap ?? 'Peserta Magang' }}</u></span>
                                            </p>
                                            <p style="font-size: 9.5pt; font-weight: 500; color: #475569; margin: 0.8mm 0 0 0; letter-spacing: 0.05em;">
                                                Nomor Induk {{ !empty($magang->no_induk) ? $magang->no_induk : '-' }}
                                            </p>
                                            <p style="font-size: 10.5pt; font-weight: 700; color: #0c3773; margin: 1.8mm 0 0 0; letter-spacing: 0.03em;">
                                                Jurusan: {{ !empty($magang->jurusan) ? $magang->jurusan : '-' }}
                                            </p>
                                            <p style="font-size: 10.5pt; font-weight: 700; color: #0c3773; margin: 1mm 0 0 0; letter-spacing: 0.03em;">
                                                Lembaga Pendidikan: {{ !empty($magang->instansi_pendidikan) ? $magang->instansi_pendidikan : '-' }}
                                            </p>
                                        </td>
                                    </tr>

                                    {{-- 3. Paragraf Kegiatan PKL / Magang --}}
                                    <tr>
                                        <td style="text-align: center; vertical-align: middle; height: 23mm;">
                                            <div style="font-size: 13pt; font-weight: 600; color: #0c3773; line-height: 1.55; width: 90%; margin: 0 auto;">
                                                Telah melaksanakan Kegiatan Praktik Kerja Lapangan (PKL)<br>
                                                di {{ $pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika' }} Provinsi Kalimantan Selatan<br>
                                                Pada Tanggal {{ $tanggalMulai }} sampai dengan {{ $tanggalSelesai }}
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- 4. Paragraf Evaluasi Nilai Akhir --}}
                                    <tr>
                                        <td style="text-align: center; vertical-align: middle; height: 21mm;">
                                            <p style="font-size: 12.5pt; font-weight: 500; color: #0c3773; margin: 0;">
                                                Berdasarkan hasil evaluasi, yang bersangkutan memperoleh nilai akhir dengan kualifikasi
                                            </p>
                                            <p style="font-size: 20pt; font-weight: 900; color: #0c3773; margin: 1.5mm 0 0 0; letter-spacing: 0.05em;">
                                                {{ $penilaian->keterangan_predikat ?? 'Sangat Memuaskan (A)' }}
                                            </p>
                                        </td>
                                    </tr>

                                    {{-- 5. Bagian Tanda Tangan (Sebelah Kanan Bawah Sesuai Desain Resmi) --}}
                                    <tr>
                                        <td style="vertical-align: bottom; height: 54mm; padding-bottom: 1mm;">
                                            <table style="width: 100%; border-collapse: collapse;">
                                                <tr>
                                                    <td style="width: 55%;"></td>
                                                    <td style="width: 45%; text-align: center; color: #0c3773; padding-right: 5mm;">
                                                        <table style="width: 100%; border-collapse: collapse;">
                                                            <tr>
                                                                <td style="text-align: center; color: #0c3773; line-height: 1.35;">
                                                                    <div style="font-size: 11pt; font-weight: 500;">
                                                                        {{ $pengaturan->kota_surat ?? 'Banjarbaru' }}, {{ $tanggalCetak }}
                                                                    </div>
                                                                    <div style="font-size: 11pt; font-weight: bold; font-style: italic; margin-top: 0.8mm;">
                                                                        {{ $penandatanganJabatan }}
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                {{-- Ruang QR Code Pengesahan / TTE --}}
                                                                <td style="height: 18mm; text-align: center; vertical-align: middle; padding: 0.5mm 0;">
                                                                    @if(!empty($qrCodeDataUri))
                                                                        <a href="{{ $verificationUrl ?? '#' }}" target="_blank" title="Pindai atau klik untuk melihat verifikasi pengesahan dokumen">
                                                                            <img src="{{ $qrCodeDataUri }}" style="height: 17mm; width: 17mm; margin: 0 auto; display: inline-block; object-fit: contain;" alt="QR Code Tanda Tangan Sah">
                                                                        </a>
                                                                    @else
                                                                        <div style="display: inline-block; padding: 2px 8px; border: 1.5px dashed #0284c7; border-radius: 6px; background: #f0f9ff; text-align: center;">
                                                                            <div style="font-size: 7.5pt; font-weight: 800; color: #0369a1; letter-spacing: 0.05em;">TTE ELEKTRONIK SAH</div>
                                                                            <div style="font-size: 6.5pt; font-family: monospace; color: #64748b; margin-top: 1px;">{{ $magang->kode_verifikasi ?? 'PERIODE-'.$template->tahun }}</div>
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td style="text-align: center; color: #0c3773; line-height: 1.35;">
                                                                    <div style="font-size: 12pt; font-weight: bold; text-decoration: underline;">
                                                                        {{ $penandatanganNama }}
                                                                    </div>
                                                                    <div style="font-size: 10pt; font-weight: 500; margin-top: 0.8mm;">
                                                                        {{ $penandatanganPangkat }}
                                                                    </div>
                                                                    <div style="font-size: 9pt; font-weight: 500; color: #475569; margin-top: 0.6mm;">
                                                                        NIP. {{ $penandatanganNip }}
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </table>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>

                            </div>
                        </div>
                    </div>

                    @if(!empty($logoUrl))
                        {{-- Logo Sertifikat di Sisi Atas Kiri --}}
                        <div style="position: absolute; top: {{ $cardTopMm + 6 }}mm; left: 25mm; width: 52mm; text-align: left; z-index: 10;">
                            <img src="{{ $logoUrl }}" style="max-height: 18mm; max-width: 52mm; object-fit: contain; display: block;" alt="Logo Sertifikat">
                        </div>
                    @endif

                </div>

            </div>

        </div>

        <!-- Footer Info Canvas -->
        <div class="bg-slate-900 border-t border-slate-800 px-4 py-3 text-xs flex items-center justify-end">
            <a
                href="{{ route('admin.sertifikat.preview', ['sertifikat' => $template, 'format' => 'html']) }}"
                target="_blank"
                class="text-blue-400 hover:text-blue-300 font-bold hover:underline transition"
            >
                Buka Mode Cetak HTML Penuh &rarr;
            </a>
        </div>
    </div>

</div>

<script>
    let currentZoomMode = 'fit';
    let fixedScale = 1.0;

    function getA4PixelDimensions() {
        const dummy = document.createElement('div');
        dummy.style.width = '297mm';
        dummy.style.position = 'absolute';
        dummy.style.visibility = 'hidden';
        document.body.appendChild(dummy);
        const a4WidthPx = dummy.getBoundingClientRect().width || 1122.52;
        document.body.removeChild(dummy);
        return a4WidthPx;
    }

    function applyCertScale() {
        const container = document.getElementById('a4-scale-container');
        const viewport = document.getElementById('viewport-wrapper');
        const indicator = document.getElementById('zoom-indicator-text');
        if (!container || !viewport) return;

        const a4WidthPx = getA4PixelDimensions();
        const a4HeightPx = a4WidthPx * (210 / 297);

        let scale = 1.0;

        if (currentZoomMode === 'fit') {
            const availableWidth = viewport.clientWidth - 48;
            scale = availableWidth / a4WidthPx;
            if (scale > 1.0) scale = 1.0;
            if (scale < 0.25) scale = 0.25;
            if (indicator) indicator.textContent = 'Skala: ' + Math.round(scale * 100) + '% (Fit Layar)';
        } else {
            scale = fixedScale;
            if (indicator) indicator.textContent = 'Skala: ' + Math.round(scale * 100) + '% (Manual)';
        }

        container.style.transform = 'scale(' + scale + ')';
        container.parentElement.style.height = (a4HeightPx * scale + 30) + 'px';
    }

    function setCertZoom(mode) {
        currentZoomMode = mode;
        const btnFit = document.getElementById('btn-zoom-fit');
        const btn70 = document.getElementById('btn-zoom-70');
        const btn100 = document.getElementById('btn-zoom-100');

        [btnFit, btn70, btn100].forEach(btn => {
            if (btn) {
                btn.classList.remove('bg-white', 'text-slate-900', 'shadow-xs');
                btn.classList.add('text-slate-600');
            }
        });

        if (mode === 'fit') {
            if (btnFit) {
                btnFit.classList.add('bg-white', 'text-slate-900', 'shadow-xs');
                btnFit.classList.remove('text-slate-600');
            }
        } else if (mode === 0.7) {
            fixedScale = 0.7;
            if (btn70) {
                btn70.classList.add('bg-white', 'text-slate-900', 'shadow-xs');
                btn70.classList.remove('text-slate-600');
            }
        } else if (mode === 1.0) {
            fixedScale = 1.0;
            if (btn100) {
                btn100.classList.add('bg-white', 'text-slate-900', 'shadow-xs');
                btn100.classList.remove('text-slate-600');
            }
        }

        applyCertScale();
    }

    window.addEventListener('resize', () => {
        if (currentZoomMode === 'fit') {
            applyCertScale();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        applyCertScale();
    });
</script>
@endsection
