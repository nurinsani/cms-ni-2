<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_approval', function (Blueprint $table) {
            $table->id();
            $table->string('id_approval')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('whatsapp_message_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_approval');
    }
};
