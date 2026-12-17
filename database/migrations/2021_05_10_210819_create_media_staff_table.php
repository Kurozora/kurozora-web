<?php

use App\Enums\StaffRole;
use App\Models\MediaStaff;
use App\Models\Person;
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
        Schema::create(MediaStaff::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->morphs('model');
            $table->unsignedBigInteger('person_id');
            $table->unsignedBigInteger('staff_role_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(MediaStaff::TABLE_NAME, function (Blueprint $table) {
            // Set unique key constraints
            $table->unique(['model_type', 'model_id', 'person_id', 'staff_role_id']);

            // Set foreign key constraints
            $table->foreign('person_id')
                ->references('id')
                ->on(Person::TABLE_NAME)
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE ' . MediaStaff::TABLE_NAME . ' ADD CONSTRAINT media_staff_staff_role_id_check CHECK (staff_role_id BETWEEN ' . StaffRole::Other . ' AND ' . StaffRole::Translator . ')');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(MediaStaff::TABLE_NAME);
    }
};
