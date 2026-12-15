<?php

use App\Models\Contribution;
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
        Schema::table(Contribution::TABLE_NAME, function (Blueprint $table) {
            $table->string('parent_type')->nullable()->after('model_id');
            $table->unsignedBigInteger('parent_id')->nullable()->after('parent_type');

            // Set index key constraints
            $table->index(['parent_type', 'parent_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table(Contribution::TABLE_NAME, function (Blueprint $table) {
            $table->dropIndex(['parent_type', 'parent_id']);
            $table->dropColumn(['parent_type', 'parent_id']);
        });
    }
};
