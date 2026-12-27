<?php

use App\Models\Hashtag;
use App\Models\Hashtaggable;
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
        Schema::create(Hashtaggable::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hashtag_id');
            $table->morphs('hashtaggable');
            $table->unsignedInteger('start_index');
            $table->unsignedInteger('end_index');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(Hashtaggable::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('hashtag_id');

            // Set foreign key constraints
            $table->foreign('hashtag_id')
                ->references('id')
                ->on(Hashtag::TABLE_NAME)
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
        Schema::dropIfExists(Hashtaggable::TABLE_NAME);
    }
};
