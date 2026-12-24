<?php

namespace Tests\API;

use App\Models\AppTheme;
use App\Models\UserAppTheme;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestUser;

class UserAppThemeTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser;

    /**
     * A free user cannot view their custom themes.
     *
     * @return void
     */
    #[Test]
    public function a_free_user_cannot_view_their_custom_themes(): void
    {
        $response = $this->auth()->getJson(route('api.me.themes'));

        $response->assertStatus(403);
    }

    /**
     * A pro user without any saved custom themes gets an empty list.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_without_saved_themes_gets_an_empty_list(): void
    {
        $this->user->update(['is_pro' => true]);

        $response = $this->auth()->getJson(route('api.me.themes'));

        $response->assertSuccessfulAPIResponse();
        $this->assertEmpty($response->json()['data']);
    }

    /**
     * A pro user can view every custom theme they saved.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_can_view_their_saved_themes(): void
    {
        $this->user->update(['is_pro' => true]);
        UserAppTheme::factory(2)->create(['user_id' => $this->user->id]);

        $response = $this->auth()->getJson(route('api.me.themes'));

        $response->assertSuccessfulAPIResponse();
        $this->assertCount(2, $response->json()['data']);
    }

    /**
     * A pro user cannot view another user's custom theme.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_cannot_view_another_users_custom_theme(): void
    {
        $this->user->update(['is_pro' => true]);
        $otherUserAppTheme = UserAppTheme::factory()->create();

        $response = $this->auth()->putJson(route('api.me.themes.update', $otherUserAppTheme), $this->validThemePayload());

        $response->assertStatus(404);
    }

    /**
     * A free user cannot save a custom theme.
     *
     * @return void
     */
    #[Test]
    public function a_free_user_cannot_save_a_custom_theme(): void
    {
        $response = $this->auth()->postJson(route('api.me.themes.store'), $this->validThemePayload());

        $response->assertStatus(403);
    }

    /**
     * A pro user can save a new custom theme.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_can_save_a_new_custom_theme(): void
    {
        $this->user->update(['is_pro' => true]);

        $response = $this->auth()->postJson(route('api.me.themes.store'), $this->validThemePayload());

        $response->assertSuccessfulAPIResponse();
        $this->assertDatabaseHas(UserAppTheme::TABLE_NAME, [
            'user_id' => $this->user->id,
            'name' => 'Sunset',
            'global_background_color' => '#111111',
        ]);
    }

    /**
     * A pro user can save more than one custom theme.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_can_save_more_than_one_custom_theme(): void
    {
        $this->user->update(['is_pro' => true]);
        UserAppTheme::factory()->create(['user_id' => $this->user->id]);

        $response = $this->auth()->postJson(route('api.me.themes.store'), $this->validThemePayload());

        $response->assertSuccessfulAPIResponse();
        $this->assertEquals(2, UserAppTheme::where('user_id', '=', $this->user->id)->count());
    }

    /**
     * A pro user can update one of their existing custom themes.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_can_update_an_existing_custom_theme(): void
    {
        $this->user->update(['is_pro' => true]);
        $userAppTheme = UserAppTheme::factory()->create(['user_id' => $this->user->id]);

        $response = $this->auth()->putJson(route('api.me.themes.update', $userAppTheme), $this->validThemePayload());

        $response->assertSuccessfulAPIResponse();
        $this->assertEquals(1, UserAppTheme::where('user_id', '=', $this->user->id)->count());
        $this->assertDatabaseHas(UserAppTheme::TABLE_NAME, [
            'id' => $userAppTheme->id,
            'global_background_color' => '#111111',
        ]);
    }

    /**
     * A pro user can delete one of their existing custom themes.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_can_delete_an_existing_custom_theme(): void
    {
        $this->user->update(['is_pro' => true]);
        $userAppTheme = UserAppTheme::factory()->create(['user_id' => $this->user->id]);

        $response = $this->auth()->deleteJson(route('api.me.themes.destroy', $userAppTheme));

        $response->assertStatus(204);
        $this->assertDatabaseMissing(UserAppTheme::TABLE_NAME, ['id' => $userAppTheme->id]);
    }

    /**
     * A pro user cannot delete another user's custom theme.
     *
     * @return void
     */
    #[Test]
    public function a_pro_user_cannot_delete_another_users_custom_theme(): void
    {
        $this->user->update(['is_pro' => true]);
        $otherUserAppTheme = UserAppTheme::factory()->create();

        $response = $this->auth()->deleteJson(route('api.me.themes.destroy', $otherUserAppTheme));

        $response->assertStatus(404);
        $this->assertDatabaseHas(UserAppTheme::TABLE_NAME, ['id' => $otherUserAppTheme->id]);
    }

    /**
     * A name is required to save a custom theme.
     *
     * @return void
     */
    #[Test]
    public function a_name_is_required_to_save_a_custom_theme(): void
    {
        $this->user->update(['is_pro' => true]);

        $response = $this->auth()->postJson(route('api.me.themes.store'), [
            ...$this->validThemePayload(),
            'name' => '',
        ]);

        $response->assertUnsuccessfulAPIResponse();
    }

    /**
     * A color field must be a valid hex color.
     *
     * @return void
     */
    #[Test]
    public function a_color_field_must_be_a_valid_hex_color(): void
    {
        $this->user->update(['is_pro' => true]);

        $response = $this->auth()->postJson(route('api.me.themes.store'), [
            ...$this->validThemePayload(),
            'global_background_color' => 'not-a-color',
        ]);

        $response->assertUnsuccessfulAPIResponse();
    }

    /**
     * The status bar style must be a known enum value.
     *
     * @return void
     */
    #[Test]
    public function the_status_bar_style_must_be_a_known_enum_value(): void
    {
        $this->user->update(['is_pro' => true]);

        $response = $this->auth()->postJson(route('api.me.themes.store'), [
            ...$this->validThemePayload(),
            'ui_status_bar_style' => 99,
        ]);

        $response->assertUnsuccessfulAPIResponse();
    }

    /**
     * A valid payload covering every color field the theme needs.
     *
     * @return array
     */
    private function validThemePayload(): array
    {
        return [
            'name' => 'Sunset',
            ...collect(AppTheme::COLOR_FIELDS)->mapWithKeys(fn (string $field) => [$field => '#111111'])->all(),
            'global_background_color' => '#111111',
            'ui_status_bar_style' => 0,
            'ui_visual_effect_view' => 0,
        ];
    }
}
