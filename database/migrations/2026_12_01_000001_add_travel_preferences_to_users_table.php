<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $preferenceOptions = [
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

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('travel_preferences')->nullable()->after('avatar_path');
            $table->timestamp('preferences_completed_at')->nullable()->after('travel_preferences');
        });

        DB::table('users')
            ->whereNull('preferences_completed_at')
            ->update(['preferences_completed_at' => now()]);

        foreach ($this->preferenceOptions as $type => $values) {
            foreach ($values as $index => $value) {
                DB::table('planner_options')->updateOrInsert(
                    ['type' => $type, 'value' => $value],
                    [
                        'sort_order' => $index + 1,
                        'valid' => true,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        foreach ($this->preferenceOptions as $type => $values) {
            DB::table('planner_options')
                ->where('type', $type)
                ->whereIn('value', $values)
                ->delete();
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'travel_preferences',
                'preferences_completed_at',
            ]);
        });
    }
};
