<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $genderOptions = ['Male', 'Female', 'Non-binary'];

    public function up(): void
    {
        DB::table('planner_options')
            ->where('type', 'gender')
            ->whereNotIn('value', $this->genderOptions)
            ->update(['valid' => false, 'updated_at' => now()]);

        foreach ($this->genderOptions as $index => $value) {
            DB::table('planner_options')->updateOrInsert(
                ['type' => 'gender', 'value' => $value],
                [
                    'sort_order' => $index + 1,
                    'valid' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('planner_options')
            ->where('type', 'gender')
            ->whereIn('value', $this->genderOptions)
            ->delete();

        DB::table('planner_options')
            ->where('type', 'gender')
            ->update(['valid' => true, 'updated_at' => now()]);
    }
};
