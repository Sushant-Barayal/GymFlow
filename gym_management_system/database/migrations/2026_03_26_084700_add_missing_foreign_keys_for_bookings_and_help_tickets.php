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
        Schema::table('class_bookings', function (Blueprint $table) {
            $table->foreign('class_session_id')
                ->references('id')
                ->on('class_sessions')
                ->cascadeOnDelete();
        });

        Schema::table('help_tickets', function (Blueprint $table) {
            $table->foreign('help_topic_id')
                ->references('id')
                ->on('help_topics')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('class_bookings', function (Blueprint $table) {
            $table->dropForeign(['class_session_id']);
        });

        Schema::table('help_tickets', function (Blueprint $table) {
            $table->dropForeign(['help_topic_id']);
        });
    }
};
