<?php

use App\Enums\ChapterKind;
use App\Models\Chapter;
use App\Models\Manga;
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
        Schema::create(Chapter::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('manga_id');
            $table->unsignedBigInteger('volume_id')->nullable();
            $table->string('public_id', 16);
            $table->string('madb_id', 16)->nullable();
            $table->unsignedTinyInteger('kind')->default(ChapterKind::Regular);
            $table->unsignedSmallInteger('number')->nullable();
            $table->unsignedMediumInteger('number_total');
            $table->string('original_title', 280)->nullable();
            $table->string('issue')->nullable();
            $table->unsignedSmallInteger('page_start')->nullable();
            $table->unsignedSmallInteger('page_end')->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->unsignedTinyInteger('published_month')->nullable();
            $table->unsignedTinyInteger('published_day')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Chapter::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['manga_id', 'deleted_at', 'number_total']);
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
            $table->foreign('volume_id')
                ->references('id')
                ->on(Volume::TABLE_NAME)
                ->nullOnDelete()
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
        Schema::dropIfExists(Chapter::TABLE_NAME);
    }
};
