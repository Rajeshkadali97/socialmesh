<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->unique()->constrained('workspaces')->cascadeOnDelete();

            // Business info
            $table->string('industry')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_url')->nullable();
            $table->text('description')->nullable();
            $table->string('location')->nullable();

            // People
            $table->string('primary_contact_name')->nullable();
            $table->string('primary_contact_email')->nullable();
            $table->string('primary_contact_phone')->nullable();
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete();

            // Brand info
            $table->string('brand_tone')->nullable();
            $table->text('target_audience')->nullable();
            $table->json('brand_colors')->nullable();
            $table->text('content_guidelines')->nullable();
            $table->text('restricted_topics')->nullable();

            // Operational
            $table->string('status')->default('active')->index();
            $table->date('started_at')->nullable();
            $table->json('services')->nullable();
            $table->text('internal_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_profiles');
    }
};
