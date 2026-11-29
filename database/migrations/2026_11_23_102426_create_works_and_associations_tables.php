<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Portfolio pieces and available projects (flash) share one table but are
         * separate areas with their own statuses (kind = portfolio | project).
         * When a project is done it becomes a new portfolio piece that points
         * back to it (source_work_id), so the history is kept.
         */
        Schema::create('works', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16)->index();               // portfolio | project
            $table->string('status', 16)->index();             // portfolio: published | hidden. project: available | reserved | completed | hidden
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable();       // projects only, optional
            $table->char('currency', 3)->nullable();           // EUR | BRL, from the profile country
            $table->foreignId('source_work_id')->nullable()->constrained('works')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['profile_id', 'kind', 'status', 'sort_order']);
        });

        Schema::create('work_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('thumb_path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Styles / procedures shown on each piece (optional tags from the master base).
        Schema::create('term_work', function (Blueprint $table) {
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('term_id')->constrained('taxonomy_terms')->restrictOnDelete();
            $table->primary(['work_id', 'term_id']);
        });

        /*
         * Professional <-> studio link. One side asks, the other confirms.
         * Rows are never deleted, so the history of who worked where is kept.
         */
        Schema::create('associations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professional_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignId('studio_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignId('requested_by_id')->constrained('profiles')->cascadeOnDelete();
            $table->string('status', 16)->index();             // pending | active | declined | cancelled | ended
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['professional_id', 'status']);
            $table->index(['studio_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('associations');
        Schema::dropIfExists('term_work');
        Schema::dropIfExists('work_images');
        Schema::dropIfExists('works');
    }
};
