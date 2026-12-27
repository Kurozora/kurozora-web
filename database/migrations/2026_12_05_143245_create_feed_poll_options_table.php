<?php

use App\Models\FeedPoll;
use App\Models\FeedPollOption;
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
        Schema::create(FeedPollOption::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feed_poll_id');
            $table->unsignedTinyInteger('position');
            $table->string('title', FeedPollOption::MAX_LENGTH);
            $table->timestamps();
        });

        Schema::table(FeedPollOption::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['feed_poll_id', 'position']);

            // Set foreign key constraints
            $table->foreign('feed_poll_id')
                ->references('id')
                ->on(FeedPoll::TABLE_NAME)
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
        Schema::dropIfExists(FeedPollOption::TABLE_NAME);
    }
};
