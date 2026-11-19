<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planner_options', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('trending_places', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('planner_catalog', function (Blueprint $table) {
            $table->id();
            $table->string('location')->unique();
            $table->json('itinerary')->nullable();
            $table->json('recommendations')->nullable();
            $table->boolean('valid')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planner_catalog');

        Schema::table('trending_places', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });

        Schema::table('planner_options', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
