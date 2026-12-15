<?php

use App\Models\Contribution;
use App\Models\TitleDuplicate;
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
        Schema::create(TitleDuplicate::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contribution_id');
            $table->string('keeper_type');
            $table->unsignedBigInteger('keeper_id');
            $table->timestamps();
        });

        Schema::table(TitleDuplicate::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['contribution_id', 'keeper_type', 'keeper_id']);

            // Set index key constraints
            $table->index(['keeper_type', 'keeper_id']);

            // Set foreign key constraints
            $table->foreign('contribution_id')
                ->references('id')
                ->on(Contribution::TABLE_NAME)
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
        Schema::dropIfExists(TitleDuplicate::TABLE_NAME);
    }
};
