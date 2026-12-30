<?php

use App\Models\Post;
use App\Models\PostRecap;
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
        Schema::create(PostRecap::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->json('cards');
            $table->timestamps();
        });

        Schema::table(PostRecap::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique('post_id');

            // Set foreign key constraints
            $table->foreign('post_id')
                ->references('id')
                ->on(Post::TABLE_NAME)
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
        Schema::dropIfExists(PostRecap::TABLE_NAME);
    }
};
