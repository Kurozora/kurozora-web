<?php

use App\Enums\RatingCategory;
use App\Models\MediaRating;
use App\Models\RatingCategoryScore;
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
        Schema::create(RatingCategoryScore::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rating_id');
            $table->unsignedBigInteger('rating_category_id');
            $table->double('score')->default(0);
            $table->text('review')->nullable();
            $table->timestamps();
        });

        Schema::table(RatingCategoryScore::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['rating_id', 'rating_category_id']);

            // Set foreign key constraints
            $table->foreign('rating_id')
                ->references('id')
                ->on(MediaRating::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . RatingCategoryScore::TABLE_NAME . ' ADD CONSTRAINT rating_category_scores_rating_category_id_check CHECK (rating_category_id BETWEEN ' . RatingCategory::AnimeStory . ' AND ' . RatingCategory::GameEnjoyment . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(RatingCategoryScore::TABLE_NAME);
    }
};
