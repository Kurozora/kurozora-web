<?php

use App\Models\SearchQuery;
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
        Schema::create(SearchQuery::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('query', 190);
            $table->unsignedInteger('hits')->default(1);
            $table->timestamps();

            $table->unique(['query']);
            $table->index(['hits']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(SearchQuery::TABLE_NAME);
    }
};
