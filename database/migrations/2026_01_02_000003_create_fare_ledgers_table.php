<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fare_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('ride_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('rider_id')->constrained('users')->restrictOnDelete();
            $table->decimal('total_fare', 10, 2);
            $table->decimal('individual_amount', 10, 2);
            $table->foreignId('owed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('owed_to_user_id')->constrained('users')->restrictOnDelete();
            $table->string('payment_status', 16)->default('pending');
            $table->string('payment_method', 16)->nullable();
            $table->foreignId('settled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->index(['driver_id', 'created_at']);
            $table->index(['rider_id', 'created_at']);
        });

        $completedBookings = DB::table('bookings')
            ->join('rides', 'rides.id', '=', 'bookings.ride_id')
            ->where('bookings.status', 'completed')
            ->select([
                'bookings.id as booking_id',
                'bookings.ride_id',
                'bookings.rider_id',
                'bookings.calculated_fare_share',
                'rides.driver_id',
                'rides.total_non_profit_cost',
            ])
            ->get();

        foreach ($completedBookings as $booking) {
            DB::table('fare_ledgers')->insertOrIgnore([
                'booking_id' => $booking->booking_id,
                'ride_id' => $booking->ride_id,
                'driver_id' => $booking->driver_id,
                'rider_id' => $booking->rider_id,
                'total_fare' => $booking->total_non_profit_cost,
                'individual_amount' => $booking->calculated_fare_share,
                'owed_by_user_id' => $booking->rider_id,
                'owed_to_user_id' => $booking->driver_id,
                'payment_status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fare_ledgers');
    }
};