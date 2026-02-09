<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Laporan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LaporanController extends Controller
{
    // 🔹 Menampilkan semua laporan di halaman utama
    public function index()
    {
        $laporans = Laporan::latest()->paginate(6);

        // [MODIFIKASI] Jika API yang minta, kasih JSON
        if (request()->wantsJson() || request()->is('api/*')) {
            return response()->json($laporans);
        }

        return view('home', compact('laporans'));
    }

    // 🔹 Menampilkan form membuat laporan baru
    public function create()
    {
        return view('laporan.create');
    }

    // 🔹 Menyimpan laporan baru ke database
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'lokasi' => 'required|string|max:255',
            'foto' => 'nullable|image|max:2048',
        ]);

        $fotoPath = $request->hasFile('foto')
            ? $request->file('foto')->store('foto_laporan', 'public')
            : null;

        // ✅ Status default disesuaikan dengan enum di database
        $laporan = Laporan::create([
            'user_id' => Auth::id(),
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'lokasi' => $request->lokasi,
            'status' => 'Dilaporkan',
            'foto' => $fotoPath,
        ]);

        // [MODIFIKASI] Respon JSON untuk API
        if (request()->wantsJson() || request()->is('api/*')) {
            return response()->json(['message' => 'Berhasil disimpan', 'data' => $laporan], 201);
        }

        return redirect()->route('home')->with('success', 'Laporan berhasil dikirim!');
    }

    // 🔹 Menampilkan detail laporan
    // Saya ubah parameternya jadi $id biar aman untuk API & Web
    public function show($id)
    {
        $laporan = Laporan::findOrFail($id);

        // [MODIFIKASI] Respon JSON untuk API
        if (request()->wantsJson() || request()->is('api/*')) {
            return response()->json(['data' => $laporan]);
        }

        return view('laporan.show', compact('laporan'));
    }

    // 🔹 Menampilkan form edit laporan
    public function edit($id)
    {
        $laporan = Laporan::findOrFail($id);

        // [MODIFIKASI] Penting buat Frontend biar bisa ambil data lama
        if (request()->wantsJson() || request()->is('api/*')) {
            return response()->json(['data' => $laporan]);
        }

        return view('laporan.edit', compact('laporan'));
    }

    // 🔹 Update laporan
    // Saya sesuaikan parameternya jadi $id agar konsisten dengan router API
    public function update(Request $request, $id)
    {
        $laporan = Laporan::findOrFail($id);

        // Otorisasi akan mengecek policy yang sudah kita ubah
        // Pastikan Policy kamu mendukung user biasa update punya sendiri
        // $this->authorize('update', $laporan); 

        // Aturan validasi dasar
        $rules = [
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'lokasi' => 'required|string|max:255',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        // Tambahkan aturan validasi status HANYA JIKA user adalah admin
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($user && $user->isAdmin()) {
            $rules['status'] = 'required|in:Dilaporkan,Diproses,Selesai Ditangani';
        }

        // Jalankan validasi
        $validated = $request->validate($rules);

        // Proses upload foto (jika ada file baru)
        if ($request->hasFile('foto')) {
            // Hapus foto lama jika ada
            if ($laporan->foto && Storage::disk('public')->exists($laporan->foto)) {
                Storage::disk('public')->delete($laporan->foto); 
            }
            // Simpan file baru dan simpan path lengkapnya
            $path = $request->file('foto')->store('foto_laporan', 'public');
            $validated['foto'] = $path;
        }

        // Update laporan
        $laporan->update($validated);

        // [MODIFIKASI] Respon JSON untuk API
        if (request()->wantsJson() || request()->is('api/*')) {
            return response()->json(['message' => 'Berhasil diupdate', 'data' => $laporan]);
        }

        return redirect()->route('laporan.show', $laporan)->with('success', 'Laporan berhasil diperbarui!');
    }

    // 🔹 Hapus laporan
    public function destroy($id)
    {
        $laporan = Laporan::findOrFail($id);

        if ($laporan->foto && Storage::disk('public')->exists($laporan->foto)) {
            Storage::disk('public')->delete($laporan->foto);
        }

        $laporan->delete();

        // [MODIFIKASI] Respon JSON untuk API
        if (request()->wantsJson() || request()->is('api/*')) {
            return response()->json(['message' => 'Berhasil dihapus']);
        }

        return redirect()->route('laporan.index')->with('success', 'Laporan berhasil dihapus!');
    }
}