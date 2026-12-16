<?php

use App\Enums\TvRating;
use App\Models\Anime;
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
        Schema::create(Season::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('anime_id');
            $table->tinyInteger('tvdb_season')->nullable();
            $table->smallInteger('tvdb_episode_offset')->nullable();
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->string('public_id', 16);
            $table->integer('number');
            $table->boolean('is_nsfw')->default(false);
            $table->integer('view_count')->default(0);
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Season::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['deleted_at', 'tv_rating_id']);
            $table->index('tv_rating_id');

            // Set unique key constraints
            $table->unique(['public_id']);
            $table->unique(['anime_id', 'number']);

            // Set foreign key constraints
            $table->foreign('anime_id')
                ->references('id')
                ->on(Anime::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . Season::TABLE_NAME . ' ADD CONSTRAINT seasons_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Season::TABLE_NAME);
    }
};
