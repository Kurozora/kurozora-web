<?php

use App\Enums\TvRating;
use App\Models\Theme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create(Theme::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('mal_id')->nullable();
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->string('slug');
            $table->string('original_name');
            $table->string('color')->default('#ffffff');
            $table->string('background_color_1')->default('#353A50');
            $table->string('background_color_2')->default('#454F63');
            $table->string('text_color_1')->default('#EEEEEE');
            $table->string('text_color_2')->default('#AFAFAF');
            $table->boolean('is_nsfw')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Theme::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['deleted_at', 'tv_rating_id']);
            $table->index('tv_rating_id');

            // Set unique key constraints
            $table->unique(['slug']);
            $table->unique(['mal_id']);
        });

        DB::statement('ALTER TABLE ' . Theme::TABLE_NAME . ' ADD CONSTRAINT themes_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Theme::TABLE_NAME);
    }
};
