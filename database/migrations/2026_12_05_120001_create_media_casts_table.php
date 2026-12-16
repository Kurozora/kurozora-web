<?php

use App\Enums\CastRole;
use App\Models\Casting;
use App\Models\MediaCast;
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
        Schema::create(MediaCast::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('casting_id');
            $table->unsignedBigInteger('cast_role_id');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MediaCast::TABLE_NAME, function (Blueprint $table) {
            // Set index key constraints
            $table->index(['model_type', 'model_id', 'deleted_at', 'id']);

            // Set unique key constraints
            $table->unique(['model_type', 'model_id', 'casting_id', 'cast_role_id']);

            // Set foreign key constraints
            $table->foreign('casting_id')
                ->references('id')
                ->on(Casting::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . MediaCast::TABLE_NAME . ' ADD CONSTRAINT media_casts_cast_role_id_check CHECK (cast_role_id BETWEEN ' . CastRole::Protagonist . ' AND ' . CastRole::TitleCharacter . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(MediaCast::TABLE_NAME);
    }
};
