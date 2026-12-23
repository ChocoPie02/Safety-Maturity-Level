<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bolt_forms', function (Blueprint $table) {
            $table->foreignId('module_id')->after('id')->constrained()->restrictOnDelete();
            // Kosong berarti berlaku untuk semua site dan hanya disusun admin pusat.
            $table->foreignId('site_id')->nullable()->after('module_id')->constrained()->restrictOnDelete();
        });

        Schema::create('builder_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('bolt_forms')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->boolean('is_active')->default(true);
            $table->json('isi');
            $table->timestamps();
            $table->unique(['form_id', 'jenis']);
        });

        Schema::create('share_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('bolt_forms')->restrictOnDelete();
            $table->string('token', 20)->unique();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('batas')->nullable();
            $table->unsignedInteger('terpakai')->default(0);
            $table->dateTime('buka_pada')->nullable();
            $table->dateTime('tutup_pada')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Keadaan saat jawaban dikirim. Nama disalin, supaya jawaban lama tidak berubah saat data master diganti.
        Schema::create('response_contexts', function (Blueprint $table) {
            $table->foreignId('response_id')->primary()->constrained('bolt_responses')->cascadeOnDelete();
            $table->foreignId('share_link_id')->constrained()->restrictOnDelete();
            $table->uuid('kunci_kirim')->unique();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->string('site_name');
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('department_name')->nullable();
            $table->string('kelompok', 12)->nullable();
            $table->string('kelompok_nama')->nullable();
            $table->string('jabatan', 12)->nullable();
            $table->string('jabatan_nama')->nullable();
            $table->json('data_umum');
        });

        // Siapa yang sudah mengisi. Sengaja tanpa nomor urut, jam, dan penghubung ke jawaban.
        Schema::create('participations', function (Blueprint $table) {
            $table->foreignId('form_id')->constrained('bolt_forms')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('jabatan_nama')->nullable();
            $table->date('tanggal');
            $table->primary(['form_id', 'employee_id']);
        });

        Schema::create('question_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained('bolt_fields')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('lama');
            $table->text('baru');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['question_changes', 'participations', 'response_contexts', 'share_links', 'builder_sections'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
        Schema::table('bolt_forms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('site_id');
            $table->dropConstrainedForeignId('module_id');
        });
    }
};
