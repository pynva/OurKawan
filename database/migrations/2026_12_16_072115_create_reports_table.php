<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('report_number')->unique();
            $table->string('title');
            $table->text('description');
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status')->default('pending')->index();
            $table->string('urgency')->nullable()->index();
            $table->text('urgency_reason')->nullable();
            $table->string('ai_analysis_status')->default('not_configured');
            $table->text('ai_analysis_message')->nullable();
            $table->string('ai_classification')->nullable();
            $table->foreignId('ai_duplicate_report_id')->nullable()->constrained('reports')->nullOnDelete();
            $table->string('ai_agency_recommendation')->nullable();
            $table->string('assigned_agency')->nullable()->index();
            $table->unsignedSmallInteger('ai_priority_score')->nullable();
            $table->text('ai_priority_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->timestamps();

            $table->index(['category_id', 'status']);
            $table->index(['latitude', 'longitude']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
