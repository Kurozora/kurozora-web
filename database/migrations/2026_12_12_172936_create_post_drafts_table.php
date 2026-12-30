<?php

use App\Enums\PostAudience;
use App\Enums\PostReplyPermission;
use App\Models\Post;
use App\Models\PostDraft;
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
        Schema::create(PostDraft::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_post_id')->nullable();
            $table->text('content')->nullable();
            $table->json('mentions')->nullable();
            $table->json('poll')->nullable();
            $table->json('spoiler')->nullable();
            $table->json('card')->nullable();
            $table->json('board')->nullable();
            $table->json('recap')->nullable();
            $table->json('thread')->nullable();
            $table->unsignedTinyInteger('audience')->default(PostAudience::Everyone);
            $table->unsignedTinyInteger('reply_permission')->default(PostReplyPermission::Everyone);
            $table->boolean('is_nsfw')->default(false);
            $table->boolean('is_reply')->default(false);
            $table->boolean('is_repost')->default(false);
            $table->boolean('is_spoiler')->default(false);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
        });

        Schema::table(PostDraft::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('scheduled_at');
            $table->index(['user_id', 'scheduled_at']);

            // Set foreign key constraints
            $table->foreign('user_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('parent_post_id')
                ->references('id')
                ->on(Post::TABLE_NAME)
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
        Schema::dropIfExists(PostDraft::TABLE_NAME);
    }
};
