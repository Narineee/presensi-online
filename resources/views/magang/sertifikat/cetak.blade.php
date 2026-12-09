<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat Magang - {{ $magang->nama_lengkap ?? 'Peserta' }}</title>
    <style>
        @page {
            margin: 0;
            background-color: #ebf1ff;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, "Nimbus Sans L", sans-serif;
            color: #0c3773;
        }
        .corner-tl {
            position: absolute;
            top: 0mm;
            left: 0mm;
            width: 60mm;
        }
        .corner-br {
            position: absolute;
            top: 138mm;
            left: 212mm;
            width: 85mm;
        }
        .cert-card-abs {
            position: absolute;
            left: 10mm;
            width: 277mm;
            box-sizing: border-box;
            z-index: 5;
        }
        .section-table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>

@php
    $isCustomBg = !empty($customBackgroundBase64);
    $isLayoutPenuh = !empty($template) && $template->tipe_layout === 'penuh' && $isCustomBg;
    $cardTopMm = !empty($template) ? $template->card_top_mm : 22.0;
    $cardHeightMm = 166.0;
    $logoSrc = !empty($customLogoBase64) ? $customLogoBase64 : ($template?->logo_base64 ?? null);
    $penandatanganNama = $magang->penandatangan_nama_sertifikat;
    $penandatanganNip = $magang->penandatangan_nip_sertifikat;
    $penandatanganJabatan = $magang->penandatangan_jabatan_sertifikat;
    $penandatanganPangkat = $magang->penandatangan_pangkat_sertifikat;
    $qrUrl = $verificationUrl ?? ($magang->isSertifikatDisahkan() ? $magang->verification_url : null);
@endphp

@if($isCustomBg)
    {{-- Background Gambar Penuh Per-Periode --}}
    <div style="position: absolute; top: 0; left: 0; width: 297mm; height: 210mm; z-index: 1;">
        <img src="{{ $customBackgroundBase64 }}" style="width: 297mm; height: 210mm;" alt="Background Sertifikat">
    </div>
@else
    {{-- Dekorasi Sudut Kiri Atas (Diletakkan sebelum kartu agar kartu menimpa bagian bawahnya) --}}
    <div class="corner-tl" style="z-index: 2;">
        @if(!empty($bahan1Base64))
            <img src="{{ $bahan1Base64 }}" style="width: 60mm;" alt="Dekorasi Sudut Kiri Atas">
        @else
            <img src="{{ asset('images/sertifikat/bahan-1.png') }}" style="width: 60mm;" alt="Dekorasi Sudut Kiri Atas">
        @endif
    </div>

    {{-- Dekorasi Sudut Kanan Bawah --}}
    <div class="corner-br" style="z-index: 2;">
        @if(!empty($bahan2Base64))
            <img src="{{ $bahan2Base64 }}" style="width: 85mm;" alt="Dekorasi Sudut Kanan Bawah">
        @else
            <img src="{{ asset('images/sertifikat/bahan-2.png') }}" style="width: 85mm;" alt="Dekorasi Sudut Kanan Bawah">
        @endif
    </div>
@endif

{{-- Kartu Sertifikat Utama (Standar Posisi Pas di Tengah Lembar A4) --}}
<div class="cert-card-abs" style="top: {{ $cardTopMm }}mm; height: {{ $cardHeightMm }}mm; {{ $isLayoutPenuh ? 'background: transparent; border: none;' : ($isCustomBg ? 'background: rgba(255, 255, 255, 0.94); border: 3.5px solid #bae6fd;' : 'background: #ffffff; border: 3.5px solid #bae6fd;') }}">
    <div style="padding: 2mm; height: {{ $cardHeightMm - 4 }}mm;">
        <div style="{{ $isLayoutPenuh ? 'border: none;' : 'border: 1.5px solid #e0f2fe;' }} height: {{ $cardHeightMm - 8 }}mm; padding: 4mm 10mm 2mm 10mm; box-sizing: border-box; text-align: center;">

            <table class="section-table" style="height: 100%;">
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

                {{-- 2. Nama Peserta (Font Cursive Emas Digarisbawahi) & Identitas (Nomor Induk, Jurusan, Lembaga Pendidikan) --}}
                <tr>
                    <td style="text-align: center; vertical-align: middle; height: 35mm;">
                        <p style="font-family: greatvibes, 'Great Vibes', 'Brush Script MT', cursive; font-size: 44pt; color: #c48a28; margin: 0; line-height: 1.1;">
                            <span style="text-decoration: underline;"><u>{{ $penilaian->magang->nama_lengkap ?? ($magang->nama_lengkap ?? 'Peserta') }}</u></span>
                        </p>
                        <p style="font-size: 9.5pt; font-weight: 500; color: #475569; margin: 0.8mm 0 0 0; letter-spacing: 0.05em;">
                            Nomor Induk {{ !empty($penilaian->magang->no_induk ?? $magang->no_induk) ? ($penilaian->magang->no_induk ?? $magang->no_induk) : '-' }}
                        </p>
                        <p style="font-size: 10.5pt; font-weight: 700; color: #0c3773; margin: 1.8mm 0 0 0; letter-spacing: 0.03em;">
                            Jurusan: {{ !empty($penilaian->magang->jurusan ?? $magang->jurusan) ? ($penilaian->magang->jurusan ?? $magang->jurusan) : '-' }}
                        </p>
                        <p style="font-size: 10.5pt; font-weight: 700; color: #0c3773; margin: 1mm 0 0 0; letter-spacing: 0.03em;">
                            Lembaga Pendidikan: {{ !empty($penilaian->magang->instansi_pendidikan ?? $magang->instansi_pendidikan) ? ($penilaian->magang->instansi_pendidikan ?? $magang->instansi_pendidikan) : '-' }}
                        </p>
                    </td>
                </tr>

                {{-- 3. Paragraf Kegiatan PKL / Magang --}}
                <tr>
                    <td style="text-align: center; vertical-align: middle; height: 23mm;">
                        <div style="font-size: 13pt; font-weight: 600; color: #0c3773; line-height: 1.55; width: 90%; margin: 0 auto;">
                            Telah melaksanakan Kegiatan Praktik Kerja Lapangan (PKL)<br> di {{ $pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika' }} Provinsi Kalimantan Selatan<br>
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
                            {{ $penilaian->keterangan_predikat }}
                        </p>
                    </td>
                </tr>

                {{-- 5. Bagian Tanda Tangan (Sebelah Kanan Bawah Sesuai Desain) --}}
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
                                            {{-- Ruang Tanda Tangan Berbentuk QR Code Pengesahan Resmi (18mm) --}}
                                            <td style="height: 18mm; text-align: center; vertical-align: middle; padding: 0.5mm 0;">
                                                @if(!empty($qrUrl))
                                                    @if(!empty($isPdf) && class_exists(\Mpdf\QrCode\QrCode::class))
                                                        <barcode code="{{ $qrUrl }}" type="QR" class="barcode" size="0.65" error="M" disableborder="1" />
                                                    @elseif(!empty($qrCodeDataUri))
                                                        <img src="{{ $qrCodeDataUri }}" style="height: 16.5mm; width: 16.5mm; object-fit: contain;" alt="QR Code Tanda Tangan Sah">
                                                    @else
                                                        <barcode code="{{ $qrUrl }}" type="QR" class="barcode" size="0.65" error="M" disableborder="1" />
                                                    @endif
                                                @else
                                                    &nbsp;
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

@if(!empty($logoSrc))
    {{-- Logo Sertifikat di Sisi Atas Kiri --}}
    <div style="position: absolute; top: {{ $cardTopMm + 6 }}mm; left: 25mm; width: 52mm; text-align: left; z-index: 10;">
        <img src="{{ $logoSrc }}" style="max-height: 18mm; max-width: 52mm;" alt="Logo Sertifikat">
    </div>
@endif

</body>
</html>
