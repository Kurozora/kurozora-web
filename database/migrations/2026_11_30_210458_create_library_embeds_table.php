<?php

use App\Enums\LibraryCellStyle;
use App\Enums\LibraryEmbedAppearance;
use App\Enums\LibraryEmbedLayout;
use App\Enums\LibrarySortOption;
use App\Enums\LibrarySortType;
use App\Models\LibraryEmbed;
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
        Schema::create(LibraryEmbed::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 16);
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('kind');
            $table->unsignedTinyInteger('status');
            $table->unsignedTinyInteger('title_count')->default(LibraryEmbed::MAXIMUM_TITLES);
            $table->unsignedTinyInteger('sort_type')->default(LibrarySortType::None);
            $table->unsignedTinyInteger('sort_option')->default(LibrarySortOption::None);
            $table->unsignedTinyInteger('layout')->default(LibraryEmbedLayout::Row);
            $table->unsignedTinyInteger('cell_style')->default(LibraryCellStyle::List);
            $table->unsignedTinyInteger('image_column_count')->default(0);
            $table->unsignedTinyInteger('appearance')->default(LibraryEmbedAppearance::Default);
            $table->string('light_theme', 32)->nullable();
            $table->string('dark_theme', 32)->nullable();
            $table->boolean('has_transparent_background')->default(false);
            $table->boolean('has_automatic_height')->default(false);
            $table->boolean('shows_header')->default(true);
            $table->boolean('shows_progress')->default(false);
            $table->boolean('shows_rating')->default(false);
            $table->boolean('shows_full_titles')->default(false);
            $table->json('allowed_origins');
            $table->timestamps();
        });

        Schema::table(LibraryEmbed::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['public_id']);

            // Set foreign key constraints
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
        Schema::dropIfExists(LibraryEmbed::TABLE_NAME);
    }
};
