<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            // Atribución de fotos con licencia Creative Commons (autor · licencia)
            $table->string('credit', 255)->nullable();
            $table->string('credit_url', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn(['credit', 'credit_url']);
        });
    }
};
