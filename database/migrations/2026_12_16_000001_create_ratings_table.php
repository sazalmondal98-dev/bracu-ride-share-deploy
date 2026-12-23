<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('rater_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ratee_id')->constrained('users')->cascadeOnDelete();
            $table->enum('rater_role', ['rider', 'driver']);
            $table->unsignedTinyInteger('stars');
            $table->string('comment', 500)->nullable();

            // Fraud detection & moderation metadata
            $table->boolean('is_flagged')->default(false);
            $table->unsignedTinyInteger('fraud_score')->default(0);
            $table->json('fraud_reasons')->nullable();
            $table->enum('moderation_status', ['approved', 'flagged', 'rejected'])->default('approved');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('ip_address', 45)->nullable();

            $table->timestamps();

            // Prevent duplicate ratings for the same completed booking by the same user
            $table->unique(['booking_id', 'rater_id']);
            $table->index(['ratee_id', 'moderation_status']);
            $table->index(['is_flagged', 'moderation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
