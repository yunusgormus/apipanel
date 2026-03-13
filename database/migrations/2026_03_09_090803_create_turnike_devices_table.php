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
        Schema::create('turnike_devices', function (Blueprint $table) {
        $table->id();
        $table->integer('device_id')->unique();
        $table->string('device_name')->nullable();
        $table->string('location')->nullable();
        $table->boolean('is_online')->default(false);
        $table->boolean('lock_mode')->default(false);
        $table->integer('rssi')->default(-100);
        $table->float('temperature')->nullable();
        $table->integer('permission_count')->default(0);
        $table->timestamp('last_seen')->nullable();
        $table->timestamp('last_sync')->nullable();
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('turnike_devices');
    }
};
