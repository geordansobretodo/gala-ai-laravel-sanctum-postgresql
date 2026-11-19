<?php

namespace App\Http\Controllers;

use App\Models\SavedPlace;
use Illuminate\Http\Request;

class SavedPlaceController extends Controller
{
    public function index(Request $request)
    {
        $places = $request->user()
            ->savedPlaces()
            ->orderBy('visit_date')
            ->get()
            ->map(fn (SavedPlace $place) => [
                'id' => $place->id,
                'title' => $place->name,
                'start' => $place->visit_date?->format('Y-m-d'),
                'type' => $place->type,
                'location' => $place->location,
                'description' => $place->description,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => $places,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:80',
            'location' => 'required|string|max:255',
            'description' => 'required|string',
            'date' => 'required|date',
        ]);

        $saved = $request->user()->savedPlaces()->create([
            'name' => $data['name'],
            'type' => $data['type'],
            'location' => $data['location'],
            'description' => $data['description'],
            'visit_date' => $data['date'],
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $saved->id,
                'title' => $saved->name,
                'start' => $saved->visit_date?->format('Y-m-d'),
                'type' => $saved->type,
                'location' => $saved->location,
                'description' => $saved->description,
            ],
        ], 201);
    }

    public function destroy(Request $request, SavedPlace $savedPlace)
    {
        if ($savedPlace->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $savedPlace->delete();

        return response()->json(['status' => 'success']);
    }
}
