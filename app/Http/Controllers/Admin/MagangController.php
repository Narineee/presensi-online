<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitas;
use App\Models\Divisi;
use App\Models\Magang;
use App\Models\Pembimbing;
use App\Models\PenempatanMagang;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Presensi;
use App\Models\RiwayatKepalaDinas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MagangController extends Controller
{
    // Menampilkan daftar semua anak magang & ringkasan plotting unit kerja
    public function index(Request $request)
    {
        $query = Magang::with([
            'pengguna',
            'pembimbing.divisi',
            'divisi.parent',
            'divisi.magang' => fn ($q) => $q->where('status', 'aktif'),
            'penempatanMagang.divisi.parent',
        ]);

        if ($request->filled('divisi_id')) {
            $divisiId = $request->divisi_id;
            $filterDivisi = Divisi::find($divisiId);
            if ($filterDivisi && $filterDivisi->is_bidang) {
                $childIds = $filterDivisi->children()->pluck('id')->push($filterDivisi->id);
                $query->whereIn('divisi_id', $childIds);
            } else {
                $query->where('divisi_id', $divisiId);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('nama_lengkap', 'like', "%{$term}%")
                    ->orWhere('no_induk', 'like', "%{$term}%")
                    ->orWhere('instansi_pendidikan', 'like', "%{$term}%")
                    ->orWhere('jurusan', 'like', "%{$term}%");
            });
        }

        $magang = $query->latest()->paginate(10)->withQueryString();

        // Data plotting lengkap seluruh bidang & seksi beserta jumlah pesertanya
        $bidangPlotting = Divisi::whereNull('parent_id')
            ->with([
                'children' => fn ($q) => $q->withCount([
                    'magang as magang_aktif_count' => fn ($sq) => $sq->where('status', 'aktif'),
                    'magang as magang_total_count',
                ])->with(['magang' => fn ($sq) => $sq->where('status', 'aktif')]),
                'magang' => fn ($q) => $q->where('status', 'aktif'),
            ])
            ->withCount([
                'magang as magang_aktif_count' => fn ($q) => $q->where('status', 'aktif'),
                'magang as magang_total_count',
            ])
            ->orderBy('nama_divisi')
            ->get();

        $selectedDivisi = $request->filled('divisi_id') ? Divisi::with('parent')->find($request->divisi_id) : null;

        return view('admin.magang.index', compact('magang', 'bidangPlotting', 'selectedDivisi'));
    }

    // Menampilkan form tambah anak magang
    public function create()
    {
        // Ambil data pembimbing beserta divisi dan jumlah peserta aktif di divisi tersebut
        $pembimbing = Pembimbing::with([
            'divisi.parent',
            'divisi.magang' => fn ($q) => $q->where('status', 'aktif'),
        ])->orderBy('nama_lengkap')->get();

        $divisi = Divisi::with([
            'parent',
            'magang' => fn ($q) => $q->where('status', 'aktif'),
        ])->orderBy('nama_divisi')->get();

        return view('admin.magang.create', compact('pembimbing', 'divisi'));
    }

    // Menyimpan data anak magang baru beserta akun loginnya
    public function store(Request $request)
    {
        // Validasi input pokok magang dan akun login (biodata lanjutan dilengkapi mandiri oleh peserta)
        $request->validate([
            // Profil Pokok Magang
            'nama_lengkap' => 'required|string|max:100',
            'no_induk' => 'nullable|string|max:30',
            'jenis_kelamin' => 'nullable|in:L,P',
            'jurusan' => 'nullable|string|max:100',
            'instansi_pendidikan' => 'nullable|string|max:150',
            'no_hp' => 'nullable|string|max:20',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',

            // Pembimbing & Penempatan Divisi
            'pembimbing_id' => 'required|exists:pembimbing,id',
            'divisi_id' => 'nullable|exists:divisi,id',

            // Periode Magang & Status
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:aktif,selesai,cuti',

            // Akun Login Pengguna
            'username' => 'required|string|max:50|unique:pengguna,username',
            'password' => 'required|string|min:6',
        ], [
            'nama_lengkap.required' => 'Nama lengkap magang wajib diisi.',
            'pembimbing_id.required' => 'Pilih pembimbing untuk anak magang.',
            'pembimbing_id.exists' => 'Pembimbing yang dipilih tidak ditemukan.',
            'tanggal_mulai.required' => 'Tanggal mulai magang wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai magang wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'username.required' => 'Username akun login wajib diisi.',
            'username.unique' => 'Username ini sudah digunakan, silakan pilih username lain.',
            'password.required' => 'Password akun login wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        // Simpan foto jika ada yang diunggah
        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('foto-magang', 'public');
        }

        // Tentukan divisi penempatan otomatis dari pembimbing
        $pembimbing = Pembimbing::findOrFail($request->pembimbing_id);
        $divisiId = $pembimbing->divisi_id ?? $request->divisi_id;

        // 1. Buat akun login di tabel pengguna
        $pengguna = Pengguna::create([
            'username' => $request->username,
            'password' => $request->password, // Otomatis di-hash oleh model Pengguna
            'role' => 'magang',
            'is_active' => $request->has('is_active') ? true : false,
        ]);

        // 2. Buat profil magang di tabel magang
        $magang = Magang::create([
            'pengguna_id' => $pengguna->id,
            'pembimbing_id' => $pembimbing->id,
            'divisi_id' => $divisiId,
            'no_induk' => $request->no_induk,
            'nama_lengkap' => $request->nama_lengkap,
            'jenis_kelamin' => $request->jenis_kelamin,
            'jurusan' => $request->jurusan,
            'instansi_pendidikan' => $request->instansi_pendidikan,
            'no_hp' => $request->no_hp,
            'foto' => $fotoPath,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'status' => $request->status ?? 'aktif',
        ]);

        // 3. Jika unit/divisi tersedia, catat otomatis sebagai riwayat penempatan awal
        if ($divisiId) {
            PenempatanMagang::create([
                'magang_id' => $magang->id,
                'divisi_id' => $divisiId,
                'pembimbing_id' => $pembimbing->id,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
            ]);
        }

        return redirect()->route('admin.magang.index')->with('success', 'Data magang dan akun login berhasil ditambahkan! Biodata lanjutan dapat dilengkapi mandiri oleh peserta melalui profil.');
    }

    // Menampilkan detail peserta magang beserta tab riwayat penempatan, presensi, aktivitas, dll.
    public function show($id)
    {
        $magang = Magang::with([
            'pengguna',
            'pembimbing.divisi.parent',
            'divisi.parent',
            'divisi.magang' => fn ($q) => $q->where('status', 'aktif'),
            'penempatanMagang.divisi.parent',
            'penempatanMagang.divisi.magang' => fn ($q) => $q->where('status', 'aktif'),
            'penempatanMagang.pembimbing.divisi',
            'penilaians.pembimbing',
            'penilaians.penempatanMagang.divisi',
            'penilaians.detail.kriteria',
        ])->findOrFail($id);

        $divisiList = Divisi::with([
            'parent',
            'magang' => fn ($q) => $q->where('status', 'aktif'),
        ])->orderBy('nama_divisi')->get();

        $pembimbingList = Pembimbing::with([
            'divisi.parent',
            'divisi.magang' => fn ($q) => $q->where('status', 'aktif'),
        ])->orderBy('nama_lengkap')->get();

        $penilaianAkumulasi = $magang->getPenilaianAkumulasi();

        // Data presensi peserta
        $presensiQuery = Presensi::where('pengguna_id', $magang->pengguna_id);
        $presensiStats = [
            'total' => (clone $presensiQuery)->count(),
            'hadir' => (clone $presensiQuery)->where('status', 'hadir')->count(),
            'terlambat' => (clone $presensiQuery)->where('status', 'terlambat')->count(),
            'izin' => (clone $presensiQuery)->where('status', 'izin')->count(),
        ];
        $presensiList = (clone $presensiQuery)->orderBy('tanggal', 'desc')->take(10)->get();

        // Data aktivitas peserta
        $aktivitasQuery = Aktivitas::where('pengguna_id', $magang->pengguna_id)->with(['pekerjaan', 'details']);
        $aktivitasStats = [
            'total' => (clone $aktivitasQuery)->count(),
            'approve' => (clone $aktivitasQuery)->where('status', 'approve')->count(),
            'pending' => (clone $aktivitasQuery)->where('status', 'pending')->count(),
            'revisi' => (clone $aktivitasQuery)->where('status', 'revisi')->count(),
        ];
        $aktivitasList = (clone $aktivitasQuery)->orderBy('tanggal', 'desc')->take(10)->get();

        $activeTab = request('tab', 'penempatan');

        RiwayatKepalaDinas::ensureSynced(Pengaturan::getPengaturan());
        $riwayatPimpinan = RiwayatKepalaDinas::orderByDesc('is_aktif')->orderByDesc('id')->get();

        return view('admin.magang.show', compact(
            'magang',
            'divisiList',
            'pembimbingList',
            'penilaianAkumulasi',
            'activeTab',
            'presensiStats',
            'presensiList',
            'aktivitasStats',
            'aktivitasList',
            'riwayatPimpinan'
        ));
    }

    // Menampilkan form edit anak magang
    public function edit($id)
    {
        $magang = Magang::with(['pengguna', 'divisi.parent'])->findOrFail($id);
        $pembimbing = Pembimbing::with([
            'divisi.parent',
            'divisi.magang' => fn ($q) => $q->where('status', 'aktif'),
        ])->orderBy('nama_lengkap')->get();

        $divisi = Divisi::with([
            'parent',
            'magang' => fn ($q) => $q->where('status', 'aktif'),
        ])->orderBy('nama_divisi')->get();

        return view('admin.magang.edit', compact('magang', 'pembimbing', 'divisi'));
    }

    // Memperbarui data anak magang dan akun loginnya
    public function update(Request $request, $id)
    {
        $magang = Magang::with('pengguna')->findOrFail($id);

        // Validasi input
        $request->validate([
            // Profil Magang
            'nama_lengkap' => 'required|string|max:100',
            'jenis_kelamin' => 'nullable|in:L,P',
            'no_induk' => 'nullable|string|max:30',
            'jurusan' => 'nullable|string|max:100',
            'instansi_pendidikan' => 'nullable|string|max:150',
            'no_hp' => 'nullable|string|max:20',
            'pembimbing_id' => 'required|exists:pembimbing,id',
            'divisi_id' => 'nullable|exists:divisi,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:aktif,selesai,cuti',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',

            // Akun Login
            'username' => 'required|string|max:50|unique:pengguna,username,'.$magang->pengguna_id,
            'password' => 'nullable|string|min:6', // Opsional saat edit
        ], [
            'nama_lengkap.required' => 'Nama lengkap magang wajib diisi.',
            'jenis_kelamin.in' => 'Pilihan jenis kelamin harus Laki-laki (L) atau Perempuan (P).',
            'pembimbing_id.required' => 'Pilih pembimbing untuk anak magang.',
            'pembimbing_id.exists' => 'Pembimbing yang dipilih tidak ditemukan.',
            'tanggal_mulai.required' => 'Tanggal mulai magang wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai magang wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'username.required' => 'Username login wajib diisi.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        // Cek jika ada unggahan foto baru
        $fotoPath = $magang->foto;
        if ($request->hasFile('foto')) {
            // Hapus file foto lama jika ada
            if ($magang->foto && Storage::disk('public')->exists($magang->foto)) {
                Storage::disk('public')->delete($magang->foto);
            }
            $fotoPath = $request->file('foto')->store('foto-magang', 'public');
        }

        $pembimbing = Pembimbing::findOrFail($request->pembimbing_id);
        $divisiId = $pembimbing->divisi_id ?? $request->divisi_id ?? $magang->divisi_id;
        $isActive = $request->has('is_active');
        $oldPembimbingId = $magang->pembimbing_id;

        // 1. Update data profil magang
        $magangData = [
            'pembimbing_id' => $pembimbing->id,
            'divisi_id' => $divisiId,
            'no_induk' => $request->no_induk,
            'nama_lengkap' => $request->nama_lengkap,
            'jenis_kelamin' => $request->jenis_kelamin,
            'jurusan' => $request->jurusan,
            'instansi_pendidikan' => $request->instansi_pendidikan,
            'no_hp' => $request->no_hp,
            'foto' => $fotoPath,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'status' => $request->status,
        ];

        $magang->update($magangData);

        // Jika pembimbing berganti, sinkronkan penempatan agar riwayat pembimbing lama terisolasi rapi
        if ((int) $oldPembimbingId !== (int) $pembimbing->id) {
            $penempatanAktif = $magang->penempatanAktif;
            $today = Carbon::today()->toDateString();
            if ($penempatanAktif) {
                if ($penempatanAktif->tanggal_mulai->toDateString() === $today) {
                    $penempatanAktif->update([
                        'pembimbing_id' => $pembimbing->id,
                        'divisi_id' => $divisiId,
                    ]);
                } else {
                    $kemarin = Carbon::yesterday()->toDateString();
                    $selesaiLama = $penempatanAktif->tanggal_selesai ? $penempatanAktif->tanggal_selesai->toDateString() : $today;
                    $penempatanAktif->update(['tanggal_selesai' => $kemarin]);

                    PenempatanMagang::create([
                        'magang_id' => $magang->id,
                        'divisi_id' => $divisiId,
                        'pembimbing_id' => $pembimbing->id,
                        'tanggal_mulai' => $today,
                        'tanggal_selesai' => $selesaiLama >= $today ? $selesaiLama : $today,
                    ]);
                }
            } else {
                PenempatanMagang::create([
                    'magang_id' => $magang->id,
                    'divisi_id' => $divisiId,
                    'pembimbing_id' => $pembimbing->id,
                    'tanggal_mulai' => $today,
                    'tanggal_selesai' => $magang->tanggal_selesai ? $magang->tanggal_selesai->toDateString() : $today,
                ]);
            }
        }

        // 2. Update akun login di tabel pengguna
        $userData = [
            'username' => $request->username,
            'is_active' => $isActive,
        ];

        if ($request->filled('password')) {
            $userData['password'] = $request->password;
        }

        $magang->pengguna->update($userData);

        return redirect()->route('admin.magang.index')->with('success', 'Data magang dan akun login berhasil diperbarui!');
    }

    /**
     * Mengubah status aktif/non-aktif akun magang secara cepat oleh Admin.
     */
    public function toggleStatus($id)
    {
        $magang = Magang::with('pengguna')->findOrFail($id);
        $pengguna = $magang->pengguna;

        if (! $pengguna) {
            return back()->with('error', 'Akun login untuk peserta magang ini tidak ditemukan.');
        }

        if ($pengguna->is_active) {
            // Nonaktifkan
            $pengguna->update(['is_active' => false]);

            return back()->with('success', "Akun login {$magang->nama_lengkap} berhasil dinonaktifkan.");
        }

        // Aktifkan kembali
        $pengguna->update(['is_active' => true]);

        return back()->with('success', "Akun login {$magang->nama_lengkap} berhasil diaktifkan kembali.");
    }

    // Menonaktifkan akun login magang (konsep soft delete, riwayat magang tetap aman tersimpan)
    public function destroy($id)
    {
        $magang = Magang::with('pengguna')->findOrFail($id);
        $pengguna = $magang->pengguna;

        if (! $pengguna) {
            return back()->with('error', 'Akun login untuk peserta magang ini tidak ditemukan.');
        }

        $pengguna->update(['is_active' => false]);

        return redirect()->route('admin.magang.index')->with('success', "Akun login {$magang->nama_lengkap} berhasil dinonaktifkan.");
    }

    // Menampilkan foto wajah terdaftar (privat, hanya lewat route admin)
    public function fotoWajah($id)
    {
        $magang = Magang::findOrFail($id);

        abort_unless($magang->face_foto && Storage::disk('local')->exists($magang->face_foto), 404);

        return Storage::disk('local')->response($magang->face_foto);
    }

    // Menghapus data wajah agar peserta merekam ulang
    public function resetWajah($id)
    {
        $magang = Magang::findOrFail($id);

        if ($magang->face_foto) {
            Storage::disk('local')->delete($magang->face_foto);
        }

        $magang->update([
            'face_descriptors' => null,
            'face_foto' => null,
            'face_registered_at' => null,
        ]);

        return back()->with('success', "Data wajah {$magang->nama_lengkap} telah direset. Peserta akan diminta mendaftarkan wajah lagi.");
    }
}
