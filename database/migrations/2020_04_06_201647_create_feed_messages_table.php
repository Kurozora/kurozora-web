<?php

use App\Enums\FeedMessageReplyPermission;
use App\Models\FeedMessage;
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
        Schema::create(FeedMessage::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_feed_message_id')->nullable();
            $table->unsignedBigInteger('root_feed_message_id')->nullable();
            $table->unsignedBigInteger('audience_user_id')->nullable();
            $table->unsignedTinyInteger('reply_permission')->default(FeedMessageReplyPermission::Everyone);
            $table->text('content');
            $table->text('content_html');
            $table->text('content_markdown');
            $table->text('last_link')->nullable();
            $table->boolean('is_nsfw')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_reply')->default(false);
            $table->boolean('is_reshare')->default(false);
            $table->boolean('is_spoiler')->default(false);
            $table->unsignedBigInteger('replies_count')->default(0);
            $table->unsignedBigInteger('re_shares_count')->default(0);
            $table->unsignedBigInteger('hearts_count')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('reactions_count')->default(0);
            $table->double('ranking_score')->default(0);
            $table->timestamps();
        });

        Schema::table(FeedMessage::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('ranking_score');
            $table->index(['parent_feed_message_id', 'user_id', 'is_reshare'], 'feed_messages_parent_user_reshare_index');
            $table->index(['user_id', 'created_at'], 'feed_messages_user_created_index');
            $table->index(['is_reply', 'created_at'], 'feed_messages_reply_created_index');
            $table->index(['user_id', 'is_pinned', 'created_at'], 'feed_messages_user_pinned_created_index');

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('parent_feed_message_id')
                ->references('id')
                ->on(FeedMessage::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('root_feed_message_id')
                ->references('id')
                ->on(FeedMessage::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('audience_user_id')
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
        Schema::dropIfExists(FeedMessage::TABLE_NAME);
    }
};
