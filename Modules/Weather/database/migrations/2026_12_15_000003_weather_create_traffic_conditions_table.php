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
        Schema::create('traffic_conditions', function (Blueprint $table) {
            $table->id();
            $table->string('route_hash', 64);
            $table->enum('overall_status', ['lancar', 'sedang', 'padat'])->default('lancar');
            $table->boolean('congestion_alert')->default(false);
            $table->json('segments');
            $table->string('provider');
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();

            $table->index(['route_hash', 'recorded_at'], 'traffic_conditions_route_recorded_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('traffic_conditions');
    }
};
