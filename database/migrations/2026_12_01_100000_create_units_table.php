<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Struktur organisasi (unit kerja). Bertingkat lewat parent_id:
     * Kepala Balai -> Kepala Bagian/Bidang/Satker/SNVT -> Tim/PPK/dst.
     */
    public function up()
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('parent_id')->nullable()->constrained('units')->nullOnDelete();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['parent_id', 'nama']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('units');
    }
};
