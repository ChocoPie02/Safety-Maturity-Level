<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hasil yang sudah terbit. Barisnya tidak pernah diubah kecuali saat ditarik.
        Schema::create('period_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->restrictOnDelete();
            $table->unsignedSmallInteger('versi');
            $table->decimal('persen', 5, 2);
            $table->unsignedTinyInteger('level');
            $table->json('hasil');
            $table->json('rubrik');
            $table->text('alasan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('terbit_pada');
            $table->timestamp('ditarik_pada')->nullable();
            $table->foreignId('ditarik_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('alasan_ditarik')->nullable();
            $table->unique(['period_id', 'versi']);
        });

        Schema::create('improvement_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->foreignId('parameter_id')->constrained()->restrictOnDelete();
            $table->decimal('persen', 5, 2);
            // Poin skor total yang bertambah jika parameter ini mencapai target.
            $table->decimal('dampak', 6, 3);
            $table->text('tindakan');
            $table->string('penanggung_jawab', 160)->nullable();
            $table->date('tenggat')->nullable();
            $table->string('status', 10)->default('belum');
            $table->text('catatan')->nullable();
            $table->boolean('disunting')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['period_id', 'parameter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('improvement_programs');
        Schema::dropIfExists('period_results');
    }
};
