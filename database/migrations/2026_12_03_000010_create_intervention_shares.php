<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Stores the parent-facing message independently of the recommendation evidence and inbox retention.
    public function up(): void
    {
        Schema::create('intervention_shares',
            // Records one share per recommendation and indexes each child's message history.
            function (Blueprint $table): void {
                $table->id();
                $table->foreignId('expert_recommendation_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('student_id')->constrained()->restrictOnDelete();
                $table->foreignId('shared_by')->index()->constrained('users')->restrictOnDelete();
                $table->string('worker_name');
                $table->string('area')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
                $table->index(['student_id', 'id']);
            });
    }

    // Removes the share table and leaves the original recommendation records intact.
    public function down(): void
    {
        Schema::dropIfExists('intervention_shares');
    }
};
