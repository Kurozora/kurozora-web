<?php

use App\Models\PostPoll;
use App\Models\PostPollOption;
use App\Models\PostPollVote;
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
        Schema::create(PostPollVote::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_poll_id');
            $table->unsignedBigInteger('post_poll_option_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::table(PostPollVote::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['post_poll_id', 'user_id']);

            // Set foreign key constraints
            $table->foreign('post_poll_id')
                ->references('id')
                ->on(PostPoll::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('post_poll_option_id')
                ->references('id')
                ->on(PostPollOption::TABLE_NAME)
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
        Schema::dropIfExists(PostPollVote::TABLE_NAME);
    }
};
