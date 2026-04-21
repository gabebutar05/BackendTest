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
        Schema::create('latest_location', function (Blueprint $table) {

            $table->unsignedBigInteger('truck_id')->primary();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->timestamp('recorded_at');

            $table->index(['latitude', 'longitude'], 'idx_latest_location');

            $table->foreign('truck_id')
                ->references('truck_id')
                ->on('trucks')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('latest_location');
    }
};
