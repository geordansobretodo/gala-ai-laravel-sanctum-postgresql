<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trending_places', function (Blueprint $table) {
            $table->id();
            $table->string('trend_place_name');
            $table->string('trend_place_address');
            $table->text('description');
            $table->string('photo_path');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('valid')->default(true);
            $table->timestamps();
        });

        Schema::create('carousel_images', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle');
            $table->text('description')->nullable();
            $table->string('image_path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('valid')->default(true);
            $table->timestamps();
        });

        Schema::create('planner_options', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index(); // province, place, count, budget, filter
            $table->string('value');
            $table->boolean('valid')->default(true);
            $table->timestamps();
        });

        Schema::create('saved_places', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 80);
            $table->string('location');
            $table->text('description');
            $table->date('visit_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_places');
        Schema::dropIfExists('planner_options');
        Schema::dropIfExists('carousel_images');
        Schema::dropIfExists('trending_places');
    }
};
