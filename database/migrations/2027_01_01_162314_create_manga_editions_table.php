<?php

use App\Models\Manga;
use App\Models\MangaEdition;
use App\Models\Studio;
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
        Schema::create(MangaEdition::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('manga_id');
            $table->unsignedBigInteger('studio_id')->nullable();
            $table->string('madb_id', 16)->nullable();
            $table->string('language_id', 2)->default('ja');
            $table->string('name')->nullable();
            $table->unsignedSmallInteger('volume_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MangaEdition::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['manga_id', 'deleted_at', 'volume_count']);
            $table->index('created_at');

            // Set unique key constraints
            $table->unique(['madb_id']);

            // Set foreign key constraints
            $table->foreign('manga_id')
                ->references('id')
                ->on(Manga::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('studio_id')
                ->references('id')
                ->on(Studio::TABLE_NAME)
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
        Schema::dropIfExists(MangaEdition::TABLE_NAME);
    }
};
