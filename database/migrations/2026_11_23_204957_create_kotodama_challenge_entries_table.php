<?php

use App\Models\Minigames\Kotodama\ChallengeEntry;
use App\Models\Minigames\Kotodama\Game;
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
        Schema::create(ChallengeEntry::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('challenge_id');
            $table->unsignedBigInteger('game_id');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['challenge_id', 'game_id']);
        });

        Schema::table(ChallengeEntry::TABLE_NAME, function (Blueprint $table) {
            // Set foreign key constraints
            $table->foreign('challenge_id')
                ->references('id')
                ->on(Game::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('game_id')
                ->references('id')
                ->on(Game::TABLE_NAME)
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
        Schema::dropIfExists(ChallengeEntry::TABLE_NAME);
    }
};
