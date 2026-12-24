<?php

use App\Models\Achievement;
use App\Models\AchievementTrackable;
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
        Schema::create(AchievementTrackable::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('achievement_id');
            $table->string('trackable_type');
            $table->unsignedBigInteger('trackable_id');
            $table->timestamps();
        });

        Schema::table(AchievementTrackable::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->unique(['achievement_id', 'trackable_type', 'trackable_id'], 'achievement_trackables_achievement_trackable_unique');
            $table->index(['trackable_type', 'trackable_id'], 'achievement_trackables_trackable_index');

            // Set foreign key constraints
            $table->foreign('achievement_id')
                ->references('id')
                ->on(Achievement::TABLE_NAME)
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
        Schema::dropIfExists(AchievementTrackable::TABLE_NAME);
    }
};
