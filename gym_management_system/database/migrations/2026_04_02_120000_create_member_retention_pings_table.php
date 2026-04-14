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
        Schema::create('member_retention_pings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('delivery_channel', 20)->default('email')->index();
            $table->string('status', 20)->default('sent')->index();
            $table->unsignedSmallInteger('days_inactive')->default(0);
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->string('subject', 180);
            $table->text('message');
            $table->timestamp('sent_at')->nullable()->index();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'sent_at']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_retention_pings');
    }
};
