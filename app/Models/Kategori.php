<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    use HasFactory;

    protected $table = 'kategori';

    protected $fillable = ['nama_kategori', 'slug', 'deskripsi'];

    public function buku()
    {
        return $this->hasMany(Buku::class, 'kategori_id');
    }

    public function detailPeminjaman()
    {
        return $this->hasManyThrough(DetailPeminjaman::class, Buku::class, 'kategori_id', 'buku_id');
    }
}