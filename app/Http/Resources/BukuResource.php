<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BukuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_buku' => $this->kode_buku,
            'isbn' => $this->isbn,
            'judul' => $this->judul,
            'penulis' => $this->penulis,
            'tahun_terbit' => (int) $this->tahun_terbit,
            'stok' => (int) $this->stok,
            'sampul_url' => $this->sampul ? asset('storage/' . $this->sampul) : null,
            'deskripsi' => $this->deskripsi,
            'kategori' => $this->whenLoaded('kategori', fn () => [
                'id' => $this->kategori?->id,
                'nama_kategori' => $this->kategori?->nama_kategori,
            ]),
            'penerbit' => $this->whenLoaded('penerbit', fn () => [
                'id' => $this->penerbit?->id,
                'nama_penerbit' => $this->penerbit?->nama_penerbit,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}