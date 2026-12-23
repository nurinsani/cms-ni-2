<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_approval', function (Blueprint $table) {
            $table->string('jenis_pengajuan')->nullable()->after('id_approval');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_approval', function (Blueprint $table) {
            $table->dropColumn('jenis_pengajuan');
        });
    }
};
