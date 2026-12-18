<?php

use App\Models\Person;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        Schema::create(Person::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('anidb_id')->nullable();
            $table->unsignedInteger('anison_id')->nullable();
            $table->unsignedInteger('bgmtv_id')->nullable();
            $table->unsignedInteger('discogs_id')->nullable();
            $table->unsignedInteger('egs_id')->nullable();
            $table->string('imdb_id')->nullable();
            $table->unsignedInteger('mal_id')->unique()->nullable();
            $table->string('mbrainz_id')->nullable();
            $table->unsignedInteger('mobygames_id')->nullable();
            $table->unsignedInteger('vgmdb_id')->nullable();
            $table->string('vndb_id')->unique()->nullable();
            $table->unsignedInteger('wikidata_id')->nullable();
            $table->string('slug');
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('family_name')->nullable();
            $table->string('given_name')->nullable();
            $table->json('alternative_names')->nullable();
            $table->text('about')->nullable();
            $table->string('short_description')->nullable();
            $table->unsignedTinyInteger('astrological_sign')->nullable();
            $table->json('website_urls')->nullable();
            $table->json('social_urls')->nullable();
            $table->json('external_urls')->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->unsignedTinyInteger('birth_month')->nullable();
            $table->unsignedTinyInteger('birth_day')->nullable();
            $table->string('birth_place')->nullable();
            $table->unsignedSmallInteger('deceased_year')->nullable();
            $table->unsignedTinyInteger('deceased_month')->nullable();
            $table->unsignedTinyInteger('deceased_day')->nullable();
            $table->unsignedInteger('rank_total')->default(0);
            $table->integer('view_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Person::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['deleted_at', 'rank_total']);
            $table->index(['deleted_at', 'birth_month', 'birth_day']);
            $table->index(['anidb_id']);
            $table->index(['anison_id']);
            $table->index(['bgmtv_id']);
            $table->index(['discogs_id']);
            $table->index(['egs_id']);
            $table->index(['imdb_id']);
            $table->index(['mbrainz_id']);
            $table->index(['mobygames_id']);
            $table->index(['vgmdb_id']);
            $table->index(['wikidata_id']);

            // Set unique key constraints
            $table->unique(['slug']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Person::TABLE_NAME);
    }
};
