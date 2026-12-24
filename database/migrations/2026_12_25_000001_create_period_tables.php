<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('form_id')->constrained('bolt_forms')->restrictOnDelete();
            $table->string('nama', 120);
            $table->date('mulai');
            $table->date('selesai');
            $table->string('jenis', 10);
            // Penilaian sebagian meminjam indikator lain dari periode penuh ini.
            $table->foreignId('dasar_id')->nullable()->constrained('assessment_periods')->restrictOnDelete();
            $table->string('status', 10);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['site_id', 'status']);
        });

        Schema::create('period_indicators', function (Blueprint $table) {
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->foreignId('indicator_id')->constrained()->restrictOnDelete();
            $table->primary(['period_id', 'indicator_id']);
        });

        Schema::create('period_team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->string('nama');
            $table->string('peran', 20);
            $table->string('no_registrasi', 60)->nullable();
        });

        Schema::create('sampling_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->string('kunci', 12);
            $table->string('nama');
            $table->string('cara', 10);
            $table->decimal('nilai', 8, 2)->nullable();
            $table->unsignedSmallInteger('urutan');
            $table->unique(['period_id', 'kunci']);
        });

        Schema::create('sampling_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sampling_group_id')->constrained()->cascadeOnDelete();
            $table->string('kunci', 12);
            $table->string('nama');
            $table->unsignedInteger('karyawan');
            $table->unsignedInteger('target')->nullable();
            $table->unique(['sampling_group_id', 'kunci']);
        });

        Schema::create('period_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('assessment_periods')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kejadian', 160);
            $table->text('rincian')->nullable();
            $table->text('alasan')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // Peristiwa yang membuat satu site perlu dinilai ulang sebelum tiga tahun.
        Schema::create('site_triggers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->date('tanggal');
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('share_links', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->after('form_id')->constrained('assessment_periods')->restrictOnDelete();
            $table->json('kelompok')->nullable()->after('department_id');
        });

        Schema::table('response_contexts', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->after('share_link_id')->constrained('assessment_periods')->restrictOnDelete();
            $table->boolean('sah')->default(true);
            $table->json('tanda')->nullable();
            $table->text('alasan_tidak_sah')->nullable();
        });

        // Satu orang mengisi satu kali per periode. Angka 0 berarti kuesioner tanpa periode.
        Schema::table('participations', function (Blueprint $table) {
            $table->unsignedBigInteger('period_id')->default(0)->after('employee_id');
            $table->string('jabatan', 12)->nullable()->after('period_id');
            $table->index('form_id');
        });
        Schema::table('participations', function (Blueprint $table) {
            $table->dropPrimary();
            $table->primary(['form_id', 'employee_id', 'period_id']);
        });
    }

    public function down(): void
    {
        Schema::table('participations', function (Blueprint $table) {
            $table->dropPrimary();
            $table->primary(['form_id', 'employee_id']);
            $table->dropColumn(['period_id', 'jabatan']);
        });
        Schema::table('response_contexts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('period_id');
            $table->dropColumn(['sah', 'tanda', 'alasan_tidak_sah']);
        });
        Schema::table('share_links', function (Blueprint $table) {
            $table->dropConstrainedForeignId('period_id');
            $table->dropColumn('kelompok');
        });
        foreach (['site_triggers', 'period_logs', 'sampling_targets', 'sampling_groups', 'period_team_members', 'period_indicators', 'assessment_periods'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
