<?php

use App\Models\Reaction;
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
        Schema::create(Reaction::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('reactable_type');
            $table->unsignedBigInteger('reactable_id');
            $table->unsignedTinyInteger('reaction_type');
            $table->decimal('rate', 4, 2)->default(1.00);
            $table->timestamps();
        });

        Schema::table(Reaction::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->unique(['user_id', 'reactable_type', 'reactable_id', 'reaction_type'], 'reactions_user_reactable_type_unique');
            $table->index(['reactable_type', 'reactable_id', 'reaction_type'], 'reactions_reactable_type_index');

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
        Schema::dropIfExists(Reaction::TABLE_NAME);
    }
};
