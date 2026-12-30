<?php

use App\Enums\EpisodeFillerKind;
use App\Enums\TvRating;
use App\Models\Episode;
use App\Models\Season;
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
        Schema::create(Episode::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('next_episode_id')->nullable();
            $table->unsignedBigInteger('previous_episode_id')->nullable();
            $table->unsignedBigInteger('season_id');
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->string('public_id', 16);
            $table->unsignedInteger('number');
            $table->unsignedInteger('number_total');
            $table->unsignedMediumInteger('duration')->default(0);
            $table->unsignedMediumInteger('opening_start')->nullable();
            $table->unsignedMediumInteger('opening_end')->nullable();
            $table->unsignedMediumInteger('ending_start')->nullable();
            $table->unsignedMediumInteger('ending_end')->nullable();
            $table->unsignedMediumInteger('recap_start')->nullable();
            $table->unsignedMediumInteger('recap_end')->nullable();
            $table->unsignedTinyInteger('filler_kind')->default(EpisodeFillerKind::MangaCanon);
            $table->boolean('is_nsfw')->default(false);
            $table->boolean('is_special')->default(false);
            $table->boolean('is_premiere')->default(false);
            $table->boolean('is_finale')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->unsignedInteger('rank_total')->default(0);
            $table->integer('view_count')->default(0);
            $table->integer('watch_count')->default(0);
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Episode::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['season_id', 'deleted_at', 'tv_rating_id', 'started_at', 'id']);
            $table->index(['deleted_at', 'tv_rating_id', 'started_at']);
            $table->index('tv_rating_id');
            $table->index(['deleted_at', 'rank_total']);
            $table->index(['started_at', 'ended_at']);
            $table->index(['ended_at', 'started_at']);
            $table->index('created_at');
            $table->index('updated_at');

            // Set unique key constraints
            $table->unique(['public_id']);
            $table->unique(['season_id', 'number']);

            // Set foreign key constraints
            $table->foreign('next_episode_id')
                ->references('id')
                ->on(Episode::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('previous_episode_id')
                ->references('id')
                ->on(Episode::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('season_id')
                ->references('id')
                ->on(Season::TABLE_NAME)
                ->onDelete('cascade');
        });

        DB::statement('ALTER TABLE ' . Episode::TABLE_NAME . ' ADD CONSTRAINT episodes_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Episode::TABLE_NAME);
    }
};
