<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_points', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('area');
            $table->string('landmark')->nullable();
            $table->boolean('is_campus_gate')->default(false);
            $table->timestamps();
        });

        Schema::create('route_distances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_point_id')->constrained('pickup_points')->cascadeOnDelete();
            $table->foreignId('to_point_id')->constrained('pickup_points')->cascadeOnDelete();
            $table->decimal('distance_km', 6, 2);
            $table->decimal('default_toll_bdt', 8, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['from_point_id', 'to_point_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_distances');
        Schema::dropIfExists('pickup_points');
    }
};
