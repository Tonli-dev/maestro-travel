<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table): void {
            $table->id();
            $table->char('code', 2)->unique();
            $table->string('name');
            $table->string('search_name');
        });

        $names = json_decode(file_get_contents(database_path('countries-hr.json')), true, flags: JSON_THROW_ON_ERROR);
        $countries = [];
        foreach ($names as $code => $name) {
            $countries[] = ['code' => $code, 'name' => $name, 'search_name' => Str::ascii(Str::lower($name))];
        }
        DB::table('countries')->insert($countries);

        Schema::table('hotels', function (Blueprint $table): void {
            $table->foreignId('country_id')->nullable()->constrained()->restrictOnDelete();
            $table->index('country_id');
        });

        Schema::create('country_trip', function (Blueprint $table): void {
            $table->foreignId('country_id')->constrained()->restrictOnDelete();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->primary(['trip_id', 'country_id']);
            $table->index('country_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('country_trip');
        Schema::table('hotels', function (Blueprint $table): void {
            $table->dropForeign(['country_id']);
            $table->dropIndex(['country_id']);
            $table->dropColumn('country_id');
        });
        Schema::dropIfExists('countries');
    }
};
