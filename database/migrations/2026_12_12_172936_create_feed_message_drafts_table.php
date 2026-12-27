<?php

use App\Enums\FeedMessageAudience;
use App\Enums\FeedMessageReplyPermission;
use App\Models\FeedMessage;
use App\Models\FeedMessageDraft;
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
        Schema::create(FeedMessageDraft::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_feed_message_id')->nullable();
            $table->text('content')->nullable();
            $table->json('mentions')->nullable();
            $table->json('poll')->nullable();
            $table->unsignedTinyInteger('audience')->default(FeedMessageAudience::Everyone);
            $table->unsignedTinyInteger('reply_permission')->default(FeedMessageReplyPermission::Everyone);
            $table->boolean('is_nsfw')->default(false);
            $table->boolean('is_reply')->default(false);
            $table->boolean('is_reshare')->default(false);
            $table->boolean('is_spoiler')->default(false);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
        });

        Schema::table(FeedMessageDraft::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('scheduled_at');
            $table->index(['user_id', 'scheduled_at']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('parent_feed_message_id')
                ->references('id')
                ->on(FeedMessage::TABLE_NAME)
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
        Schema::dropIfExists(FeedMessageDraft::TABLE_NAME);
    }
};
