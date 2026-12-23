<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // Sedan, Hatchback, SUV, Microbus, Bike
            $table->string('model_name')->nullable();
            $table->string('plate_number')->unique();
            $table->unsignedTinyInteger('seat_capacity')->default(4);
            $table->string('color');
            // Module 2 Feature 2: Base Fuel Efficiency Profile
            $table->enum('fuel_type', ['octane', 'petrol', 'diesel', 'cng', 'hybrid'])->default('octane');
            $table->decimal('fuel_efficiency_km_per_unit', 6, 2)->default(12.00); // km per Liter or m3
            $table->decimal('fuel_price_per_unit', 8, 2)->default(135.00); // BDT
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
