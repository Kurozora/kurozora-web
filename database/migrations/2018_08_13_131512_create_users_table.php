<?php

use App\Enums\Language;
use App\Models\ProfileDecoration;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        Schema::create(User::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('profile_decoration_id')->nullable();
            $table->unsignedBigInteger('banner_decoration_id')->nullable();
            $table->uuid();
            $table->string('siwa_id')->nullable();
            $table->bigInteger('tv_rating')->default(4);
            $table->string('language_id', 2)->default('en')->nullable();
            $table->string('slug');
            $table->string('username', 50)->nullable();
            $table->string('email')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('email_suspended')->default(false);
            $table->string('password')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->rememberToken();
            $table->text('biography')->nullable();
            $table->text('biography_html')->nullable();
            $table->text('biography_markdown')->nullable();
            $table->boolean('is_developer')->default(false);
            $table->boolean('is_staff')->default(false);
            $table->unsignedTinyInteger('role_flags')->default(0);
            $table->timestamp('roles_suspended_at')->nullable();
            $table->unsignedTinyInteger('contributor_tier')->default(0);
            $table->boolean('is_contributor')->default(false);
            $table->boolean('is_early_supporter')->default(false);
            $table->boolean('is_pro')->default(false);
            $table->boolean('is_subscribed')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->boolean('can_change_username')->default(false);
            $table->integer('view_count')->default(0);
            $table->integer('reputation_count')->default(0);
            $table->unsignedBigInteger('state_version')->default(0);
            $table->timestamp('anime_imported_at')->nullable();
            $table->timestamp('manga_imported_at')->nullable();
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamps();
        });

        Schema::table(User::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('parent_id');
            $table->index('language_id');
            $table->index('is_developer');
            $table->index('is_staff');
            $table->index('is_early_supporter');
            $table->index('is_pro');
            $table->index('is_subscribed');
            $table->index('subscribed_at');
            $table->index('anime_imported_at');
            $table->index('manga_imported_at');

            // Set unique key constraints
            $table->unique(['uuid']);
            $table->unique(['slug']);
            $table->unique(['email']);

            // Set foreign key constraints
            $table->foreign('parent_id')
                ->references('id')
                ->on(User::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('profile_decoration_id')
                ->references('id')
                ->on(ProfileDecoration::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('banner_decoration_id')
                ->references('id')
                ->on(ProfileDecoration::TABLE_NAME)
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . User::TABLE_NAME . " ADD CONSTRAINT users_language_id_check CHECK (language_id IN ('" . implode("', '", Language::codes()) . "'))");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(User::TABLE_NAME);
    }
};
