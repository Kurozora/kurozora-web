<?php

use App\Models\User;
use App\Models\UserLibrary;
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
        Schema::create(UserLibrary::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->morphs('trackable');
            $table->tinyInteger('status');
            $table->unsignedTinyInteger('rewatch_count')->default(0);
            $table->boolean('is_rewatching')->default(false);
            $table->unsignedTinyInteger('rewatch_value')->nullable();
            $table->unsignedTinyInteger('priority')->nullable();
            $table->unsignedTinyInteger('storage')->nullable();
            $table->decimal('storage_amount', 8, 2)->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('started_at', 6)->nullable();
            $table->timestamp('ended_at', 6)->nullable();
            $table->json('edit_times')->nullable();
            $table->timestamps(6);
            $table->softDeletes('deleted_at', 6);
        });

        Schema::table(UserLibrary::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index('is_hidden');
            $table->index(['user_id', 'trackable_id', 'trackable_type', 'is_hidden', 'status'], 'user_libraries_super_index');
            $table->index(['user_id', 'trackable_type', 'status', 'trackable_id']);
            $table->index(['user_id', 'trackable_type', 'updated_at', 'id']);

            // Set unique key constraints
            $table->unique(['trackable_type', 'trackable_id', 'user_id']);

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
        Schema::dropIfExists(UserLibrary::TABLE_NAME);
    }
};
