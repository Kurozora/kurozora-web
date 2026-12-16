<?php

use App\Enums\MediaRelationType;
use App\Models\MediaRelation;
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
        Schema::create(MediaRelation::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->morphs('model');
            $table->unsignedBigInteger('relation_id');
            $table->morphs('related');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MediaRelation::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['model_type', 'model_id', 'relation_id', 'related_type', 'related_id'], 'model_relation_related_unique');
        });

        DB::statement('ALTER TABLE ' . MediaRelation::TABLE_NAME . ' ADD CONSTRAINT media_relations_relation_id_check CHECK (relation_id BETWEEN ' . MediaRelationType::Sequel . ' AND ' . MediaRelationType::Other . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(MediaRelation::TABLE_NAME);
    }
};
