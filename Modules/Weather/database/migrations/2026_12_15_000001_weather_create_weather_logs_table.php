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
        Schema::create('weather_logs', function (Blueprint $table) {
            $table->id();
            $table->decimal('lat_rounded', 7, 4);
            $table->decimal('lng_rounded', 7, 4);
            $table->float('temperature');
            $table->unsignedTinyInteger('humidity');
            $table->float('wind_speed');
            $table->float('rainfall')->default(0);
            $table->unsignedSmallInteger('weather_code')->nullable();
            $table->string('condition');
            $table->string('condition_label');
            $table->boolean('is_rain')->default(false);
            $table->enum('severity', ['normal', 'moderate', 'severe'])->default('normal');
            $table->string('provider');
            $table->timestamp('observed_at')->useCurrent();
            $table->timestamps();

            $table->index(['lat_rounded', 'lng_rounded', 'observed_at'], 'weather_logs_location_observed_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weather_logs');
    }
};
