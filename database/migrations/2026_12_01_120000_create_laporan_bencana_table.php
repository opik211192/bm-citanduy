<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laporan bencana dari petugas lapangan.
     * Alur status: menunggu -> terverifikasi / ditolak (oleh admin).
     * Hanya yang "terverifikasi" tampil di peta halaman Home.
     */
    public function up()
    {
        Schema::create('laporan_bencana', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();             // mis. LB-20261201-0001

            $table->string('jenis_bencana', 50);
            $table->dateTime('waktu_kejadian');
            $table->string('lokasi');                          // nama tempat / alamat
            $table->text('keterangan')->nullable();

            // geotagging
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('akurasi', 8, 1)->nullable();      // meter (dari GPS)
            $table->string('sumber_lokasi', 10)->default('gps'); // gps | manual

            $table->string('foto');                            // path di disk "local"
            $table->dateTime('waktu_foto')->nullable();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // pelapor

            $table->string('status', 20)->default('menunggu')->index();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->text('catatan_verifikasi')->nullable();

            $table->timestamps();

            $table->index(['status', 'waktu_kejadian']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('laporan_bencana');
    }
};
