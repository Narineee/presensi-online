<?php

namespace App\Http\Controllers;

use App\Models\Magang;
use App\Models\Pengaturan;
use Carbon\Carbon;
use Illuminate\Http\Response;

class PublicVerifikasiController extends Controller
{
    /**
     * Menampilkan halaman verifikasi keabsahan dokumen publik yang dipindai dari QR Code.
     */
    public function show(string $kode): Response
    {
        $magang = Magang::with([
            'divisi',
            'pembimbing',
            'penilaians.pembimbing',
            'penilaians.detail.kriteria',
        ])
            ->where('kode_verifikasi', $kode)
            ->first();

        $pengaturan = Pengaturan::getPengaturan();

        if (! $magang || ! $magang->isSertifikatDisahkan()) {
            return response()->view('public.verifikasi', [
                'isValid' => false,
                'kode' => $kode,
                'pengaturan' => $pengaturan,
                'magang' => null,
                'penilaian' => null,
            ], 404);
        }

        $penilaian = $magang->getPenilaianAkumulasi();

        $tanggalMulai = $magang->tanggal_mulai
            ? Carbon::parse($magang->tanggal_mulai)->locale('id')->isoFormat('D MMMM Y')
            : '-';
        $tanggalSelesai = $magang->tanggal_selesai
            ? Carbon::parse($magang->tanggal_selesai)->locale('id')->isoFormat('D MMMM Y')
            : '-';
        $tanggalDisahkan = $magang->disahkan_at
            ? Carbon::parse($magang->disahkan_at)->locale('id')->isoFormat('D MMMM Y [Pukul] HH:mm [WITA]')
            : ($magang->tanggal_selesai ? Carbon::parse($magang->tanggal_selesai)->locale('id')->isoFormat('D MMMM Y') : '-');

        $template = $magang->getSertifikatTemplate();

        return response()->view('public.verifikasi', [
            'isValid' => true,
            'kode' => $kode,
            'pengaturan' => $pengaturan,
            'magang' => $magang,
            'penilaian' => $penilaian,
            'template' => $template,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'tanggalDisahkan' => $tanggalDisahkan,
        ]);
    }
}
