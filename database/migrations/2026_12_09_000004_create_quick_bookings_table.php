<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quick_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('ride_id')->constrained('rides')->onDelete('cascade');
            $table->foreignId('favorite_route_id')->nullable()->constrained('favorite_routes')->nullOnDelete();
            $table->unsignedTinyInteger('seats_booked')->default(1);
            $table->decimal('total_fare', 8, 2);
            $table->string('pickup_stop');
            $table->string('status')->default('confirmed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quick_bookings');
    }
};
