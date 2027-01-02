<?php

use App\Enums\VolumeKind;
use App\Models\Manga;
use App\Models\MangaEdition;
use App\Models\Volume;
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
        Schema::create(Volume::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('manga_id');
            $table->unsignedBigInteger('manga_edition_id');
            $table->string('public_id', 16);
            $table->string('madb_id', 16)->nullable();
            $table->char('isbn', 13)->nullable();
            $table->string('jpno', 16)->nullable();
            $table->unsignedTinyInteger('kind')->default(VolumeKind::Regular);
            $table->unsignedSmallInteger('number')->nullable();
            $table->unsignedMediumInteger('number_total')->default(0);
            $table->string('label', 100)->nullable();
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->unsignedMediumInteger('price')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->unsignedTinyInteger('published_month')->nullable();
            $table->unsignedTinyInteger('published_day')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Volume::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['manga_edition_id', 'deleted_at', 'number_total']);
            $table->index('isbn');
            $table->index('jpno');
            $table->index(['published_year', 'published_month', 'published_day']);

            // Set unique key constraints
            $table->unique(['public_id']);
            $table->unique(['madb_id']);

            // Set foreign key constraints
            $table->foreign('manga_id')
                ->references('id')
                ->on(Manga::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('manga_edition_id')
                ->references('id')
                ->on(MangaEdition::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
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
