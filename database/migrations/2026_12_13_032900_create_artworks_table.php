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
        Schema::create('artworks', function (Blueprint $table) {
            $table->id();
            $table->string('edit_token', 64)->unique();
            $table->string('status')->default('draft')->index();
            $table->string('title');
            $table->string('size')->nullable();
            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('width_pixels')->nullable();
            $table->unsignedInteger('height_pixels')->nullable();
            $table->string('artist_name')->nullable();
            $table->string('submitter_email')->nullable();
            $table->timestamp('publishing_consent_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('artworks');
    }
};
