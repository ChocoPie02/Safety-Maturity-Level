<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Latihan menyamakan persepsi dua assessor. Tidak pernah ikut dihitung.
        Schema::create('calibrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->string('nama', 120);
            $table->json('butir');
            $table->foreignId('assessor_a')->constrained('users')->restrictOnDelete();
            $table->foreignId('assessor_b')->constrained('users')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('assessment_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->restrictOnDelete();
            $table->foreignId('calibration_id')->nullable()->constrained()->cascadeOnDelete();
            // Kosong hanya pada latihan, karena butirnya bisa dari beberapa metode.
            $table->string('metode', 3)->nullable();
            $table->string('kelompok', 12);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Terisi untuk isian yang dikerjakan bersama: satu per metode per periode.
            $table->string('kunci_bersama', 40)->nullable()->unique();
            $table->date('tanggal');
            $table->string('lokasi', 160)->nullable();
            $table->text('pekerjaan')->nullable();
            $table->json('data_umum')->nullable();
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamps();
            $table->index(['period_id', 'metode', 'kelompok']);
        });

        Schema::create('assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('assessment_sessions')->cascadeOnDelete();
            $table->foreignId('item_method_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('skor')->nullable();
            $table->boolean('na')->default(false);
            $table->text('catatan')->nullable();
            $table->json('angka')->nullable();
            $table->unsignedTinyInteger('skor_otomatis')->nullable();
            $table->text('alasan_ganti')->nullable();
            // Benar jika skor dan syarat buktinya sudah lengkap. Hanya baris ini yang dihitung.
            $table->boolean('sah')->default(false);
            $table->unsignedInteger('versi')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['session_id', 'item_method_id']);
        });

        Schema::create('score_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_id')->constrained('assessment_scores')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('lama');
            $table->json('baru');
            $table->timestamps();
        });

        Schema::create('assessment_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_id')->constrained('assessment_scores')->cascadeOnDelete();
            $table->string('path')->unique();
            $table->unsignedInteger('ukuran');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->string('judul', 200);
            $table->string('path')->nullable()->unique();
            $table->string('nama_berkas')->nullable();
            $table->unsignedInteger('ukuran')->nullable();
            $table->string('url', 1000)->nullable();
            $table->date('tanggal')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['site_id', 'judul']);
        });

        Schema::create('evidence_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_id')->constrained('assessment_scores')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->restrictOnDelete();
            $table->boolean('perlu_ditinjau')->default(false);
            $table->unique(['score_id', 'document_id']);
        });

        Schema::create('item_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('jenis', 10);
            $table->string('sumber', 20)->nullable();
            $table->string('sebutan', 60);
            $table->decimal('maks', 8, 2)->nullable();
            // Diperiksa dari skor 5 ke 2. Yang pertama cocok dipakai, selain itu skor 1.
            $table->json('batas');
            $table->string('syarat')->nullable();
            $table->timestamps();
        });

        Schema::create('smkp_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->string('sumber', 20);
            $table->decimal('tahun_1', 8, 2)->nullable();
            $table->decimal('tahun_2', 8, 2)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['period_id', 'sumber']);
        });
    }

    public function down(): void
    {
        foreach (['smkp_values', 'item_rules', 'evidence_links', 'documents', 'assessment_photos', 'score_changes', 'assessment_scores', 'assessment_sessions', 'calibrations'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
