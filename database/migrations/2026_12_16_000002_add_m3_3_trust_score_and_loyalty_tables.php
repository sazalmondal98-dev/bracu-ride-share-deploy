<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('trust_score', 5, 2)->default(77.00)->after('same_gender_only');
            $table->string('trust_tier', 24)->default('good')->after('trust_score');
            $table->boolean('is_verified_trusted')->default(false)->after('trust_tier');
            $table->unsignedInteger('completed_trips_count')->default(0)->after('is_verified_trusted');
            $table->unsignedInteger('cancelled_trips_count')->default(0)->after('completed_trips_count');
            $table->decimal('cancellation_rate', 5, 2)->default(0.00)->after('cancelled_trips_count');
            $table->decimal('average_rating', 3, 2)->nullable()->after('cancellation_rate');
            $table->unsignedInteger('ratings_count')->default(0)->after('average_rating');
            $table->unsignedInteger('complaints_count')->default(0)->after('ratings_count');
            $table->string('trust_warning_message')->nullable()->after('complaints_count');
            $table->timestamp('trust_restricted_at')->nullable()->after('trust_warning_message');
            $table->string('loyalty_preference', 16)->default('cashback')->after('trust_restricted_at');
            $table->decimal('loyalty_cashback_balance', 10, 2)->default(0.00)->after('loyalty_preference');
            $table->timestamp('trust_evaluated_at')->nullable()->after('loyalty_cashback_balance');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('loyalty_benefit_type', 24)->nullable()->after('calculated_fare_share');
            $table->decimal('loyalty_discount_amount', 8, 2)->default(0.00)->after('loyalty_benefit_type');
            $table->decimal('cashback_awarded', 8, 2)->default(0.00)->after('loyalty_discount_amount');
        });

        Schema::create('trust_score_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->string('tier', 24);
            $table->boolean('is_verified_trusted')->default(false);
            $table->unsignedInteger('completed_trips')->default(0);
            $table->decimal('cancellation_rate', 5, 2)->default(0.00);
            $table->decimal('average_rating', 3, 2)->nullable();
            $table->unsignedInteger('complaints_count')->default(0);
            $table->string('reason', 100);
            $table->string('warning_message')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('ride_id')->nullable()->constrained('rides')->nullOnDelete();
            $table->string('type', 24);
            $table->decimal('amount', 10, 2);
            $table->decimal('base_fare', 10, 2)->default(0.00);
            $table->string('description');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('trust_score_logs');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'loyalty_benefit_type',
                'loyalty_discount_amount',
                'cashback_awarded',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'trust_score',
                'trust_tier',
                'is_verified_trusted',
                'completed_trips_count',
                'cancelled_trips_count',
                'cancellation_rate',
                'average_rating',
                'ratings_count',
                'complaints_count',
                'trust_warning_message',
                'trust_restricted_at',
                'loyalty_preference',
                'loyalty_cashback_balance',
                'trust_evaluated_at',
            ]);
        });
    }
};
