<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggotas', function (Blueprint $table) {
            if (! Schema::hasColumn('anggotas', 'jenis_kelamin')) {
                $table->string('jenis_kelamin', 10)->nullable()->after('nama_anggota');
            }
            if (! Schema::hasColumn('anggotas', 'status')) {
                $table->string('status', 10)->default('aktif')->after('tanggal_bergabung');
            }
        });
    }

    public function down(): void
    {
        Schema::table('anggotas', function (Blueprint $table) {
            if (Schema::hasColumn('anggotas', 'jenis_kelamin')) {
                $table->dropColumn('jenis_kelamin');
            }
            if (Schema::hasColumn('anggotas', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};