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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('guest_name');
            $table->string('email');
            $table->string('phone');
            $table->foreignId('room_category_id')->constrained('room_categories')->onDelete('cascade');
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedInteger('nights');
            $table->unsignedInteger('base_price_total');
            $table->unsignedInteger('final_price_total');
            $table->string('reference')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
