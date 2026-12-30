<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE survey_groups DROP CONSTRAINT IF EXISTS survey_groups_module_type_check');
        DB::statement('ALTER TABLE survey_groups ALTER COLUMN module_type TYPE VARCHAR(50)');

        DB::statement('ALTER TABLE surveys DROP CONSTRAINT IF EXISTS surveys_module_type_check');
        DB::statement('ALTER TABLE surveys ALTER COLUMN module_type TYPE VARCHAR(50)');
    }

    public function down(): void
    {
        // Tetap VARCHAR(50) agar data modul dinamis tidak hilang
    }
};
