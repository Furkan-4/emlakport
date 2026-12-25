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
        Schema::create('emlakciler', function (Blueprint $table) {
            $table->id();
            $table->string('ad', 100);
            $table->string('soyad', 100);
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->string('telefon', 20)->nullable();
            $table->string('foto', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emlakciler');
    }
};
