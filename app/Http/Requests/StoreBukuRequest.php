<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBukuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $maxTahun = (int) date('Y') + 1;

        return [
            'kode_buku' => ['required', 'string', 'max:30', 'unique:buku,kode_buku'],
            'isbn' => ['nullable', 'string', 'max:30', 'unique:buku,isbn'],
            'judul' => ['required', 'string', 'max:200'],
            'penulis' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'exists:kategori,id'],
            'penerbit_id' => ['required', 'exists:penerbit,id'],
            'tahun_terbit' => ['required', 'integer', 'min:1900', "max:{$maxTahun}"],
            'stok' => ['required', 'integer', 'min:0'],
            'sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_buku.required' => 'Kode buku wajib diisi.',
            'kode_buku.max' => 'Kode buku maksimal 30 karakter.',
            'kode_buku.unique' => 'Kode buku sudah digunakan.',
            'isbn.unique' => 'ISBN sudah terdaftar.',
            'judul.required' => 'Judul buku wajib diisi.',
            'penulis.required' => 'Nama penulis wajib diisi.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak valid.',
            'penerbit_id.required' => 'Penerbit wajib dipilih.',
            'penerbit_id.exists' => 'Penerbit yang dipilih tidak valid.',
            'tahun_terbit.required' => 'Tahun terbit wajib diisi.',
            'tahun_terbit.integer' => 'Tahun terbit harus berupa angka.',
            'tahun_terbit.min' => 'Tahun terbit minimal 1900.',
            'tahun_terbit.max' => 'Tahun terbit tidak valid.',
            'stok.required' => 'Stok buku wajib diisi.',
            'stok.integer' => 'Stok harus berupa angka.',
            'stok.min' => 'Stok tidak boleh kurang dari 0.',
            'sampul.image' => 'Sampul harus berupa berkas gambar.',
            'sampul.mimes' => 'Format sampul harus JPG, JPEG, atau PNG.',
            'sampul.max' => 'Ukuran sampul maksimal 2 MB.',
        ];
    }
}