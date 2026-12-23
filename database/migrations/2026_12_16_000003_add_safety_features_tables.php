<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('emergency_contact_name', 120)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('emergency_contact_relation', 60)->nullable();
            $table->string('emergency_contact_email', 120)->nullable();
        });

        Schema::create('ride_safety_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->string('contact_name');
            $table->string('contact_phone');
            $table->string('contact_relation')->nullable();
            $table->string('driver_name');
            $table->boolean('driver_verified')->default(false);
            $table->string('vehicle_plate');
            $table->string('vehicle_summary');
            $table->string('route_summary');
            $table->dateTime('departure_time');
            $table->string('share_token', 64)->unique();
            $table->text('shared_message');
            $table->timestamp('shared_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_safety_shares');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'emergency_contact_name',
                'emergency_contact_phone',
                'emergency_contact_relation',
                'emergency_contact_email',
            ]);
        });
    }
};
