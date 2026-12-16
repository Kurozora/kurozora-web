<?php

use App\Enums\Country;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Enums\TvRating;
use App\Models\Game;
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
        Schema::create(Game::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('igdb_id')->unique()->nullable();
            $table->string('igdb_slug')->unique()->nullable();
            $table->string('vndb_id')->unique()->nullable();
            $table->string('slug', 280);
            $table->string('original_title', 280);
            $table->json('synonym_titles')->nullable();
            $table->string('country_id', 2)->default('jp')->nullable();
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('media_type_id')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->json('website_urls')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedMediumInteger('duration')->default(0);
            $table->unsignedMediumInteger('time_to_beat_hastily')->default(0);
            $table->unsignedMediumInteger('time_to_beat_completely')->default(0);
            $table->unsignedTinyInteger('publication_day')->nullable();
            $table->unsignedTinyInteger('publication_season')->nullable();
            $table->boolean('is_nsfw')->default(false);
            $table->string('copyright')->nullable();
            $table->unsignedInteger('rank_total')->default(0);
            $table->integer('edition_count')->default(0);
            $table->integer('view_count')->default(0);
            $table->date('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Game::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['deleted_at', 'tv_rating_id']);
            $table->index('tv_rating_id');
            $table->index('media_type_id');
            $table->index('source_id');
            $table->index('status_id');
            $table->index('country_id');
            $table->index(['deleted_at', 'rank_total']);
            $table->index(['deleted_at', 'view_count']);
            $table->index(['deleted_at', 'published_at']);
            $table->index(['deleted_at', 'publication_season', 'published_at']);
            $table->index('created_at');
            $table->index('updated_at');

            // Set unique key constraints
            $table->unique(['slug']);

            // Set foreign key constraints
            $table->foreign('parent_id')
                ->references('id')
                ->on(Game::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . Game::TABLE_NAME . ' ADD CONSTRAINT games_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
        DB::statement('ALTER TABLE ' . Game::TABLE_NAME . ' ADD CONSTRAINT games_media_type_id_check CHECK (media_type_id IN (' . implode(', ', array_keys(TitleType::names('game'))) . '))');
        DB::statement('ALTER TABLE ' . Game::TABLE_NAME . ' ADD CONSTRAINT games_source_id_check CHECK (source_id BETWEEN ' . Source::Unknown . ' AND ' . Source::Other . ')');
        DB::statement('ALTER TABLE ' . Game::TABLE_NAME . ' ADD CONSTRAINT games_status_id_check CHECK (status_id IN (' . implode(', ', array_keys(Status::names('game'))) . '))');
        DB::statement('ALTER TABLE ' . Game::TABLE_NAME . " ADD CONSTRAINT games_country_id_check CHECK (country_id IN ('" . implode("', '", Country::getValues()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Game::TABLE_NAME);
    }
};
