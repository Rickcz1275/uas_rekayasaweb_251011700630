<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('peminjaman', function (Blueprint $table) {
        $table->id();
        $table->string('kode_peminjaman', 30)->unique();
        $table->foreignId('anggota_id')->constrained('anggota')->restrictOnDelete();
        $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
        $table->date('tanggal_pinjam')->index();
        $table->date('tanggal_jatuh_tempo')->index();
        $table->date('tanggal_kembali')->nullable();
        $table->enum('status', ['dipinjam', 'kembali', 'terlambat'])->default('dipinjam')->index();
        $table->unsignedInteger('total_denda')->default(0);
        $table->text('catatan')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('peminjaman');
}
};
