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
    Schema::create('buku', function (Blueprint $table) {
        $table->id();
        $table->string('kode_buku', 30)->unique();
        $table->string('isbn', 30)->unique()->nullable();
        $table->string('judul', 200)->index();
        $table->string('penulis', 150);
        $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
        $table->foreignId('penerbit_id')->constrained('penerbit')->restrictOnDelete();
        $table->year('tahun_terbit');
        $table->unsignedInteger('stok')->default(0);
        $table->string('sampul')->nullable();
        $table->text('deskripsi')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('buku');
}
};
