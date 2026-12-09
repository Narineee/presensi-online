<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keabsahan Dokumen — {{ $pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-900 text-slate-800 antialiased min-h-screen py-8 px-4 flex flex-col justify-center items-center font-['Plus_Jakarta_Sans',sans-serif]">

    <div class="w-full max-w-xl bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200">

        <!-- Header Kop Instansi -->
        <div class="bg-slate-50 border-b border-slate-200/80 p-5 sm:p-6 text-center space-y-2">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 mb-1 shadow-xs border border-blue-100">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                </svg>
            </div>
            <h1 class="text-sm font-extrabold uppercase tracking-wider text-slate-800">
                {{ $pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika' }}
            </h1>
            <p class="text-[11px] text-slate-500 font-medium">
                Sistem Informasi Monitoring &amp; Presensi Magang (SEIRAMA) &bull; Portal Verifikasi Dokumen Publik
            </p>
        </div>

        @if($isValid && $magang)
            <!-- Status Badge: DOKUMEN VALID -->
            <div class="bg-emerald-50 border-b border-emerald-200/80 p-5 text-center space-y-1.5">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-black shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>DOKUMEN ASLI &amp; TERVERIFIKASI RESMI</span>
                </div>
                <p class="text-xs text-emerald-800 font-medium leading-relaxed">
                    Dokumen sertifikat ini sah dan terdaftar resmi di basis data instansi pemerintah.
                </p>
            </div>

            <div class="p-5 sm:p-7 space-y-6">

                <!-- Informasi Dokumen -->
                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 pb-1.5">
                        Informasi Dokumen
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-slate-400 block text-[11px]">Nomor Sertifikat:</span>
                            <span class="font-bold text-slate-900 font-mono text-xs">{{ $magang->nomor_sertifikat ?? '-' }}</span>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-slate-400 block text-[11px]">Kode Verifikasi Sistem:</span>
                            <span class="font-bold text-blue-700 font-mono text-xs">{{ $magang->kode_verifikasi }}</span>
                        </div>
                    </div>
                </div>

                <!-- Identitas Peserta -->
                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 pb-1.5">
                        Identitas Penerima Sertifikat
                    </h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between py-1 border-b border-slate-50 gap-1">
                            <span class="text-slate-500">Nama Lengkap Peserta:</span>
                            <strong class="text-slate-900 font-bold text-sm">{{ $magang->nama_lengkap }}</strong>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between py-1 border-b border-slate-50 gap-1">
                            <span class="text-slate-500">Nomor Induk / NIM:</span>
                            <span class="font-bold text-slate-800 font-mono">{{ $magang->no_induk ?? '-' }}</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between py-1 border-b border-slate-50 gap-1">
                            <span class="text-slate-500">Lembaga Pendidikan:</span>
                            <span class="font-bold text-slate-800">{{ $magang->instansi_pendidikan ?? '-' }}</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between py-1 border-b border-slate-50 gap-1">
                            <span class="text-slate-500">Jurusan / Program Studi:</span>
                            <span class="font-bold text-slate-800">{{ $magang->jurusan ?? '-' }}</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between py-1 border-b border-slate-50 gap-1">
                            <span class="text-slate-500">Periode Magang:</span>
                            <span class="font-semibold text-slate-800">{{ $tanggalMulai }} s.d. {{ $tanggalSelesai }}</span>
                        </div>
                        @if($penilaian)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between py-1 border-b border-slate-50 gap-1 bg-amber-50/60 p-2.5 rounded-xl border border-amber-100">
                                <span class="text-amber-900 font-semibold">Nilai Akhir &amp; Predikat:</span>
                                <strong class="text-amber-950 font-extrabold text-sm">
                                    {{ $penilaian->total_nilai ?? '-' }}/100 &bull; {{ $penilaian->keterangan_predikat }}
                                </strong>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Pengesahan Pimpinan -->
                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 pb-1.5">
                        Tanda Tangan Pengesahan Elektronik
                    </h2>
                    <div class="p-4 rounded-2xl bg-blue-50/50 border border-blue-100 space-y-2 text-xs">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-2xs font-bold">
                                🖋️
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] text-blue-700 font-bold block">{{ $magang->penandatangan_jabatan_sertifikat }}</span>
                                <strong class="text-slate-900 font-black text-sm block mt-0.5">{{ $magang->penandatangan_nama_sertifikat }}</strong>
                                <span class="text-slate-500 text-[11px] block mt-0.5">
                                    NIP. {{ $magang->penandatangan_nip_sertifikat }} &bull; {{ $magang->penandatangan_pangkat_sertifikat }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-blue-100/80 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Waktu Pengesahan:</span>
                            <span class="font-medium text-slate-700">{{ $tanggalDisahkan }}</span>
                        </div>
                    </div>
                </div>

            </div>

        @else
            <!-- Status Badge: DOKUMEN TIDAK VALID -->
            <div class="bg-rose-50 border-b border-rose-200/80 p-6 text-center space-y-2">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-600 text-white text-xs font-black shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>DOKUMEN TIDAK VALID / TIDAK TERDAFTAR</span>
                </div>
                <p class="text-xs text-rose-800 font-medium leading-relaxed max-w-sm mx-auto">
                    Kode verifikasi <code class="font-mono font-bold bg-white px-2 py-0.5 rounded border border-rose-200">{{ $kode }}</code> tidak ditemukan pada sistem data resmi instansi kami.
                </p>
            </div>
            <div class="p-6 text-center space-y-3">
                <p class="text-xs text-slate-500 leading-relaxed">
                    Pastikan barcode yang dipindai berasal dari dokumen sertifikat resmi yang dikeluarkan oleh {{ $pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika' }}.
                </p>
            </div>
        @endif

        <!-- Footer -->
        <div class="bg-slate-100 p-4 text-center text-[11px] text-slate-400 border-t border-slate-200">
            &copy; {{ date('Y') }} {{ $pengaturan->nama_instansi ?? 'Dinas Komunikasi dan Informatika' }} &bull; Sistem SEIRAMA
        </div>

    </div>

</body>
</html>
