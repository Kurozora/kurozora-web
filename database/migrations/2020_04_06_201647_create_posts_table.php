<?php

use App\Enums\PostReplyPermission;
use App\Models\Post;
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
        Schema::create(Post::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_post_id')->nullable();
            $table->unsignedBigInteger('root_post_id')->nullable();
            $table->unsignedBigInteger('audience_user_id')->nullable();
            $table->unsignedTinyInteger('reply_permission')->default(PostReplyPermission::Everyone);
            $table->string('spoiler_type')->nullable();
            $table->unsignedBigInteger('spoiler_id')->nullable();
            $table->string('card_type')->nullable();
            $table->unsignedBigInteger('card_id')->nullable();
            $table->json('card')->nullable();
            $table->text('content');
            $table->text('content_html');
            $table->text('content_markdown');
            $table->text('last_link')->nullable();
            $table->boolean('is_nsfw')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_reply')->default(false);
            $table->boolean('is_repost')->default(false);
            $table->boolean('is_spoiler')->default(false);
            $table->unsignedBigInteger('replies_count')->default(0);
            $table->unsignedBigInteger('reposts_count')->default(0);
            $table->unsignedBigInteger('hearts_count')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('reactions_count')->default(0);
            $table->double('ranking_score')->default(0);
            $table->timestamp('highlighted_at')->nullable();
            $table->timestamps();
        });

        Schema::table(Post::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('ranking_score');
            $table->index(['parent_post_id', 'user_id', 'is_repost'], 'posts_parent_user_repost_index');
            $table->index(['user_id', 'created_at'], 'posts_user_created_index');
            $table->index(['is_reply', 'created_at'], 'posts_reply_created_index');
            $table->index(['user_id', 'is_pinned', 'created_at'], 'posts_user_pinned_created_index');
            $table->index(['user_id', 'highlighted_at'], 'posts_user_highlighted_index');
            $table->index(['spoiler_type', 'spoiler_id'], 'posts_spoiler_index');

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('parent_post_id')
                ->references('id')
                ->on(Post::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('root_post_id')
                ->references('id')
                ->on(Post::TABLE_NAME)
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
        Schema::dropIfExists(Post::TABLE_NAME);
    }
};
