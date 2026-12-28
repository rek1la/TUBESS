<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Pelanggan login pakai no. telepon, jadi email boleh kosong
            $table->string('email')->nullable()->change();
            $table->string('phone', 15)->unique()->after('email');
            $table->enum('role', ['owner', 'staf', 'pelanggan'])->default('pelanggan')->after('phone');
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role', 'is_active']);
        });
    }
};
