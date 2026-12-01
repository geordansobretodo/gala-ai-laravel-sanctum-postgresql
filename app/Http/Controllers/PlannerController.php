<?php

namespace App\Http\Controllers;

use App\Models\PlannerCatalog;
use App\Models\PlannerOption;
use App\Services\GalaPlannerService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlannerController extends Controller
{
    public function __construct(private GalaPlannerService $plannerService) {}

    public function options()
    {
        $options = PlannerOption::where('valid', true)
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('type');

        return response()->json([
            'provinces' => ($options->get('province') ?? collect())->pluck('value')->values(),
            'places' => ($options->get('place') ?? collect())->pluck('value')->values(),
            'counts' => ($options->get('count') ?? collect())->pluck('value')->values(),
            'genders' => ($options->get('gender') ?? collect())
                ->pluck('value')
                ->values(),
            'themes' => ($options->get('theme') ?? collect())->pluck('value')->values(),
            'paces' => ($options->get('pace') ?? collect())->pluck('value')->values(),
            'budget_ranges' => ($options->get('budget_range') ?? collect())->pluck('value')->values(),
        ]);
    }

    public function catalog(Request $request)
    {
        $data = $request->validate([
            'location' => 'required|string|max:120',
        ]);

        $entry = PlannerCatalog::where('valid', true)
            ->whereRaw('LOWER(location) = ?', [mb_strtolower(trim($data['location']))])
            ->first();

        return response()->json([
            'location' => $data['location'],
            'itinerary' => $entry?->itinerary ?? ['hotels' => [], 'itinerary' => []],
            'recommendations' => $entry?->recommendations ?? [],
        ]);
    }

    public function itinerary(Request $request)
    {
        $data = $request->validate([
            'location' => [
                'required',
                'string',
                'max:120',
                Rule::exists('planner_options', 'value')
                    ->where(fn ($query) => $query->where('type', 'province')->where('valid', true)),
            ],
            'total_days' => 'required|integer|min:1|max:30',
            'place' => [
                'required',
                'string',
                'max:120',
                Rule::exists('planner_options', 'value')
                    ->where(fn ($query) => $query->where('type', 'place')->where('valid', true)),
            ],
            'total_guest' => [
                'required',
                'string',
                'max:60',
                Rule::exists('planner_options', 'value')
                    ->where(fn ($query) => $query->where('type', 'count')->where('valid', true)),
            ],
        ]);

        $preferences = $request->user()?->travel_preferences ?? [];

        $itinerary = $this->plannerService->generateItinerary(
            $data['location'],
            (int) $data['total_days'],
            $data['place'],
            $data['total_guest'],
            is_array($preferences) ? $preferences : []
        );

        return response()->json([
            'status' => 'success',
            'location' => $data['location'],
            'itinerary' => $itinerary,
        ]);
    }

    public function recommendations(Request $request)
    {
        $data = $request->validate([
            'province' => [
                'required',
                'string',
                'max:120',
                Rule::exists('planner_options', 'value')
                    ->where(fn ($query) => $query->where('type', 'province')->where('valid', true)),
            ],
            'place' => [
                'required',
                'string',
                'max:120',
                Rule::exists('planner_options', 'value')
                    ->where(fn ($query) => $query->where('type', 'place')->where('valid', true)),
            ],
            'budget' => 'required|string|max:40',
            'total_guest' => [
                'required',
                'string',
                'max:60',
                Rule::exists('planner_options', 'value')
                    ->where(fn ($query) => $query->where('type', 'count')->where('valid', true)),
            ],
        ]);

        $preferences = $request->user()?->travel_preferences ?? [];

        $results = $this->plannerService->getRecommendations(
            $data['province'],
            $data['place'],
            $data['budget'],
            $data['total_guest'],
            is_array($preferences) ? $preferences : []
        );

        return response()->json([
            'status' => 'success',
            'data' => $results,
        ]);
    }
}
