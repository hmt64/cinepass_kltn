<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tin_tuc', function (Blueprint $table) {
            $table->id();
            $table->string('tieu_de', 500);
            $table->text('trich_dan')->nullable();
            $table->longText('noi_dung');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tin_tuc');
    }
};
