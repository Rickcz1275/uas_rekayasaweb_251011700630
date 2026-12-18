<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBukuRequest;
use App\Http\Requests\UpdateBukuRequest;
use App\Http\Resources\BukuCollection;
use App\Http\Resources\BukuResource;
use App\Models\Buku;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BukuController extends Controller
{
    public function index(Request $request): BukuCollection
    {
        $search = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori_id');
        $stokTersedia = $request->boolean('stok_tersedia');
        $perPage = min(50, max(1, (int) $request->query('per_page', 10)));

        $buku = Buku::with(['kategori', 'penerbit'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhere('penulis', 'like', "%{$search}%")
                        ->orWhere('kode_buku', 'like', "%{$search}%");
                });
            })
            ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->when($stokTersedia, fn ($q) => $q->where('stok', '>', 0))
            ->latest('id')
            ->paginate($perPage);

        return new BukuCollection($buku);
    }

    public function show(Request $request, Buku $buku): JsonResponse
    {
        $buku->load(['kategori', 'penerbit']);

        return response()->json([
            'success' => true,
            'message' => 'Detail buku berhasil diambil.',
            'data' => (new BukuResource($buku))->resolve($request),
        ], 200);
    }

    public function store(StoreBukuRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('sampul')) {
            $data['sampul'] = $this->simpanSampul($request->file('sampul'));
        }

        $buku = Buku::create($data);
        $buku->load(['kategori', 'penerbit']);

        return response()->json([
            'success' => true,
            'message' => 'Buku baru berhasil ditambahkan.',
            'data' => (new BukuResource($buku))->resolve($request),
        ], 201);
    }

    public function update(UpdateBukuRequest $request, Buku $buku): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('sampul')) {
            $this->hapusSampul($buku->sampul);
            $data['sampul'] = $this->simpanSampul($request->file('sampul'));
        }

        $buku->update($data);
        $buku->load(['kategori', 'penerbit']);

        return response()->json([
            'success' => true,
            'message' => 'Data buku berhasil diperbarui.',
            'data' => (new BukuResource($buku))->resolve($request),
        ], 200);
    }

    public function destroy(Buku $buku): JsonResponse
    {
        if ($buku->detailPeminjaman()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak dapat dihapus karena tercatat dalam riwayat peminjaman.',
                'data' => null,
            ], 422);
        }

        $this->hapusSampul($buku->sampul);
        $buku->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data buku berhasil dihapus.',
            'data' => null,
        ], 200);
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