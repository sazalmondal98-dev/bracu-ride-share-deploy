<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('buddies')) {
            Schema::create('buddies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('buddy_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('name');
                $table->string('phone');
                $table->string('pickup_area');
                $table->string('neighborhood_building')->nullable();
                $table->boolean('is_trusted')->default(true);
                $table->timestamps();
            });
        } else {
            Schema::table('buddies', function (Blueprint $table) {
                if (!Schema::hasColumn('buddies', 'buddy_user_id')) {
                    $table->foreignId('buddy_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('buddies', 'neighborhood_building')) {
                    $table->string('neighborhood_building')->nullable()->after('pickup_area');
                }
            });
        }

        if (!Schema::hasTable('carpool_squads')) {
            Schema::create('carpool_squads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
                $table->string('name');
                $table->string('neighborhood')->nullable();
                $table->string('pickup_area');
                $table->string('destination');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('carpool_squads', function (Blueprint $table) {
                if (!Schema::hasColumn('carpool_squads', 'neighborhood')) {
                    $table->string('neighborhood')->nullable()->after('name');
                }
            });
        }

        if (!Schema::hasTable('squad_members')) {
            Schema::create('squad_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('squad_id')->constrained('carpool_squads')->cascadeOnDelete();
                $table->foreignId('buddy_id')->nullable()->constrained('buddies')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('member_name');
                $table->string('member_phone')->nullable();
                $table->string('role')->default('member');
                $table->string('status')->default('invited');
                $table->timestamp('invited_at')->useCurrent();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('commute_schedules')) {
            Schema::create('commute_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('squad_id')->constrained('carpool_squads')->cascadeOnDelete();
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
    }

    public function down(): void
    {
        if (Schema::hasTable('buddies')) {
            Schema::table('buddies', function (Blueprint $table) {
                if (Schema::hasColumn('buddies', 'buddy_user_id')) {
                    $table->dropConstrainedForeignId('buddy_user_id');
                }
                if (Schema::hasColumn('buddies', 'neighborhood_building')) {
                    $table->dropColumn('neighborhood_building');
                }
            });
        }

        if (Schema::hasTable('carpool_squads') && Schema::hasColumn('carpool_squads', 'neighborhood')) {
            Schema::table('carpool_squads', function (Blueprint $table) {
                $table->dropColumn('neighborhood');
            });
        }
    }
};
