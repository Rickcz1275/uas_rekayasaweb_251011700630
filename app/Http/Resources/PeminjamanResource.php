<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeminjamanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $jatuhTempo = $this->tanggal_jatuh_tempo
            ? Carbon::parse($this->tanggal_jatuh_tempo)->startOfDay()
            : null;
        $isOverdue = $this->status !== 'kembali'
            && $jatuhTempo
            && $jatuhTempo->lt(today());

        return [
            'id' => $this->id,
            'kode_peminjaman' => $this->kode_peminjaman,
            'anggota' => $this->whenLoaded('anggota', fn () => [
                'id' => $this->anggota?->id,
                'kode_anggota' => $this->anggota?->kode_anggota,
                'nama_lengkap' => $this->anggota?->nama_lengkap,
            ]),
            'petugas' => $this->whenLoaded('petugas', fn () => $this->petugas?->name),
            'tanggal_pinjam' => $this->tanggal_pinjam?->toDateString(),
            'tanggal_jatuh_tempo' => $this->tanggal_jatuh_tempo?->toDateString(),
            'tanggal_kembali' => $this->tanggal_kembali?->toDateString(),
            'status' => $isOverdue ? 'terlambat' : $this->status,
            'total_denda' => (int) $this->total_denda,
            'catatan' => $this->catatan,
            'jumlah_buku' => $this->whenLoaded(
                'detailPeminjaman',
                fn () => (int) $this->detailPeminjaman->sum('jumlah')
            ),
            'detail' => $this->whenLoaded('detailPeminjaman', fn () => $this->detailPeminjaman->map(fn ($d) => [
                'buku_id' => $d->buku_id,
                'kode_buku' => $d->buku?->kode_buku,
                'judul' => $d->buku?->judul,
                'jumlah' => (int) $d->jumlah,
                'denda_item' => (int) $d->denda_item,
                'status_item' => $d->status_item,
                'tanggal_kembali_item' => $d->tanggal_kembali_item?->toDateString(),
            ])->values()->all()),
        ];
    }
}