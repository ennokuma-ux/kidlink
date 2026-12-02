<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Adds temporary, owner-scoped upload previews for the enrollment import.
    public function up(): void
    {
        Schema::create('enrollment_imports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->index()->constrained('users')->restrictOnDelete();
            $table->timestamp('expires_at')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('enrollment_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('enrollment_import_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->text('label')->nullable();
            $table->text('payload')->nullable();
            $table->json('errors')->nullable();
            $table->enum('status', ['ready', 'invalid', 'imported', 'failed']);
            $table->unique(['enrollment_import_id', 'number']);
            $table->index(['enrollment_import_id', 'status', 'id'], 'enrollment_import_rows_work_idx');
        });
    }

    // Removes temporary import storage in foreign-key order.
    public function down(): void
    {
        Schema::dropIfExists('enrollment_import_rows');
        Schema::dropIfExists('enrollment_imports');
    }
};
