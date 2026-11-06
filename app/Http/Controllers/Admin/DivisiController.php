<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use Illuminate\Http\Request;

class DivisiController extends Controller
{
    // Menampilkan daftar semua divisi beserta informasi jumlah peserta magang
    public function index(Request $request)
    {
        $query = Divisi::with([
            'parent',
            'children' => fn ($q) => $q->withCount([
                'magang as magang_aktif_count' => fn ($sq) => $sq->where('status', 'aktif'),
                'magang as magang_total_count',
            ])->with(['magang' => fn ($sq) => $sq->with('pembimbing')->orderBy('nama_lengkap')]),
            'magang' => fn ($q) => $q->with('pembimbing')->orderBy('nama_lengkap'),
        ])->withCount([
            'magang as magang_aktif_count' => fn ($q) => $q->where('status', 'aktif'),
            'magang as magang_total_count',
        ]);

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('tingkat')) {
            if ($request->tingkat === 'bidang') {
                $query->whereNull('parent_id');
            } elseif ($request->tingkat === 'seksi') {
                $query->whereNotNull('parent_id');
            }
        }

        if ($request->filled('bidang_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('id', $request->bidang_id)
                    ->orWhere('parent_id', $request->bidang_id);
            });
        }

        $divisi = $query->orderByRaw('CASE WHEN parent_id IS NULL THEN id ELSE parent_id END, parent_id IS NOT NULL, id')
            ->paginate(15)
            ->withQueryString();

        // Data struktur lengkap bidang & seksi untuk ringkasan visual distribusi peserta magang
        $semuaBidang = Divisi::whereNull('parent_id')
            ->with([
                'children' => fn ($q) => $q->withCount([
                    'magang as magang_aktif_count' => fn ($sq) => $sq->where('status', 'aktif'),
                    'magang as magang_total_count',
                ])->with(['magang' => fn ($sq) => $sq->with('pembimbing')->orderBy('nama_lengkap')]),
                'magang' => fn ($q) => $q->with('pembimbing')->orderBy('nama_lengkap'),
            ])
            ->withCount([
                'magang as magang_aktif_count' => fn ($q) => $q->where('status', 'aktif'),
                'magang as magang_total_count',
            ])
            ->orderBy('nama_divisi')
            ->get();

        $bidangFilterList = Divisi::whereNull('parent_id')->orderBy('nama_divisi')->get();

        return view('admin.divisi.index', compact('divisi', 'semuaBidang', 'bidangFilterList'));
    }

    // Menampilkan form tambah divisi
    public function create()
    {
        $bidangList = Divisi::whereNull('parent_id')->orderBy('nama_divisi')->get();

        return view('admin.divisi.create', compact('bidangList'));
    }

    // Menyimpan data divisi baru
    public function store(Request $request)
    {
        // Validasi input form langsung di controller
        $request->validate([
            'nama_divisi' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:divisi,id',
            'nama_pimpinan' => 'required|string|max:100',
            'nip_pimpinan' => 'nullable|string|max:30',
            'jabatan_pimpinan' => 'nullable|string|max:100',
        ], [
            'nama_divisi.required' => 'Nama divisi wajib diisi.',
            'parent_id.exists' => 'Bidang induk yang dipilih tidak valid.',
            'nama_pimpinan.required' => 'Nama pimpinan wajib diisi.',
        ]);

        // Simpan ke database
        Divisi::create([
            'nama_divisi' => $request->nama_divisi,
            'parent_id' => $request->parent_id,
            'nama_pimpinan' => $request->nama_pimpinan,
            'nip_pimpinan' => $request->nip_pimpinan,
            'jabatan_pimpinan' => $request->jabatan_pimpinan,
        ]);

        return redirect()->route('admin.divisi.index')->with('success', 'Data divisi berhasil ditambahkan!');
    }

    // Menampilkan detail divisi (dialihkan ke edit)
    public function show($id)
    {
        return redirect()->route('admin.divisi.edit', $id);
    }

    // Menampilkan form edit divisi beserta informasi peserta magang yang ada di dalamnya
    public function edit($id)
    {
        $divisi = Divisi::with([
            'parent',
            'children' => fn ($q) => $q->withCount([
                'magang as magang_aktif_count' => fn ($sq) => $sq->where('status', 'aktif'),
                'magang as magang_total_count',
            ])->with(['magang' => fn ($sq) => $sq->with(['pembimbing', 'pengguna'])->orderBy('nama_lengkap')]),
            'magang' => fn ($q) => $q->with(['pembimbing', 'pengguna'])->orderBy('nama_lengkap'),
        ])->withCount([
            'magang as magang_aktif_count' => fn ($q) => $q->where('status', 'aktif'),
            'magang as magang_total_count',
        ])->findOrFail($id);

        $bidangList = Divisi::whereNull('parent_id')->where('id', '!=', $id)->orderBy('nama_divisi')->get();

        return view('admin.divisi.edit', compact('divisi', 'bidangList'));
    }

    // Memperbarui data divisi
    public function update(Request $request, $id)
    {
        // Validasi input
        $request->validate([
            'nama_divisi' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:divisi,id',
            'nama_pimpinan' => 'required|string|max:100',
            'nip_pimpinan' => 'nullable|string|max:30',
            'jabatan_pimpinan' => 'nullable|string|max:100',
        ], [
            'nama_divisi.required' => 'Nama divisi wajib diisi.',
            'parent_id.exists' => 'Bidang induk yang dipilih tidak valid.',
            'nama_pimpinan.required' => 'Nama pimpinan wajib diisi.',
        ]);

        // Cari data dan update
        $divisi = Divisi::findOrFail($id);
        $divisi->update([
            'nama_divisi' => $request->nama_divisi,
            'parent_id' => $request->parent_id,
            'nama_pimpinan' => $request->nama_pimpinan,
            'nip_pimpinan' => $request->nip_pimpinan,
            'jabatan_pimpinan' => $request->jabatan_pimpinan,
        ]);

        return redirect()->route('admin.divisi.index')->with('success', 'Data divisi berhasil diperbarui!');
    }

    // Menghapus data divisi
    public function destroy($id)
    {
        $divisi = Divisi::findOrFail($id);
        $divisi->delete();

        return redirect()->route('admin.divisi.index')->with('success', 'Data divisi berhasil dihapus!');
    }
}
