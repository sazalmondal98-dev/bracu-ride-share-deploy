<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buddies', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_trusted')->default(true)->after('pickup_area');
        });

        Schema::create('carpool_squads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->onDelete('cascade');
            $table->string('name');
            $table->string('pickup_area');
            $table->string('destination');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('squad_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('squad_id')->constrained('carpool_squads')->onDelete('cascade');
            $table->foreignId('buddy_id')->nullable()->constrained('buddies')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('member_name');
            $table->string('member_phone')->nullable();
            $table->string('role')->default('member');
            $table->string('status')->default('invited');
            $table->timestamp('invited_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('commute_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('squad_id')->constrained('carpool_squads')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('day_of_week');
            $table->time('departure_time');
            $table->time('return_time')->nullable();
            $table->string('pickup_point');
            $table->string('destination');
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commute_schedules');
        Schema::dropIfExists('squad_members');
        Schema::dropIfExists('carpool_squads');

        Schema::table('buddies', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'is_trusted']);
        });
    }
};
