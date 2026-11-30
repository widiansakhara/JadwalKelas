<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('siswa');
            $table->foreignId('id_guru')->nullable()->constrained('guru', 'id_guru')->nullOnDelete();
            $table->unique('id_guru');
        });

        DB::table('users')->update(['role' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_guru']);
            $table->dropUnique(['id_guru']);
            $table->dropColumn(['id_guru', 'role']);
        });
    }
};
