<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ruang')->where('jenis', 'Teori')->update(['jenis' => 'Kelas']);
    }

    public function down(): void
    {
        DB::table('ruang')->where('jenis', 'Kelas')->update(['jenis' => 'Teori']);
    }
};
