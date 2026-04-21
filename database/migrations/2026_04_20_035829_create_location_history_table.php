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
        Schema::create('location_history', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('truck_id');

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->string('address')->nullable();

            $table->timestamp('recorded_at')->index();

            // index penting untuk latest lookup
            $table->index(['truck_id', 'recorded_at'], 'idx_truck_latest');

            // optional spatial filter support
            $table->index(['latitude', 'longitude'], 'idx_location');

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
        Schema::dropIfExists('location_history');
    }
};
