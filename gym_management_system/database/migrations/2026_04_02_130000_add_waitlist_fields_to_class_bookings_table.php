<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('class_bookings', function (Blueprint $table): void {
            $table->timestamp('waitlisted_at')->nullable()->after('booked_at');
            $table->unsignedInteger('waitlist_position')->nullable()->after('waitlisted_at');

            $table->index('waitlisted_at');
            $table->index('waitlist_position');
            $table->index(['class_session_id', 'status', 'waitlist_position'], 'class_bookings_waitlist_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('class_bookings', function (Blueprint $table): void {
            $table->dropIndex('class_bookings_waitlist_idx');
            $table->dropIndex(['waitlisted_at']);
            $table->dropIndex(['waitlist_position']);
            $table->dropColumn(['waitlisted_at', 'waitlist_position']);
        });
    }
};
