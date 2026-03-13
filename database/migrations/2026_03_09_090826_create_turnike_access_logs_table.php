<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         Schema::create('turnike_access_logs', function (Blueprint $table) {
        $table->id();
        $table->integer('orion_id')->unique();
        $table->integer('device_id');
        $table->string('card_uid');
        $table->string('user_name')->nullable();
        $table->enum('access_status', ['granted', 'denied']);
        $table->boolean('is_buffered')->default(false);
        $table->timestamp('log_timestamp');
        $table->timestamps();

        $table->index('device_id');
        $table->index('access_status');
        $table->index('log_timestamp');
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('turnike_access_logs');
    }
};
