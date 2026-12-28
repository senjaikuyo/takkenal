<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perangkat', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 8)->unique();
            $t->string('token_hash', 64)->unique();
            $t->string('status', 16)->default('aktif');
            $t->timestamp('sampai')->nullable();
            $t->timestamp('setuju_pada')->nullable();
            $t->timestamp('hidup_pada')->nullable()->index();
            $t->unsignedInteger('jumlah_obrolan')->default(0);
            $t->timestamps();
        });

        Schema::create('antrean', function (Blueprint $t) {
            $t->id();
            $t->foreignId('perangkat_id')->unique()->constrained('perangkat')->cascadeOnDelete();
            $t->string('mode', 8);
            $t->json('minat');
            $t->string('tab', 40);
            $t->boolean('prioritas')->default(false);
            $t->timestamp('masuk_pada');
        });

        Schema::create('obrolan', function (Blueprint $t) {
            $t->id();
            $t->uuid()->unique();
            $t->string('mode', 8);
            $t->foreignId('a_id')->constrained('perangkat')->cascadeOnDelete();
            $t->foreignId('b_id')->constrained('perangkat')->cascadeOnDelete();
            $t->string('samaran_a', 40);
            $t->string('samaran_b', 40);
            $t->string('tab_a', 40);
            $t->string('tab_b', 40);
            $t->string('minat', 20)->nullable();
            $t->timestamp('tersambung_pada')->nullable();
            $t->timestamp('selesai_pada')->nullable()->index();
            $t->string('alasan', 16)->nullable();
            $t->timestamps();
        });

        Schema::create('penilaian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('obrolan_id')->constrained('obrolan')->cascadeOnDelete();
            $t->foreignId('perangkat_id')->constrained('perangkat')->cascadeOnDelete();
            $t->string('nilai', 16);
            $t->timestamps();
            $t->unique(['obrolan_id', 'perangkat_id']);
        });

        Schema::create('blokir', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pemblokir_id')->constrained('perangkat')->cascadeOnDelete();
            $t->foreignId('diblokir_id')->constrained('perangkat')->cascadeOnDelete();
            $t->string('samaran', 40);
            $t->timestamps();
            $t->unique(['pemblokir_id', 'diblokir_id']);
        });

        Schema::create('laporan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('obrolan_id')->nullable()->constrained('obrolan')->nullOnDelete();
            $t->foreignId('pelapor_id')->constrained('perangkat')->cascadeOnDelete();
            $t->foreignId('terlapor_id')->constrained('perangkat')->cascadeOnDelete();
            $t->string('alasan', 40);
            $t->string('mode', 8);
            $t->text('isi_chat')->nullable();
            $t->json('klip')->nullable();
            $t->unsignedTinyInteger('prioritas');
            $t->string('putusan', 24)->nullable();
            $t->timestamp('diputus_pada')->nullable();
            $t->timestamps();
            $t->unique(['obrolan_id', 'pelapor_id']);
        });

        Schema::create('sanksi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('perangkat_id')->constrained('perangkat')->cascadeOnDelete();
            $t->foreignId('laporan_id')->nullable()->constrained('laporan')->nullOnDelete();
            $t->string('jenis', 16);
            $t->timestamp('sampai')->nullable();
            $t->string('alasan', 40);
            $t->timestamp('dicabut_pada')->nullable();
            $t->timestamps();
        });

        Schema::create('banding', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sanksi_id')->unique()->constrained('sanksi')->cascadeOnDelete();
            $t->text('teks');
            $t->string('putusan', 16)->nullable();
            $t->timestamp('diputus_pada')->nullable();
            $t->timestamps();
        });

        Schema::create('catatan_admin', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('tindakan');
            $t->timestamps();
        });

        Schema::create('pemakaian_harian', function (Blueprint $t) {
            $t->date('tanggal')->primary();
            $t->unsignedBigInteger('detik')->default(0);
        });

        Schema::create('pengaturan', function (Blueprint $t) {
            $t->string('kunci', 32)->primary();
            $t->string('nilai')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['pengaturan', 'pemakaian_harian', 'catatan_admin', 'banding', 'sanksi', 'laporan', 'blokir', 'penilaian', 'obrolan', 'antrean', 'perangkat'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
