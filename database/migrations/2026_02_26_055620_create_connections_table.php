<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connections', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->string('name');

            // Müşteri DB bilgileri
            $table->enum('db_driver', ['mysql', 'pgsql', 'sqlsrv', 'oracle'])->default('mysql');
            $table->string('db_host');
            $table->integer('db_port')->default(3306);
            $table->string('db_name');
            $table->string('db_username');
            $table->text('db_password'); // AES-256 şifreli
            $table->string('db_table'); // hedef tablo
            $table->json('column_map')->nullable(); // kolon eşleştirme

            // Polling
            $table->integer('poll_interval_sec')->default(60);

            // WhatsApp bilgileri
            $table->string('whatsapp_number')->nullable();
            $table->string('whatsapp_session_id')->nullable();
            $table->text('qr_code')->nullable();
            $table->enum('whatsapp_status', ['disconnected', 'connecting', 'connected'])->default('disconnected');

            // Genel durum
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connections');
    }
};