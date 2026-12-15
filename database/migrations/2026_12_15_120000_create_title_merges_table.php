<?php

use App\Models\TitleMerge;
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
        Schema::create(TitleMerge::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contribution_id');
            $table->string('model_type');
            $table->unsignedBigInteger('duplicate_id');
            $table->unsignedBigInteger('keeper_id');
            $table->json('moves')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();
        });

        Schema::table(TitleMerge::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['contribution_id']);

            // Set index key constraints
            $table->index(['model_type', 'duplicate_id']);
            $table->index(['model_type', 'keeper_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(TitleMerge::TABLE_NAME);
    }
};
