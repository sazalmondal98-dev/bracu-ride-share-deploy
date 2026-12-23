<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('origin_point_id')->constrained('pickup_points');
            $table->foreignId('destination_point_id')->constrained('pickup_points');
            $table->dateTime('departure_time');
            $table->unsignedTinyInteger('total_seats');
            $table->unsignedTinyInteger('available_seats');
            $table->boolean('same_gender_only')->default(false);

            // Module 2 Feature 2: Non-profit distance & cost breakdown snapshots
            $table->decimal('distance_km', 6, 2);
            $table->decimal('fuel_efficiency_snapshot', 6, 2);
            $table->decimal('fuel_price_snapshot', 8, 2);
            $table->decimal('estimated_fuel_cost', 8, 2);
            $table->decimal('toll_cost', 8, 2)->default(0.00);
            $table->decimal('total_non_profit_cost', 8, 2);

            // Snapshot of vehicle details synced immediately on vehicle update for future rides
            $table->string('vehicle_summary');
            $table->enum('status', ['open', 'full', 'completed', 'cancelled'])->default('open');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('rider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pickup_point_id')->constrained('pickup_points');
            $table->unsignedTinyInteger('seats_booked')->default(1);
            $table->decimal('distance_km', 6, 2);
            $table->decimal('calculated_fare_share', 8, 2);
            $table->enum('status', ['pending', 'confirmed', 'declined', 'cancelled', 'completed'])->default('pending');
            $table->timestamps();
        });

        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('type')->default('info'); // info, success, warning, danger
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_notifications');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('rides');
    }
};
