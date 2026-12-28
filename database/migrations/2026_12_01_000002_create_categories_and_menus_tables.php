<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Histori menu: semua menu yang pernah dijual
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name')->unique();
            $table->unsignedInteger('price');
            $table->string('photo')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Menu yang dipilih owner untuk tanggal tertentu (tanpa kuota)
        Schema::create('daily_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamps();
            $table->unique(['menu_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_menus');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('categories');
    }
};
