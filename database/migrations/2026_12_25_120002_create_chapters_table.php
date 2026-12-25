<?php

use App\Enums\ChapterKind;
use App\Enums\TvRating;
use App\Models\Chapter;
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
        Schema::create(Chapter::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('manga_id');
            $table->unsignedBigInteger('volume_id')->nullable();
            $table->unsignedBigInteger('tv_rating_id')->nullable();
            $table->string('public_id', 16);
            $table->decimal('number', 8, 2)->nullable();
            $table->string('display_number', 32)->nullable();
            $table->unsignedTinyInteger('kind')->default(ChapterKind::Regular);
            $table->unsignedInteger('sort_index');
            $table->date('published_at')->nullable();
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->boolean('is_nsfw')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Chapter::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['manga_id', 'deleted_at', 'sort_index']);
            $table->index(['manga_id', 'number']);
            $table->index('volume_id');
            $table->index('tv_rating_id');

            // Set unique key constraints
            $table->unique(['public_id']);

            // Set foreign key constraints
            $table->foreign('manga_id')
                ->references('id')
                ->on(Manga::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('volume_id')
                ->references('id')
                ->on(Volume::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . Chapter::TABLE_NAME . ' ADD CONSTRAINT chapters_tv_rating_id_check CHECK (tv_rating_id BETWEEN ' . TvRating::NotRated . ' AND ' . TvRating::R18 . ')');
        DB::statement('ALTER TABLE ' . Chapter::TABLE_NAME . ' ADD CONSTRAINT chapters_kind_check CHECK (kind IN (' . implode(', ', ChapterKind::getValues()) . '))');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Chapter::TABLE_NAME);
    }
};
