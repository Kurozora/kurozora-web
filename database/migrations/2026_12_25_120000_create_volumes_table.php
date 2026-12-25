<?php

use App\Enums\TvRating;
use App\Enums\VolumeKind;
use App\Models\Manga;
use App\Models\Volume;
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
        Schema::create(Volume::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('manga_id');
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->string('public_id', 16);
            $table->unsignedSmallInteger('number')->nullable();
            $table->string('display_number', 32)->nullable();
            $table->unsignedTinyInteger('kind')->default(VolumeKind::Regular);
            $table->unsignedInteger('sort_index');
            $table->date('released_at')->nullable();
            $table->char('isbn', 13)->nullable();
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->boolean('is_nsfw')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Volume::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['manga_id', 'deleted_at', 'sort_index']);
            $table->index(['manga_id', 'kind', 'number']);
            $table->index('tv_rating_id');

            // Set unique key constraints
            $table->unique(['public_id']);

            // Set foreign key constraints
            $table->foreign('manga_id')
                ->references('id')
                ->on(Manga::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . Volume::TABLE_NAME . ' ADD CONSTRAINT volumes_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
        DB::statement('ALTER TABLE ' . Volume::TABLE_NAME . ' ADD CONSTRAINT volumes_kind_check CHECK (kind IN (' . implode(', ', VolumeKind::getValues()) . '))');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Volume::TABLE_NAME);
    }
};
