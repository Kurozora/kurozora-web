<?php

namespace Tests\API;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestUser;

class PostTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser;

    public function setUp(): void
    {
        parent::setUp();

        // seed the database
        $this->artisan('love:reaction-type-add --name=Heart --mass=1');
    }

    /**
     * User can post a normal post to the feed.
     *
     * @return void
     */
    #[Test]
    function user_can_post_a_normal_post_to_the_feed(): void
    {
        $this->auth()->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertSuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals(1, $this->user->posts()->count());
    }

    /**
     * User can post an NSFW post to the feed.
     *
     * @return void
     */
    #[Test]
    function user_can_post_an_nsfw_post_to_the_feed(): void
    {
        $this->auth()->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'is_nsfw' => 1,
            'is_spoiler' => 0,
        ])->assertSuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals(1, $this->user->posts()->count());
    }

    /**
     * User can post a spoiler post to the feed.
     *
     * @return void
     */
    #[Test]
    function user_can_post_a_spoiler_post_to_the_feed(): void
    {
        $this->auth()->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'is_nsfw' => 0,
            'is_spoiler' => 1,
        ])->assertSuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals(1, $this->user->posts()->count());
    }

    /**
     * User can post an NSFW and spoiler post to the feed.
     *
     * @return void
     */
    #[Test]
    function user_can_post_an_nsfw_and_spoiler_post_to_the_feed(): void
    {
        $this->auth()->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'is_nsfw' => 1,
            'is_spoiler' => 1,
        ])->assertSuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals(1, $this->user->posts()->count());
    }

    /**
     * User can update own post.
     *
     * @return void
     */
    #[Test]
    function user_can_update_own_post(): void
    {
        $post = Post::factory()->create([
            'user_id' => $this->user->id,
            'content' => 'Initial content',
        ]);

        $this->auth()->json('POST', 'v1/feed/messages/' . $post->id . '/update', [
            'content' => 'Updated content',
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertSuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals('Updated content', $post->fresh()->content);
    }

    /**
     * User cannot update the post of other users.
     *
     * @return void
     */
    #[Test]
    function user_cannot_update_the_post_of_other_users(): void
    {
        $anotherUser = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $anotherUser->id,
            'content' => 'Initial content',
        ]);

        $this->auth()->json('POST', 'v1/feed/messages/' . $post->id . '/update', [
            'content' => 'Updated content',
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertUnsuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals('Initial content', $post->fresh()->content);
    }

    /**
     * User can reply to a post.
     *
     * @return void
     */
    #[Test]
    function user_can_reply_to_a_post(): void
    {
        $parent = Post::factory()->create();

        $response = $this->auth()->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'parent_id' => $parent->id,
            'is_reply' => 1,
            'is_reshare' => 0,
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ]);

        $response->assertSuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals(1, $this->user->posts()->where('is_reply', 1)->count());
    }

    /**
     * User can repost a post once.
     *
     * @return void
     */
    #[Test]
    function user_can_repost_a_post_once(): void
    {
        $parent = Post::factory()->create();

        $this->auth()->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'parent_id' => $parent->id,
            'is_reply' => 0,
            'is_reshare' => 1,
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertSuccessfulAPIResponse();

        // Check whether the post was created
        $this->assertEquals(1, $this->user->posts()->where('is_repost', 1)->count());

        $this->auth()->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'parent_id' => $parent->id,
            'is_reply' => 0,
            'is_reshare' => 1,
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertUnsuccessfulAPIResponse();
    }

    /**
     * User can pin a post.
     *
     * @return void
     */
    #[Test]
    function user_can_pin_a_post(): void
    {
        $post = Post::factory()->create([
            'user_id' => $this->user->id
        ]);

       $this->auth()->json('POST', 'v1/feed/messages/' . $post->id . '/pin')->assertSuccessfulAPIResponse();
    }

    /**
     * User cannot pin the post of another user.
     *
     * @return void
     */
    #[Test]
    function user_cannot_pin_the_post_of_another_user(): void
    {
        $anotherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $anotherUser->id
        ]);

        $this->auth()->json('POST', 'v1/feed/messages/' . $post->id . '/pin')->assertUnsuccessfulAPIResponse();
    }

    /**
     * User can delete own post.
     *
     * @return void
     */
    #[Test]
    function user_can_delete_own_post(): void
    {
        $post = Post::factory()->create([
            'user_id' => $this->user->id
        ]);

        $this->auth()->json('POST', 'v1/feed/messages/' . $post->id . '/delete')->assertSuccessfulAPIResponse();
    }

    /**
     * User cannot delete the post of another user.
     *
     * @return void
     */
    #[Test]
    function user_cannot_delete_the_post_of_another_user(): void
    {
        $anotherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $anotherUser->id
        ]);

        $this->auth()->json('POST', 'v1/feed/messages/' . $post->id . '/delete')->assertUnsuccessfulAPIResponse();
    }

    /**
     * User cannot post to the feed if not logged in.
     *
     * @return void
     */
    #[Test]
    function user_cannot_post_to_the_feed_if_not_logged_in(): void
    {
        $this->json('POST', 'v1/feed', [
            'content' => 'Hello, Kurozora!',
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertUnsuccessfulAPIResponse();
    }

    /**
     * Posts cannot cross maximum content length.
     *
     * @return void
     */
    #[Test]
    function posts_cannot_cross_maximum_content_length(): void
    {
        $this->auth()->json('POST', 'v1/feed', [
            'content' => Str::random(Post::MAX_CONTENT_LENGTH),
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertSuccessfulAPIResponse();

        $this->auth()->json('POST', 'v1/feed', [
            'content' => Str::random(Post::MAX_CONTENT_LENGTH + 1),
            'is_nsfw' => 0,
            'is_spoiler' => 0,
        ])->assertUnsuccessfulAPIResponse();
    }
}
