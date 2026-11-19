<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
            $table->string('sex', 20)->nullable()->after('email');
            $table->string('gender', 50)->nullable()->after('sex');
            $table->date('birthdate')->nullable()->after('gender');
            $table->string('phone', 25)->nullable()->after('birthdate');
            $table->string('address')->nullable()->after('phone');
            $table->string('account_status', 30)->default('Active')->after('address');
            $table->string('avatar_path')->nullable()->after('account_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'sex',
                'gender',
                'birthdate',
                'phone',
                'address',
                'account_status',
                'avatar_path',
            ]);
        });
    }
};
