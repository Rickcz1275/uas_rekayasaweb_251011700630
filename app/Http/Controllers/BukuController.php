<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBukuRequest;
use App\Http\Requests\UpdateBukuRequest;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Penerbit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BukuController extends Controller
{
    public function index(Request $request): View
    {
        return $this->daftarBuku($request, 'buku.index');
    }

    public function katalog(Request $request): View
    {
        return $this->daftarBuku($request, 'buku.katalog');
    }

    public function create(): View
    {
        $kategoriList = Kategori::orderBy('nama_kategori')->get();
        $penerbitList = Penerbit::orderBy('nama_penerbit')->get();

        return view('buku.create', compact('kategoriList', 'penerbitList'));
    }

    public function store(StoreBukuRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('sampul')) {
            $data['sampul'] = $this->simpanSampul($request->file('sampul'));
        }

        Buku::create($data);

        return redirect()
            ->route('admin.buku.index')
            ->with('success', 'Data buku berhasil ditambahkan.');
    }

    public function show(Buku $buku): View
    {
        $buku->load(['kategori', 'penerbit']);

        return view('buku.show', compact('buku'));
    }

    public function edit(Buku $buku): View
    {
        $kategoriList = Kategori::orderBy('nama_kategori')->get();
        $penerbitList = Penerbit::orderBy('nama_penerbit')->get();

        return view('buku.edit', compact('buku', 'kategoriList', 'penerbitList'));
    }

    public function update(UpdateBukuRequest $request, Buku $buku): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('sampul')) {
            $this->hapusSampul($buku->sampul);
            $data['sampul'] = $this->simpanSampul($request->file('sampul'));
        }

        $buku->update($data);

        return redirect()
            ->route('admin.buku.index')
            ->with('success', 'Data buku berhasil diperbarui.');
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        if ($buku->detailPeminjaman()->exists()) {
            return back()->with('error', 'Buku tidak dapat dihapus karena tercatat dalam riwayat peminjaman.');
        }

        $this->hapusSampul($buku->sampul);
        $buku->delete();

        return redirect()
            ->route('admin.buku.index')
            ->with('success', 'Data buku berhasil dihapus.');
    }

    private function daftarBuku(Request $request, string $view): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori_id');

        $buku = Buku::with(['kategori', 'penerbit'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhere('penulis', 'like', "%{$search}%")
                        ->orWhere('kode_buku', 'like', "%{$search}%");
                });
            })
            ->when($kategoriId, fn ($query) => $query->where('kategori_id', $kategoriId))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $kategoriList = Kategori::orderBy('nama_kategori')->get();

        return view($view, compact('buku', 'kategoriList', 'search', 'kategoriId'));
    }

    private function simpanSampul(UploadedFile $file): string
    {
        $namaUnik = Str::uuid() . '.' . strtolower($file->getClientOriginalExtension());

        return $file->storeAs('sampul', $namaUnik, 'public');
    }

    private function hapusSampul(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}