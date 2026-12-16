<?php

use App\Enums\TvRating;
use App\Models\Country;
use App\Models\Manga;
use App\Models\MediaType;
use App\Models\Source;
use App\Models\Status;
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
        Schema::create(Manga::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('anidb_id')->unique()->nullable();
            $table->unsignedInteger('anilist_id')->unique()->nullable();
            $table->string('animeplanet_id')->nullable();
            $table->unsignedInteger('anisearch_id')->nullable();
            $table->unsignedInteger('kitsu_id')->unique()->nullable();
            $table->unsignedInteger('mal_id')->unique()->nullable();
            $table->string('slug', 280);
            $table->string('original_title', 280);
            $table->json('synonym_titles')->nullable();
            $table->json('external_urls')->nullable();
            $table->string('copyright')->nullable();
            $table->unsignedMediumInteger('duration')->default(0);
            $table->time('publication_time')->nullable();
            $table->unsignedTinyInteger('publication_day')->nullable();
            $table->unsignedTinyInteger('publication_season')->nullable();
            $table->boolean('is_nsfw')->default(false);
            $table->string('country_id', 2)->default('jp')->nullable();
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->unsignedBigInteger('media_type_id')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->unsignedInteger('rank_total')->default(0);
            $table->integer('volume_count')->default(0);
            $table->integer('chapter_count')->default(0);
            $table->integer('page_count')->default(0);
            $table->integer('view_count')->default(0);
            $table->date('started_at')->nullable();
            $table->date('ended_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Manga::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['deleted_at', 'tv_rating_id']);
            $table->index('tv_rating_id');
            $table->index(['deleted_at', 'rank_total']);
            $table->index(['deleted_at', 'view_count']);
            $table->index(['deleted_at', 'started_at']);
            $table->index(['deleted_at', 'ended_at']);
            $table->index(['deleted_at', 'publication_season', 'started_at']);
            $table->index('created_at');
            $table->index('updated_at');

            // Set unique key constraints
            $table->unique(['slug']);

            // Set foreign key constraints
            $table->foreign('country_id')
                ->references('code')
                ->on(Country::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('media_type_id')
                ->references('id')
                ->on(MediaType::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('source_id')
                ->references('id')
                ->on(Source::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('status_id')
                ->references('id')
                ->on(Status::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . Manga::TABLE_NAME . ' ADD CONSTRAINT mangas_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Manga::TABLE_NAME);
    }
};
