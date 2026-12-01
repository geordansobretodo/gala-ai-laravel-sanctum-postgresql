<?php

namespace Database\Seeders;

use App\Models\CarouselImage;
use App\Models\PlannerCatalog;
use App\Models\PlannerOption;
use App\Models\TrendingPlace;
use Illuminate\Database\Seeder;

class GalaSeeder extends Seeder
{
    public function run(): void
    {
        if (CarouselImage::count() === 0) {
            CarouselImage::insert([
                [
                    'title' => 'Explore The Philippines',
                    'subtitle' => "Let's Travel With GALA.ai",
                    'description' => 'AI-powered travel planning tailored to your budget, schedule, and travel companions.',
                    'image_path' => 'images/gala/carousel-1.jpg',
                    'sort_order' => 1,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Explore More, Stress Less',
                    'subtitle' => 'Discover Hidden Gems',
                    'description' => 'Generate day-by-day itineraries, hotel picks, and curated local spots in seconds.',
                    'image_path' => 'images/gala/carousel-2.jpg',
                    'sort_order' => 2,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Smart Trip Scheduling',
                    'subtitle' => 'Save Places To Your Calendar',
                    'description' => 'Keep all your planned destinations organized in one personal travel calendar.',
                    'image_path' => 'images/gala/carousel-3.jpg',
                    'sort_order' => 3,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (TrendingPlace::count() === 0) {
            TrendingPlace::insert([
                [
                    'trend_place_name' => 'Boracay Island',
                    'trend_place_address' => 'Malay, Aklan',
                    'description' => 'World-famous powdery white sand beaches, vibrant sunsets, and water activities.',
                    'photo_path' => 'images/gala/boracay.png',
                    'rating' => 5,
                    'sort_order' => 1,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'trend_place_name' => 'Siargao',
                    'trend_place_address' => 'Surigao del Norte',
                    'description' => 'The surfing capital of the Philippines with palm-lined roads, lagoons, and island hopping.',
                    'photo_path' => 'images/gala/siargao.png',
                    'rating' => 5,
                    'sort_order' => 2,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'trend_place_name' => 'Puerto Princesa',
                    'trend_place_address' => 'Palawan',
                    'description' => 'Home to the UNESCO Underground River, Honda Bay islands, and lush limestone cliffs.',
                    'photo_path' => 'images/gala/puerto_princesa.png',
                    'rating' => 5,
                    'sort_order' => 3,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'trend_place_name' => 'Baguio City',
                    'trend_place_address' => 'Benguet',
                    'description' => 'Cool pine-scented mountain air, Burnham Park, Session Road, and local strawberry farms.',
                    'photo_path' => 'images/gala/baguio.png',
                    'rating' => 5,
                    'sort_order' => 4,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'trend_place_name' => 'Cebu City',
                    'trend_place_address' => 'Cebu',
                    'description' => 'Historic heritage sites, mountain viewpoints, lechon culinary spots, and nearby diving.',
                    'photo_path' => 'images/gala/cebu_city.png',
                    'rating' => 5,
                    'sort_order' => 5,
                    'valid' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $options = [
            'province' => [
                'Metro Manila', 'Aklan (Boracay)', 'Benguet (Baguio)', 'Cebu',
                'Palawan', 'Surigao del Norte (Siargao)', 'Bohol', 'Batangas',
                'Cavite', 'Ilocos Norte', 'Ilocos Sur', 'La Union', 'Albay', 'Zambales',
            ],
            'count' => ['Solo', 'Couple', 'Family', 'Friends'],
            'place' => [
                'Tourist Attraction', 'Beach & Resort', 'Hotel & Staycation',
                'Restaurant & Cafe', 'Park & Nature', 'Museum & Heritage', 'Shopping & Nightlife',
            ],
            'gender' => ['Male', 'Female', 'Non-binary'],
            'theme' => [
                'Adventure & Outdoor',
                'Beach & Island Hopping',
                'Culture & Heritage',
                'Food & Culinary',
                'Nature & Eco-Tourism',
                'Relaxation & Wellness',
                'Photography & Scenic',
                'Shopping & Nightlife',
                'Family-Friendly Fun',
                'Staycation & Luxury',
            ],
            'pace' => [
                'Relaxed (1-2 spots/day)',
                'Balanced (3-4 spots/day)',
                'Packed (5+ spots/day)',
            ],
            'budget_range' => [
                'Budget (Under PHP 5,000)',
                'Mid-Range (PHP 5,000 - 15,000)',
                'Comfort (PHP 15,000 - 30,000)',
                'Luxury (PHP 30,000+)',
            ],
        ];

        foreach ($options as $type => $values) {
            foreach ($values as $index => $value) {
                PlannerOption::firstOrCreate(
                    ['type' => $type, 'value' => $value],
                    ['sort_order' => $index + 1, 'valid' => true]
                );
            }
        }

        PlannerCatalog::firstOrCreate(
            ['location' => 'Palawan'],
            [
                'valid' => true,
                'itinerary' => [
                    'hotels' => [
                        [
                            'hotel_name' => 'Hue Hotels and Resorts Puerto Princesa',
                            'hotel_address' => 'Km. 3 Puerto Princesa North Road, Palawan',
                            'price_per_night' => 'PHP 3,800',
                            'rating' => '4.5',
                            'description' => 'Modern boutique hotel with rooftop pool, central access to city dining, and airport transfers.',
                        ],
                        [
                            'hotel_name' => 'Astoria Palawan',
                            'hotel_address' => 'San Rafael, Puerto Princesa, Palawan',
                            'price_per_night' => 'PHP 6,200',
                            'rating' => '4.7',
                            'description' => 'Eco-friendly beachfront resort featuring a waterpark and spacious suites for families and groups.',
                        ],
                    ],
                    'itinerary' => [
                        'day_1' => [
                            'places_to_visit' => [
                                [
                                    'place_name' => 'Puerto Princesa Subterranean River National Park',
                                    'place_details' => 'Guided paddleboat tour through the 8.2 km navigable underground river cave system.',
                                    'ticket_pricing' => 'PHP 500 - 2,000',
                                    'rating' => '4.9',
                                    'best_time_to_visit' => '8:00 AM - 11:00 AM',
                                    'time_to_travel' => '1 hr 45 mins from city proper',
                                ],
                                [
                                    'place_name' => 'Sabang Beach',
                                    'place_details' => 'Scenic coastal strip near the Underground River jump-off point with seaside lunch spots.',
                                    'ticket_pricing' => 'Free',
                                    'rating' => '4.6',
                                    'best_time_to_visit' => '12:00 PM - 2:30 PM',
                                    'time_to_travel' => '5 mins from Sabang Wharf',
                                ],
                            ],
                        ],
                        'day_2' => [
                            'places_to_visit' => [
                                [
                                    'place_name' => 'Honda Bay Island Hopping',
                                    'place_details' => 'Visit Starfish Island, Luli Island, and Cowrie Island for snorkeling and clear-water swimming.',
                                    'ticket_pricing' => 'PHP 1,500',
                                    'rating' => '4.7',
                                    'best_time_to_visit' => '7:30 AM - 3:00 PM',
                                    'time_to_travel' => '30 mins from city proper',
                                ],
                            ],
                        ],
                    ],
                ],
                'recommendations' => [
                    [
                        'name' => "Baker's Hill",
                        'lat' => 9.7967,
                        'lng' => 118.7429,
                        'address' => 'Mitra Road, Sta. Monica, Puerto Princesa, Palawan',
                        'type' => 'Tourist Attraction',
                        'location' => 'Sta. Monica, Puerto Princesa',
                        'description' => 'Hilltop bakery and themed garden park known for hopia pastries and panoramic views.',
                    ],
                    [
                        'name' => 'Kalui Seafood Restaurant',
                        'lat' => 9.7422,
                        'lng' => 118.7445,
                        'address' => '369 Rizal Avenue, Puerto Princesa, Palawan',
                        'type' => 'Restaurant & Cafe',
                        'location' => 'Rizal Avenue, Puerto Princesa',
                        'description' => 'Beloved native-style seafood restaurant featuring fresh catch of the day and local art.',
                    ],
                    [
                        'name' => "Mitra's Ranch",
                        'lat' => 9.7981,
                        'lng' => 118.7418,
                        'address' => 'Sta. Monica Heights, Puerto Princesa, Palawan',
                        'type' => 'Park & Nature',
                        'location' => 'Sta. Monica Heights, Puerto Princesa',
                        'description' => 'Open-air hilltop ranch offering sweeping views of Honda Bay and picnic grounds.',
                    ],
                ],
            ]
        );
    }
}
