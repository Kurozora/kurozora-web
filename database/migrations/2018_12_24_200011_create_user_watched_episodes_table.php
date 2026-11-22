<?php

use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Enums\WatchState;
use App\Models\Episode;
use App\Models\User;
use App\Models\UserWatchedEpisode;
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
        Schema::create(UserWatchedEpisode::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('episode_id');
            $table->unsignedTinyInteger('rewatch_count')->default(0);
            $table->unsignedTinyInteger('state')->default(WatchState::Watching);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('position')->nullable();
            $table->unsignedBigInteger('provider_id')->nullable();
            $table->string('watched_from_url', 512)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('date_precision')->default(ViewingDatePrecision::Exact);
            $table->unsignedTinyInteger('source')->default(ViewingSource::Unknown);
            $table->char('batch_id', 26)->nullable();
            $table->timestamps();
        });

        Schema::table(UserWatchedEpisode::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['user_id', 'created_at', 'episode_id']);
            $table->index(['user_id', 'completed_at']);
            $table->index(['episode_id', 'user_id']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('episode_id')
                ->references('id')
                ->on(Episode::TABLE_NAME)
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
        Schema::dropIfExists(UserWatchedEpisode::TABLE_NAME);
    }
};
