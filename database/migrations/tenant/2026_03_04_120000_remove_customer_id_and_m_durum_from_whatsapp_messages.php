<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            if (Schema::hasColumn('whatsapp_messages', 'customer_id')) {
                $table->dropColumn('customer_id');
            }
            if (Schema::hasColumn('whatsapp_messages', 'm_durum')) {
                $table->dropColumn('m_durum');
            }
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->tinyInteger('m_durum')->default(0);
        });
    }
};
