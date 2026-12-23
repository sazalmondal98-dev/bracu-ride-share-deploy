<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('system_notifications')) {
            Schema::create('system_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('message');
                $table->string('type')->default('info');
                $table->boolean('is_read')->default(false);
                $table->timestamps();
            });
        }

        Schema::table('system_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('system_notifications', 'category')) {
                $table->string('category')->default('general');
            }
            if (!Schema::hasColumn('system_notifications', 'ride_id')) {
                $table->foreignId('ride_id')->nullable()->constrained('rides')->nullOnDelete();
            }
            if (!Schema::hasColumn('system_notifications', 'is_disappearing')) {
                $table->boolean('is_disappearing')->default(true);
            }
            if (!Schema::hasColumn('system_notifications', 'auto_dismiss_seconds')) {
                $table->unsignedSmallInteger('auto_dismiss_seconds')->default(6);
            }
            if (!Schema::hasColumn('system_notifications', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
            if (!Schema::hasColumn('system_notifications', 'dismissed_at')) {
                $table->timestamp('dismissed_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('system_notifications', function (Blueprint $table) {
            $table->dropForeign(['ride_id']);
            $table->dropColumn([
                'category',
                'ride_id',
                'is_disappearing',
                'auto_dismiss_seconds',
                'expires_at',
                'dismissed_at',
            ]);
        });
    }
};
