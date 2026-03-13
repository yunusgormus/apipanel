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
        Schema::create('turnike_users', function (Blueprint $table) {
        $table->id();
        $table->integer('orion_id')->unique();
        $table->string('name');
        $table->string('card_uid')->unique();
        $table->boolean('is_active')->default(true);
        $table->timestamp('last_access')->nullable();
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('turnike_users');
    }
};
