<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan kolom is_active ada
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }

        // Kolom role dijadikan string biasa (aman walau sebelumnya enum)
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->change();
        });

        // Relasi akun user -> anggota (satu anggota hanya boleh punya satu akun)
        if (! Schema::hasColumn('users', 'anggota_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('anggota_id')
                    ->nullable()
                    ->unique()
                    ->after('role')
                    ->constrained('anggotas')
                    ->nullOnDelete();
            });
        }

        // Standarisasi role: bendahara -> pengurus, anggota -> user
        DB::table('users')->where('role', 'bendahara')->update(['role' => 'pengurus']);
        DB::table('users')->where('role', 'anggota')->update(['role' => 'user']);
    }

    public function down(): void
    {
        // Role lama tidak dikembalikan agar hak akses tidak berubah tanpa sengaja.
        if (Schema::hasColumn('users', 'anggota_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('anggota_id');
            });
        }
    }
};