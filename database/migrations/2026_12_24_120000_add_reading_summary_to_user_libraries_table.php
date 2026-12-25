<?php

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
        Schema::table(UserLibrary::TABLE_NAME, function (Blueprint $table) {
            // A summary of the reader's chapter and volume reads, kept in step by MangaReadingService.
            $table->unsignedInteger('chapters_read')->nullable()->after('rewatch_value');
            $table->unsignedSmallInteger('volumes_read')->nullable()->after('chapters_read');
            $table->timestamp('last_read_at', 6)->nullable()->after('volumes_read');

            // Set index key constraints
            $table->index(['user_id', 'trackable_type', 'last_read_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table(UserLibrary::TABLE_NAME, function (Blueprint $table) {
            $table->dropIndex(['user_id', 'trackable_type', 'last_read_at']);
            $table->dropColumn(['chapters_read', 'volumes_read', 'last_read_at']);
        });
    }
};
