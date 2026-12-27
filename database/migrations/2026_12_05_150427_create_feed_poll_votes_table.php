<?php

use App\Models\FeedPoll;
use App\Models\FeedPollOption;
use App\Models\FeedPollVote;
use App\Models\User;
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
        Schema::create(FeedPollVote::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feed_poll_id');
            $table->unsignedBigInteger('feed_poll_option_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::table(FeedPollVote::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['feed_poll_id', 'user_id']);

            // Set foreign key constraints
            $table->foreign('feed_poll_id')
                ->references('id')
                ->on(FeedPoll::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('feed_poll_option_id')
                ->references('id')
                ->on(FeedPollOption::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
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
        Schema::dropIfExists(FeedPollVote::TABLE_NAME);
    }
};
