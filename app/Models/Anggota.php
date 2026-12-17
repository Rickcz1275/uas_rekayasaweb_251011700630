<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    use HasFactory;

    protected $table = 'anggota';

    protected $fillable = [
        'user_id',
        'kode_anggota',
        'nama_lengkap',
        'telepon',
        'alamat',
        'tanggal_daftar',
        'status',
    ];

    protected $casts = [
        'tanggal_daftar' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class, 'anggota_id');
    }

    public function detailPeminjaman()
    {
        return $this->hasManyThrough(
            DetailPeminjaman::class,
            Peminjaman::class,
            'anggota_id',
            'peminjaman_id'
        );
    }

    public function jumlahBukuAktif(): int
    {
        return (int) $this->detailPeminjaman()
            ->where('status_item', 'dipinjam')
            ->sum('jumlah');
    }
}