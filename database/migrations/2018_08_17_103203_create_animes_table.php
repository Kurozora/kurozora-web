<?php

use App\Enums\Country;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Models\Anime;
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
        Schema::create(Anime::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('anidb_id')->unique()->nullable();
            $table->unsignedInteger('anilist_id')->unique()->nullable();
            $table->string('animeplanet_slug', 280)->nullable();
            $table->unsignedInteger('animeplanet_id')->unique()->nullable();
            $table->unsignedInteger('anisearch_id')->nullable();
            $table->string('filler_id')->nullable();
            $table->string('imdb_id')->nullable();
            $table->unsignedInteger('kitsu_id')->unique()->nullable();
            $table->unsignedInteger('livechart_id')->nullable();
            $table->unsignedInteger('mal_id')->unique()->nullable();
            $table->string('notify_id')->unique()->nullable();
            $table->unsignedInteger('syoboi_id')->nullable();
            $table->unsignedInteger('trakt_id')->nullable();
            $table->unsignedInteger('tvdb_id')->nullable();
            $table->string('slug', 280);
            $table->string('original_title', 280);
            $table->json('synonym_titles')->nullable();
            $table->json('external_urls')->nullable();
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

        Schema::table(Anime::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['deleted_at', 'imdb_id']);
            $table->index(['deleted_at', 'tvdb_id']);
            $table->index(['deleted_at', 'tv_rating_id']);
            $table->index('tv_rating_id');
            $table->index('media_type_id');
            $table->index('source_id');
            $table->index('status_id');
            $table->index('country_id');
            $table->index(['deleted_at', 'air_season']);
            $table->index(['deleted_at', 'rank_total']);
            $table->index(['deleted_at', 'view_count']);
            $table->index(['deleted_at', 'started_at']);
            $table->index(['deleted_at', 'ended_at']);
            $table->index('created_at');
            $table->index('updated_at');

            // Set unique key constraints
            $table->unique(['slug']);
        });

        DB::statement('ALTER TABLE ' . Anime::TABLE_NAME . ' ADD CONSTRAINT animes_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
        DB::statement('ALTER TABLE ' . Anime::TABLE_NAME . ' ADD CONSTRAINT animes_media_type_id_check CHECK (media_type_id IN (' . implode(', ', array_keys(TitleType::names('anime'))) . '))');
        DB::statement('ALTER TABLE ' . Anime::TABLE_NAME . ' ADD CONSTRAINT animes_source_id_check CHECK (source_id BETWEEN ' . Source::Unknown . ' AND ' . Source::Other . ')');
        DB::statement('ALTER TABLE ' . Anime::TABLE_NAME . ' ADD CONSTRAINT animes_status_id_check CHECK (status_id IN (' . implode(', ', array_keys(Status::names('anime'))) . '))');
        DB::statement('ALTER TABLE ' . Anime::TABLE_NAME . " ADD CONSTRAINT animes_country_id_check CHECK (country_id IN ('" . implode("', '", Country::getValues()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Anime::TABLE_NAME);
    }
};
