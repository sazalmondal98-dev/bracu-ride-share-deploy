<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::table('pickup_points', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('id')->constrained('areas')->restrictOnDelete();
        });

        DB::table('pickup_points')->select('id', 'area')->orderBy('id')->get()->each(function ($point): void {
            $name = trim($point->area);
            if ($name === '') {
                return;
            }

            $areaId = DB::table('areas')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('id');
            if (!$areaId) {
                $areaId = DB::table('areas')->insertGetId([
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('pickup_points')->where('id', $point->id)->update(['area_id' => $areaId]);
        });

        Schema::create('ride_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->time('departure_time');
            $table->json('weekdays');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('rides', function (Blueprint $table) {
            $table->foreignId('schedule_id')->nullable()->after('driver_id')->constrained('ride_schedules')->nullOnDelete();
            $table->date('schedule_date')->nullable()->after('schedule_id');
            $table->string('fare_method', 24)->default('equal_split')->after('same_gender_only');
            $table->decimal('price_per_seat', 8, 2)->nullable()->after('fare_method');
            $table->timestamp('reminder_sent_at')->nullable()->after('status');
            $table->unique(['schedule_id', 'schedule_date']);
        });

        Schema::create('ride_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('pickup_point_id')->constrained('pickup_points')->restrictOnDelete();
            $table->unsignedSmallInteger('stop_order');
            $table->timestamps();
            $table->unique(['ride_id', 'stop_order']);
            $table->unique(['ride_id', 'pickup_point_id']);
        });

        DB::statement("CREATE TRIGGER pickup_points_no_duplicate_insert BEFORE INSERT ON pickup_points WHEN NEW.area_id IS NOT NULL AND EXISTS (SELECT 1 FROM pickup_points WHERE area_id = NEW.area_id AND LOWER(name) = LOWER(NEW.name)) BEGIN SELECT RAISE(ABORT, 'Duplicate pickup point in area'); END");
        DB::statement("CREATE TRIGGER pickup_points_no_duplicate_update BEFORE UPDATE OF area_id, name ON pickup_points WHEN NEW.area_id IS NOT NULL AND EXISTS (SELECT 1 FROM pickup_points WHERE area_id = NEW.area_id AND LOWER(name) = LOWER(NEW.name) AND id != NEW.id) BEGIN SELECT RAISE(ABORT, 'Duplicate pickup point in area'); END");
        DB::statement("CREATE TRIGGER bookings_no_duplicate_active_insert BEFORE INSERT ON bookings WHEN NEW.status IN ('pending', 'confirmed') AND EXISTS (SELECT 1 FROM bookings WHERE ride_id = NEW.ride_id AND rider_id = NEW.rider_id AND status IN ('pending', 'confirmed')) BEGIN SELECT RAISE(ABORT, 'Duplicate active booking'); END");
        DB::statement("CREATE TRIGGER bookings_no_duplicate_active_update BEFORE UPDATE OF ride_id, rider_id, status ON bookings WHEN NEW.status IN ('pending', 'confirmed') AND EXISTS (SELECT 1 FROM bookings WHERE ride_id = NEW.ride_id AND rider_id = NEW.rider_id AND status IN ('pending', 'confirmed') AND id != NEW.id) BEGIN SELECT RAISE(ABORT, 'Duplicate active booking'); END");
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS pickup_points_no_duplicate_insert');
        DB::statement('DROP TRIGGER IF EXISTS pickup_points_no_duplicate_update');
        DB::statement('DROP TRIGGER IF EXISTS bookings_no_duplicate_active_insert');
        DB::statement('DROP TRIGGER IF EXISTS bookings_no_duplicate_active_update');
        Schema::dropIfExists('ride_stops');
        Schema::table('rides', function (Blueprint $table) {
            $table->dropUnique(['schedule_id', 'schedule_date']);
            $table->dropConstrainedForeignId('schedule_id');
            $table->dropColumn(['schedule_date', 'fare_method', 'price_per_seat', 'reminder_sent_at']);
        });
        Schema::dropIfExists('ride_schedules');
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
        Schema::dropIfExists('areas');
    }
};