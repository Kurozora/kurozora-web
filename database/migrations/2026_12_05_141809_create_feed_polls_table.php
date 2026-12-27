<?php

use App\Models\FeedMessage;
use App\Models\FeedPoll;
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
        Schema::create(FeedPoll::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feed_message_id');
            $table->dateTime('ends_at');
            $table->timestamps();
        });

        Schema::table(FeedPoll::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique('feed_message_id');

            // Set foreign key constraints
            $table->foreign('feed_message_id')
                ->references('id')
                ->on(FeedMessage::TABLE_NAME)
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
        Schema::dropIfExists(FeedPoll::TABLE_NAME);
    }
};
