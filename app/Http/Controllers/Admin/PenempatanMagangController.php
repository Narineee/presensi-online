<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Magang;
use App\Models\Pembimbing;
use App\Models\PenempatanMagang;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenempatanMagangController extends Controller
{
    /**
     * Menyimpan data riwayat penempatan divisi baru atau melakukan rotasi penempatan peserta magang.
     */
    public function store(Request $request, int|string $magangId): RedirectResponse
    {
        $magang = Magang::findOrFail($magangId);

        $request->validate([
            'pembimbing_id' => 'nullable|exists:pembimbing,id',
            'divisi_id' => 'nullable|exists:divisi,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'otomatis_rotasi' => 'nullable|boolean',
        ], [
            'pembimbing_id.exists' => 'Pembimbing yang dipilih tidak valid.',
            'divisi_id.exists' => 'Divisi yang dipilih tidak ditemukan dalam sistem.',
            'tanggal_mulai.required' => 'Tanggal mulai penempatan wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai penempatan wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $this->validateBatasPeriodeMagang($request, $magang);

        $otomatisRotasi = $request->boolean('otomatis_rotasi');
        if (! $otomatisRotasi) {
            $this->validateNoOverlap($request, $magang);
        }

        // Ambil pembimbing terpilih atau default dari peserta
        $pembimbingId = $request->pembimbing_id ?: $magang->pembimbing_id;
        $pembimbing = $pembimbingId ? Pembimbing::find($pembimbingId) : null;

        // Divisi otomatis mengikuti divisi pembimbing, atau fallback ke request / data magang
        $divisiId = $pembimbing?->divisi_id ?? $request->divisi_id ?? $magang->divisi_id;

        if (! $divisiId) {
            throw ValidationException::withMessages([
                'pembimbing_id' => 'Pilih pembimbing yang memiliki unit/divisi penempatan.',
            ]);
        }

        $mulaiDate = Carbon::parse($request->tanggal_mulai)->toDateString();
        $selesaiDate = Carbon::parse($request->tanggal_selesai)->toDateString();

        $rotatedCount = DB::transaction(function () use ($magang, $divisiId, $pembimbingId, $mulaiDate, $selesaiDate, $otomatisRotasi): int {
            $adjusted = 0;

            if ($otomatisRotasi) {
                $adjusted = $this->adjustOverlappingPlacementsForRotation($magang, $mulaiDate, $selesaiDate);
            }

            PenempatanMagang::create([
                'magang_id' => $magang->id,
                'divisi_id' => $divisiId,
                'pembimbing_id' => $pembimbingId,
                'tanggal_mulai' => $mulaiDate,
                'tanggal_selesai' => $selesaiDate,
            ]);

            // Sinkronkan divisi_id & pembimbing_id default magang sesuai penempatan aktif hari ini
            $today = Carbon::today()->toDateString();
            if ($mulaiDate <= $today && $selesaiDate >= $today) {
                $magang->update([
                    'divisi_id' => $divisiId,
                    'pembimbing_id' => $pembimbingId,
                ]);
            }

            return $adjusted;
        });

        $message = $rotatedCount > 0
            ? 'Rotasi penempatan berhasil disimpan. Penempatan sebelumnya otomatis dihentikan sebelum tanggal mulai penempatan baru.'
            : 'Penempatan divisi berhasil ditambahkan.';

        return redirect()->route('admin.magang.show', ['magang' => $magang->id, 'tab' => 'penempatan'])
            ->with('success', $message);
    }

    /**
     * Memperbarui data riwayat penempatan divisi peserta magang.
     */
    public function update(Request $request, int|string $magangId, int|string $id): RedirectResponse
    {
        $magang = Magang::findOrFail($magangId);
        $penempatan = PenempatanMagang::where('magang_id', $magang->id)->findOrFail($id);

        $request->validate([
            'pembimbing_id' => 'nullable|exists:pembimbing,id',
            'divisi_id' => 'nullable|exists:divisi,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
        ], [
            'pembimbing_id.exists' => 'Pembimbing yang dipilih tidak valid.',
            'divisi_id.exists' => 'Divisi yang dipilih tidak ditemukan dalam sistem.',
            'tanggal_mulai.required' => 'Tanggal mulai penempatan wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai penempatan wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $this->validateBatasPeriodeMagang($request, $magang);
        $this->validateNoOverlap($request, $magang, $penempatan->id);

        $pembimbingId = $request->pembimbing_id ?: ($penempatan->pembimbing_id ?: $magang->pembimbing_id);
        $pembimbing = $pembimbingId ? Pembimbing::find($pembimbingId) : null;
        $divisiId = $pembimbing?->divisi_id ?? $request->divisi_id ?? $penempatan->divisi_id ?? $magang->divisi_id;

        if (! $divisiId) {
            throw ValidationException::withMessages([
                'pembimbing_id' => 'Pilih pembimbing yang memiliki unit/divisi penempatan.',
            ]);
        }

        $mulaiDate = Carbon::parse($request->tanggal_mulai)->toDateString();
        $selesaiDate = Carbon::parse($request->tanggal_selesai)->toDateString();

        $penempatan->update([
            'divisi_id' => $divisiId,
            'pembimbing_id' => $pembimbingId,
            'tanggal_mulai' => $mulaiDate,
            'tanggal_selesai' => $selesaiDate,
        ]);

        // Sinkronisasi divisi_id dan pembimbing_id default magang jika penempatan ini aktif hari ini
        $today = Carbon::today()->toDateString();
        if ($mulaiDate <= $today && $selesaiDate >= $today) {
            $magang->update([
                'divisi_id' => $divisiId,
                'pembimbing_id' => $pembimbingId,
            ]);
        }

        return redirect()->route('admin.magang.show', ['magang' => $magang->id, 'tab' => 'penempatan'])
            ->with('success', 'Riwayat penempatan divisi berhasil diperbarui.');
    }

    /**
     * Menghapus riwayat penempatan divisi peserta magang.
     */
    public function destroy(int|string $magangId, int|string $id): RedirectResponse
    {
        $magang = Magang::findOrFail($magangId);
        $penempatan = PenempatanMagang::where('magang_id', $magang->id)->findOrFail($id);

        $penempatan->delete();

        // Refresh divisi dan pembimbing default peserta berdasarkan penempatan aktif lainnya jika ada
        $today = Carbon::today()->toDateString();
        $penempatanAktif = $magang->penempatanMagang()
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->first();

        if ($penempatanAktif) {
            $magang->update([
                'divisi_id' => $penempatanAktif->divisi_id,
                'pembimbing_id' => $penempatanAktif->pembimbing_id ?? $magang->pembimbing_id,
            ]);
        }

        return redirect()->route('admin.magang.show', ['magang' => $magang->id, 'tab' => 'penempatan'])
            ->with('success', 'Penempatan divisi berhasil dihapus.');
    }

    /**
     * Validasi agar rentang tanggal penempatan tetap berada di dalam periode magang peserta.
     */
    protected function validateBatasPeriodeMagang(Request $request, Magang $magang): void
    {
        $mulai = Carbon::parse($request->tanggal_mulai)->toDateString();
        $selesai = Carbon::parse($request->tanggal_selesai)->toDateString();

        $magangMulai = $magang->tanggal_mulai ? $magang->tanggal_mulai->toDateString() : null;
        $magangSelesai = $magang->tanggal_selesai ? $magang->tanggal_selesai->toDateString() : null;

        if ($magangMulai && $mulai < $magangMulai) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Tanggal mulai penempatan ('.Carbon::parse($mulai)->format('d/m/Y').') tidak boleh lebih awal dari awal periode magang peserta ('.Carbon::parse($magangMulai)->format('d/m/Y').').',
            ]);
        }

        if ($magangSelesai && $selesai > $magangSelesai) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai penempatan ('.Carbon::parse($selesai)->format('d/m/Y').') tidak boleh melewati batas akhir periode magang peserta ('.Carbon::parse($magangSelesai)->format('d/m/Y').').',
            ]);
        }
    }

    /**
     * Pengecekan tabrakan (overlap) rentang tanggal ketika mode rotasi otomatis tidak diaktifkan.
     */
    protected function validateNoOverlap(Request $request, Magang $magang, ?int $excludeId = null): void
    {
        $mulai = Carbon::parse($request->tanggal_mulai)->toDateString();
        $selesai = Carbon::parse($request->tanggal_selesai)->toDateString();

        $overlap = PenempatanMagang::with('divisi')
            ->where('magang_id', $magang->id)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->where(function ($q) use ($mulai, $selesai) {
                $q->whereDate('tanggal_mulai', '<=', $selesai)
                    ->whereDate('tanggal_selesai', '>=', $mulai);
            })
            ->first();

        if ($overlap) {
            $namaDivisi = $overlap->divisi->nama_divisi ?? 'Divisi Terdaftar';
            $overlapMulai = $overlap->tanggal_mulai->format('d/m/Y');
            $overlapSelesai = $overlap->tanggal_selesai->format('d/m/Y');

            throw ValidationException::withMessages([
                'tanggal_mulai' => "Rentang tanggal bertabrakan dengan riwayat penempatan {$namaDivisi} ({$overlapMulai} s/d {$overlapSelesai}). Silakan pilih rentang tanggal yang berbeda atau aktifkan Rotasi Otomatis.",
            ]);
        }
    }

    /**
     * Menyesuaikan (memotong/menggeser) penempatan lama yang bertabrakan saat rotasi penempatan.
     */
    protected function adjustOverlappingPlacementsForRotation(Magang $magang, string $mulaiDate, string $selesaiDate): int
    {
        $mulai = Carbon::parse($mulaiDate)->startOfDay();
        $selesai = Carbon::parse($selesaiDate)->startOfDay();

        $overlaps = PenempatanMagang::with(['divisi', 'penilaian'])
            ->where('magang_id', $magang->id)
            ->whereDate('tanggal_mulai', '<=', $selesaiDate)
            ->whereDate('tanggal_selesai', '>=', $mulaiDate)
            ->orderBy('tanggal_mulai', 'asc')
            ->get();

        $adjustedCount = 0;

        foreach ($overlaps as $existing) {
            $exMulai = $existing->tanggal_mulai->copy()->startOfDay();
            $exSelesai = $existing->tanggal_selesai->copy()->startOfDay();

            if ($exMulai->lt($mulai)) {
                // Hentikan penempatan lama sehari sebelum penempatan baru dimulai
                $existing->update([
                    'tanggal_selesai' => $mulai->copy()->subDay()->toDateString(),
                ]);
                $adjustedCount++;
            } elseif ($exSelesai->lte($selesai)) {
                // Penempatan lama tercakup penuh oleh penempatan baru: lindungi jika sudah memiliki penilaian
                if ($existing->penilaian !== null) {
                    $namaDivisi = $existing->divisi->nama_divisi ?? 'Divisi Terdaftar';
                    throw ValidationException::withMessages([
                        'tanggal_mulai' => "Penempatan {$namaDivisi} ({$exMulai->format('d/m/Y')} s/d {$exSelesai->format('d/m/Y')}) sudah memiliki data penilaian dan tidak dapat ditimpa seluruhnya. Pilih tanggal mulai setelah penempatan tersebut.",
                    ]);
                }

                $existing->delete();
                $adjustedCount++;
            } else {
                // Penempatan yang berada di bagian belakang digeser agar dimulai setelah penempatan baru selesai
                $existing->update([
                    'tanggal_mulai' => $selesai->copy()->addDay()->toDateString(),
                ]);
                $adjustedCount++;
            }
        }

        return $adjustedCount;
    }
}
