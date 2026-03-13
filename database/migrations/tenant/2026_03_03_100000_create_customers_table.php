<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');                          // Ad Soyad
            $table->string('phone');                         // Telefon (905321234567)
            $table->string('email')->nullable();             // E-posta (opsiyonel)
            $table->tinyInteger('m_durum')->default(0);      // 0=pasif, 1=aktif (mesaj gider)
            $table->text('note')->nullable();                // Not
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
