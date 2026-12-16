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
        Schema::create('weather_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('weather_log_id')->nullable()->constrained('weather_logs')->nullOnDelete();
            $table->enum('severity', ['normal', 'moderate', 'severe']);
            $table->string('alert_type');
            $table->string('title');
            $table->text('message');
            $table->string('voice_text');
            $table->decimal('lat_rounded', 7, 4);
            $table->decimal('lng_rounded', 7, 4);
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('triggered_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'severity', 'triggered_at'], 'weather_alerts_dedup_idx');
            $table->index(['user_id', 'is_read', 'triggered_at'], 'weather_alerts_user_read_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weather_alerts');
    }
};
