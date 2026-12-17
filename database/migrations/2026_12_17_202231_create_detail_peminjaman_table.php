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
    Schema::create('detail_peminjaman', function (Blueprint $table) {
        $table->id();
        $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
        $table->foreignId('buku_id')->constrained('buku')->restrictOnDelete();
        $table->unsignedInteger('jumlah')->default(1);
        $table->date('tanggal_kembali_item')->nullable();
        $table->unsignedInteger('denda_item')->default(0);
        $table->enum('status_item', ['dipinjam', 'kembali'])->default('dipinjam')->index();
        $table->unique(['peminjaman_id', 'buku_id']);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('detail_peminjaman');
}
};
