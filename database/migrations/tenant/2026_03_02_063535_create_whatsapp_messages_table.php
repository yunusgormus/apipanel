<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->text('m_message')->nullable();
            $table->string('m_file')->nullable();
            $table->string('m_to');
            $table->timestamp('m_send_at')->nullable();
            $table->timestamp('m_sent_at')->nullable();
            $table->tinyInteger('m_status')->default(0);
            $table->timestamp('m_created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};