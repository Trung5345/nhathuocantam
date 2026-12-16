<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_slides', function (Blueprint $table) {
            $table->string('slide')->primary();
            $table->string('image_path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_slides');
    }
};
