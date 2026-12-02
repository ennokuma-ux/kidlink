<?php

use App\Modules\Eccd\Services\EccdReferenceImporter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Installs the shipped booklet data as part of the deployment.
    public function up(): void
    {
        app(EccdReferenceImporter::class)->sync(trackMigration: true);
    }

    // Reverses only the changes made by the initial import.
    public function down(): void
    {
        app(EccdReferenceImporter::class)->rollbackMigration();
    }
};
