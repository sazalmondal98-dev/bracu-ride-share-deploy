<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_status', 30)->default('active'); // active, warned, suspended, removed
            $table->unsignedSmallInteger('warning_count')->default(0);
            $table->timestamp('suspended_until')->nullable();
            $table->text('status_reason')->nullable();
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('reason', 120);
            $table->text('description');
            $table->string('status', 30)->default('pending'); // pending, resolved, dismissed
            $table->string('resolution_action', 30)->nullable(); // warn, suspend, remove, dismiss
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_action_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_user_name');
            $table->string('target_user_student_id')->nullable();
            $table->foreignId('complaint_id')->nullable()->constrained('complaints')->nullOnDelete();
            $table->string('action', 40); // warn, suspend, remove, dismiss_complaint, reinstate, approve_driver, reject_driver
            $table->text('reason');
            $table->timestamp('acted_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_action_logs');
        Schema::dropIfExists('complaints');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'account_status',
                'warning_count',
                'suspended_until',
                'status_reason',
            ]);
        });
    }
};
