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
    Schema::create('anggota', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
        $table->string('kode_anggota', 30)->unique();
        $table->string('nama_lengkap', 150)->index();
        $table->string('telepon', 25)->nullable();
        $table->text('alamat')->nullable();
        $table->date('tanggal_daftar');
        $table->enum('status', ['aktif', 'nonaktif'])->default('aktif')->index();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('anggota');
}
};
