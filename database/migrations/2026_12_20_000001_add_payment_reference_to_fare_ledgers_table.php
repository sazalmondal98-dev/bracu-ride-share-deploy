<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fare_ledgers', function (Blueprint $table) {
            $table->string('payment_reference', 100)->nullable()->after('payment_method');
            $table->string('sender_phone', 32)->nullable()->after('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::table('fare_ledgers', function (Blueprint $table) {
            $table->dropColumn(['payment_reference', 'sender_phone']);
        });
    }
};
