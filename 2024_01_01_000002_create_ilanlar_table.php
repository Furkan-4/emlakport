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
        Schema::create('ilanlar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emlakci_id')->constrained('emlakciler')->onDelete('cascade');

            // Temel bilgiler
            $table->string('baslik', 255);
            $table->text('aciklama');
            $table->decimal('fiyat', 15, 2);
            $table->enum('tur', ['satilik', 'kiralik'])->default('satilik');
            $table->enum('mulk_tipi', ['daire', 'villa', 'arsa', 'isyeri', 'mustakil', 'yazlik'])->default('daire');

            // Konum bilgileri
            $table->string('sehir', 100);
            $table->string('ilce', 100)->nullable();
            $table->string('mahalle', 100)->nullable();
            $table->text('adres')->nullable();
            $table->decimal('koordinat_lat', 10, 8)->nullable();
            $table->decimal('koordinat_lng', 11, 8)->nullable();

            // Mülk özellikleri
            $table->string('oda_sayisi', 20)->nullable(); // "3+1", "4+2" gibi
            $table->tinyInteger('banyo_sayisi')->unsigned()->nullable();
            $table->integer('m2_brut')->unsigned()->nullable();
            $table->integer('m2_net')->unsigned()->nullable();
            $table->tinyInteger('kat')->nullable(); // Bulunduğu kat
            $table->tinyInteger('bina_kat')->unsigned()->nullable(); // Binanın toplam kat sayısı
            $table->tinyInteger('bina_yasi')->unsigned()->nullable(); // Bina yaşı (yıl)

            // Ek bilgiler
            $table->string('isitma_tipi', 100)->nullable();
            $table->decimal('aidat', 10, 2)->nullable();
            $table->string('tapu_durumu', 100)->nullable();

            // Durum
            $table->boolean('aktif')->default(true);
            $table->boolean('one_cikan')->default(false);

            $table->timestamps();
            $table->softDeletes(); // Soft delete desteği

            // İndeksler
            $table->index(['tur', 'mulk_tipi', 'sehir']);
            $table->index(['aktif', 'one_cikan']);
            $table->index('fiyat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ilanlar');
    }
};
