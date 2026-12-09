<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JamPresensiController extends Controller
{
    /**
     * Menampilkan halaman pengaturan ketentuan jam presensi dan jam kerja instansi.
     */
    public function index(): View
    {
        $pengaturan = Pengaturan::getPengaturan();

        return view('admin.jam-presensi.index', compact('pengaturan'));
    }

    /**
     * Memperbarui ketentuan jam presensi dan jam kerja instansi.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jam_masuk_mulai' => 'required|date_format:H:i',
            'jam_masuk_selesai' => 'required|date_format:H:i|after:jam_masuk_mulai',
            'jam_pulang_mulai' => 'required|date_format:H:i|after:jam_masuk_selesai',
            'jam_pulang_selesai' => 'required|date_format:H:i|after:jam_pulang_mulai',
        ], [
            'jam_masuk_mulai.required' => 'Jam buka presensi masuk wajib diisi.',
            'jam_masuk_mulai.date_format' => 'Format jam buka presensi masuk tidak valid (HH:mm).',
            'jam_masuk_selesai.required' => 'Batas jam masuk tepat waktu wajib diisi.',
            'jam_masuk_selesai.date_format' => 'Format batas jam masuk tepat waktu tidak valid (HH:mm).',
            'jam_masuk_selesai.after' => 'Batas jam masuk tepat waktu harus setelah jam buka presensi masuk.',
            'jam_pulang_mulai.required' => 'Jam buka presensi pulang normal wajib diisi.',
            'jam_pulang_mulai.date_format' => 'Format jam buka presensi pulang normal tidak valid (HH:mm).',
            'jam_pulang_mulai.after' => 'Jam buka presensi pulang normal harus setelah batas jam masuk tepat waktu.',
            'jam_pulang_selesai.required' => 'Jam tutup presensi pulang wajib diisi.',
            'jam_pulang_selesai.date_format' => 'Format jam tutup presensi pulang tidak valid (HH:mm).',
            'jam_pulang_selesai.after' => 'Jam tutup presensi pulang harus setelah jam buka presensi pulang normal.',
        ]);

        $formatToSeconds = static function (string $timeStr): string {
            $trimmed = trim($timeStr);

            return strlen($trimmed) === 5 ? $trimmed.':00' : $trimmed;
        };

        $pengaturan = Pengaturan::getPengaturan();
        $pengaturan->update([
            'jam_masuk_mulai' => $formatToSeconds($validated['jam_masuk_mulai']),
            'jam_masuk_selesai' => $formatToSeconds($validated['jam_masuk_selesai']),
            'jam_pulang_mulai' => $formatToSeconds($validated['jam_pulang_mulai']),
            'jam_pulang_selesai' => $formatToSeconds($validated['jam_pulang_selesai']),
        ]);

        return redirect()->route('admin.jam-presensi.index')
            ->with('success', 'Ketentuan jam presensi dan jam kerja berhasil disimpan!');
    }
}
