<?php

use App\Models\PostBoard;
use App\Models\PostBoardItem;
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
        Schema::create(PostBoardItem::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_board_id');
            $table->unsignedTinyInteger('position');
            $table->unsignedTinyInteger('tier')->nullable();
            $table->string('prompt', PostBoard::MAX_PROMPT_LENGTH)->nullable();
            $table->morphs('subject');
            $table->timestamps();
        });

        Schema::table(PostBoardItem::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['post_board_id', 'position']);

            // Set foreign key constraints
            $table->foreign('post_board_id')
                ->references('id')
                ->on(PostBoard::TABLE_NAME)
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
        Schema::dropIfExists(PostBoardItem::TABLE_NAME);
    }
};
