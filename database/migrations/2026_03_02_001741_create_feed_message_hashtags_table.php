<?php

use App\Models\FeedMessage;
use App\Models\FeedMessageHashtag;
use App\Models\Hashtag;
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
        Schema::create(FeedMessageHashtag::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feed_message_id');
            $table->unsignedBigInteger('hashtag_id');
            $table->unsignedInteger('start_index');
            $table->unsignedInteger('end_index');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(FeedMessageHashtag::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('feed_message_id');
            $table->index('hashtag_id');

            // Set foreign key constraints
            $table->foreign('feed_message_id')
                ->references('id')
                ->on(FeedMessage::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('hashtag_id')
                ->references('id')
                ->on(Hashtag::TABLE_NAME)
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
        Schema::dropIfExists(FeedMessageHashtag::TABLE_NAME);
    }
};
