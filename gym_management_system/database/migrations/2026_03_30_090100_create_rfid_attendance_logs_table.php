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
        Schema::create('rfid_attendance_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rfid_tag', 80)->index();
            $table->string('access_status', 20)->index();
            $table->string('denial_reason', 80)->nullable()->index();
            $table->string('device_id', 120)->nullable()->index();
            $table->string('source_ip', 45)->nullable();
            $table->timestamp('scanned_at')->index();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['rfid_tag', 'scanned_at']);
            $table->index(['member_id', 'scanned_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rfid_attendance_logs');
    }
};
