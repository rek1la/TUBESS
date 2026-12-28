<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['cash', 'transfer', 'qris']);
            $table->string('name');                       // mis. "Transfer BCA"
            $table->string('account_number')->nullable(); // no. rekening
            $table->string('qris_image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();             // ORD-20261202-001
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['harian', 'preorder']);
            $table->date('delivery_date');
            $table->enum('pickup_method', ['pickup', 'kurir_kedai', 'kurir_sendiri']);
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('distance_km', 5, 2)->nullable();
            // null = jarak > 3 km dan ongkir belum dicek staf
            $table->unsignedInteger('shipping_fee')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('payment_proof')->nullable();
            $table->enum('payment_status', ['belum_bayar', 'lunas'])->default('belum_bayar');
            $table->enum('status', [
                'menunggu', 'dikonfirmasi', 'diproses', 'siap_diambil', 'diantar', 'selesai', 'dibatalkan',
            ])->default('menunggu');
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['delivery_date', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedInteger('price');    // harga saat dipesan
            $table->unsignedInteger('subtotal');
            $table->string('spice_request')->nullable(); // request pedas bebas
            $table->boolean('sambal_separate')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('payment_methods');
    }
};
