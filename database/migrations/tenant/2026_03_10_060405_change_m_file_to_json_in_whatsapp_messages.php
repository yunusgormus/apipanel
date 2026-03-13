<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'tenant';

    public function up(): void
    {
        // Mevcut m_file verilerini JSON array'e çevir
        DB::connection('tenant')->table('whatsapp_messages')
            ->whereNotNull('m_file')
            ->where('m_file', '!=', '')
            ->get()
            ->each(function ($row) {
                DB::connection('tenant')->table('whatsapp_messages')
                    ->where('id', $row->id)
                    ->update(['m_file' => json_encode([$row->m_file])]);
            });

        Schema::connection('tenant')->table('whatsapp_messages', function (Blueprint $table) {
            $table->json('m_file')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->table('whatsapp_messages', function (Blueprint $table) {
            $table->string('m_file')->nullable()->change();
        });
    }
};