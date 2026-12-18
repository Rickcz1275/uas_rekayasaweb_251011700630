<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePeminjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'anggota_id' => ['required', 'exists:anggota,id'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_jatuh_tempo' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'buku_ids' => ['required', 'array', 'min:1', 'max:3'],
            'buku_ids.*' => ['required', 'integer', 'distinct', 'exists:buku,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'anggota_id.required' => 'Anggota peminjam wajib dipilih.',
            'anggota_id.exists' => 'Data anggota tidak valid.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_pinjam.date' => 'Format tanggal pinjam tidak valid.',
            'tanggal_jatuh_tempo.required' => 'Tanggal jatuh tempo wajib diisi.',
            'tanggal_jatuh_tempo.date' => 'Format tanggal jatuh tempo tidak valid.',
            'tanggal_jatuh_tempo.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal pinjam.',
            'buku_ids.required' => 'Pilih minimal 1 buku untuk dipinjam.',
            'buku_ids.array' => 'Format pilihan buku tidak valid.',
            'buku_ids.min' => 'Pilih minimal 1 buku untuk dipinjam.',
            'buku_ids.max' => 'Maksimal 3 buku dalam satu transaksi peminjaman.',
            'buku_ids.*.distinct' => 'Buku yang sama tidak boleh dipilih lebih dari sekali.',
            'buku_ids.*.exists' => 'Salah satu buku yang dipilih tidak ditemukan.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}