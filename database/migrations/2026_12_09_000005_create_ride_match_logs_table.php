<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_match_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pickup_point');
            $table->string('destination');
            $table->date('preferred_date');
            $table->time('preferred_time');
            $table->foreignId('top_ride_id')->nullable()->constrained('rides')->nullOnDelete();
            $table->decimal('top_score', 5, 2)->nullable();
            $table->unsignedInteger('results_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_match_logs');
    }
};
