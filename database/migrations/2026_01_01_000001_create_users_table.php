<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('student_id')->unique();
            $table->string('phone');
            $table->enum('gender', ['male', 'female', 'other'])->default('male');
            $table->string('home_area')->nullable();
            $table->boolean('same_gender_only')->default(false);
            $table->enum('role', ['rider', 'driver', 'admin'])->default('rider');

            // Driver-specific fields
            $table->string('license_number')->nullable();
            $table->enum('driver_status', ['not_applicable', 'pending', 'approved', 'rejected'])->default('not_applicable');
            $table->text('rejection_reason')->nullable();

            // Email verification & auth
            $table->timestamp('email_verified_at')->nullable();
            $table->string('verification_token', 64)->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
