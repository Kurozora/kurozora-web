<?php

use App\Models\PostPoll;
use App\Models\PostPollOption;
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
        Schema::create(PostPollOption::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_poll_id');
            $table->unsignedTinyInteger('position');
            $table->string('title', PostPollOption::MAX_LENGTH);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->timestamps();
        });

        Schema::table(PostPollOption::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['post_poll_id', 'position']);

            // Set foreign key constraints
            $table->foreign('post_poll_id')
                ->references('id')
                ->on(PostPoll::TABLE_NAME)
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
        Schema::dropIfExists(PostPollOption::TABLE_NAME);
    }
};
