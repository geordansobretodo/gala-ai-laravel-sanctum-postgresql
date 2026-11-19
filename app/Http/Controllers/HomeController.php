<?php

namespace App\Http\Controllers;

use App\Models\CarouselImage;
use App\Models\TrendingPlace;

class HomeController extends Controller
{
    public function trendingPlaces()
    {
        $places = TrendingPlace::where('valid', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (TrendingPlace $place) => [
                'id' => (string) $place->id,
                'trend_place_name' => $place->trend_place_name,
                'trend_place_address' => $place->trend_place_address,
                'description' => $place->description,
                'rating' => $place->rating,
                'image' => ['uri' => $place->image_url],
                'image_url' => $place->image_url,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => $places,
        ]);
    }

    public function carouselSlides()
    {
        $slides = CarouselImage::where('valid', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (CarouselImage $slide) => [
                'id' => (string) $slide->id,
                'title' => $slide->title,
                'subtitle' => $slide->subtitle,
                'description' => $slide->description,
                'image' => ['uri' => $slide->image_url],
                'image_url' => $slide->image_url,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => $slides,
        ]);
    }
}
