<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicators', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->decimal('weight', 5, 4);
            $table->unsignedSmallInteger('sort');
        });

        Schema::create('parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained()->restrictOnDelete();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->decimal('weight', 5, 4);
            $table->text('contoh_program')->nullable();
            $table->text('sasaran_program')->nullable();
            $table->unsignedSmallInteger('sort');
        });

        Schema::create('measurement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parameter_id')->constrained()->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->text('name');
            foreach (range(1, 5) as $level) {
                $table->text("rubrik_$level");
            }
            $table->text('dokumen')->nullable();
            // Terisi selama ada hal yang masih harus diputuskan admin pusat.
            $table->text('perlu_ditinjau')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort');
            $table->timestamps();
        });

        Schema::create('item_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_item_id')->constrained()->restrictOnDelete();
            $table->string('metode', 3);
            $table->string('kelompok', 12);
            $table->text('pertanyaan')->nullable();
            $table->text('perlu_ditinjau')->nullable();
            $table->text('usulan')->nullable();
            $table->unsignedSmallInteger('urutan');
            $table->timestamps();
            $table->unique(['measurement_item_id', 'metode', 'kelompok']);
            $table->index(['metode', 'kelompok', 'urutan']);
        });

        Schema::create('master_changes', function (Blueprint $table) {
            $table->id();
            $table->morphs('data');
            // Disalin, supaya riwayat tetap terbaca setelah datanya dihapus atau berganti nama.
            $table->string('judul');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kolom', 40);
            $table->text('lama')->nullable();
            $table->text('baru')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        foreach (['master_changes', 'item_methods', 'measurement_items', 'parameters', 'indicators'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
