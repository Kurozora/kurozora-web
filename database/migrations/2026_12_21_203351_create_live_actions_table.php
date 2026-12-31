<?php

use App\Enums\Country;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Models\LiveAction;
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
        Schema::create(LiveAction::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('imdb_id')->unique()->nullable();
            $table->unsignedInteger('tmdb_movie_id')->unique()->nullable();
            $table->unsignedInteger('tmdb_tv_id')->unique()->nullable();
            $table->string('wikidata_id')->unique()->nullable();
            $table->string('slug', 280);
            $table->string('original_title', 280);
            $table->json('synonym_titles')->nullable();
            $table->json('website_urls')->nullable();
            $table->string('country_id', 2)->default('jp')->nullable();
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->unsignedBigInteger('media_type_id')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedMediumInteger('duration')->default(0);
            $table->time('air_time')->nullable();
            $table->unsignedTinyInteger('air_day')->nullable();
            $table->unsignedTinyInteger('air_season')->nullable();
            $table->boolean('is_nsfw')->default(false);
            $table->string('copyright')->nullable();
            $table->unsignedInteger('rank_total')->default(0);
            $table->integer('episode_count')->default(0);
            $table->integer('season_count')->default(0);
            $table->integer('view_count')->default(0);
            $table->date('started_at')->nullable();
            $table->date('ended_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(LiveAction::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('deleted_at');
            $table->index('started_at');
            $table->index('status_id');
            $table->index('tv_rating_id');

            // Set unique key constraints
            $table->unique('slug');
        });

        DB::statement('ALTER TABLE ' . LiveAction::TABLE_NAME . ' ADD CONSTRAINT live_actions_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
        DB::statement('ALTER TABLE ' . LiveAction::TABLE_NAME . ' ADD CONSTRAINT live_actions_media_type_id_check CHECK (media_type_id IN (' . implode(', ', array_keys(TitleType::names('live-action'))) . '))');
        DB::statement('ALTER TABLE ' . LiveAction::TABLE_NAME . ' ADD CONSTRAINT live_actions_source_id_check CHECK (source_id BETWEEN ' . Source::Unknown . ' AND ' . Source::Other . ')');
        DB::statement('ALTER TABLE ' . LiveAction::TABLE_NAME . ' ADD CONSTRAINT live_actions_status_id_check CHECK (status_id IN (' . implode(', ', array_keys(Status::names('live-action'))) . '))');
        DB::statement('ALTER TABLE ' . LiveAction::TABLE_NAME . " ADD CONSTRAINT live_actions_country_id_check CHECK (country_id IN ('" . implode("', '", Country::getValues()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(LiveAction::TABLE_NAME);
    }
};
