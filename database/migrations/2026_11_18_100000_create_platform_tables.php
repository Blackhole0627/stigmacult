<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('locale', 8)->nullable()->after('is_admin');
        });

        // Key/value settings the admin can change (enabled languages, max service cities...).
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        /*
         * Master base (base mestra). One canonical table, as the spreadsheet asks.
         * The spreadsheet UUID is the primary key and never changes.
         */
        Schema::create('taxonomy_dimensions', function (Blueprint $table) {
            $table->id();
            $table->string('entity', 32);            // tattoo_artist | body_piercer | studio | global
            $table->string('key', 64);               // styles | techniques | procedures ...
            $table->json('name');                    // translated label
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('max_selections')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['entity', 'key']);
        });

        Schema::create('taxonomy_terms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 64)->unique();
            $table->foreignUuid('parent_id')->nullable()->constrained('taxonomy_terms')->restrictOnDelete();
            $table->foreignId('dimension_id')->constrained('taxonomy_dimensions')->restrictOnDelete();
            $table->string('entity', 32)->index();
            $table->string('layer_label')->nullable();     // original "Camada / Dimensão"
            $table->string('group_label')->nullable();     // "Categoria Pai / Grupo"
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('status', 16)->index();         // active | reserved | disabled | draft
            $table->string('status_label')->nullable();    // original "Estado" text
            $table->string('term_type')->nullable();
            $table->json('name');
            $table->json('slug')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_selectable')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->boolean('is_informative')->default(false);
            $table->boolean('includes_descendants')->default(false);
            $table->string('operator_within', 8)->nullable();
            $table->string('operator_between', 8)->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_indexable')->default(false);
            $table->boolean('needs_legal_review')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('import_mvp')->default(false);
            $table->string('hierarchy_status')->nullable();
            $table->timestamps();
            $table->index(['dimension_id', 'status', 'sort_order']);
        });

        Schema::create('taxonomy_aliases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('term_id')->constrained('taxonomy_terms')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('text');
            $table->string('normalized')->index();
            $table->string('alias_type')->nullable();
            $table->string('status', 32)->nullable();
            $table->string('match_type', 32)->nullable();
            $table->string('behavior', 32)->nullable();     // Resolver | Sugerir
            $table->string('validation')->nullable();
            $table->timestamps();
        });

        /*
         * Geography: country > state / district / autonomous region > city / municipality.
         * Same table for every country, so new countries are data, not code.
         */
        Schema::create('locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 64)->unique();
            $table->foreignUuid('parent_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->string('type', 32)->index();             // country | state | district | autonomous_region | city | municipality
            $table->string('type_label')->nullable();        // original label, e.g. "Concelho"
            $table->unsignedTinyInteger('depth')->default(0);
            $table->char('country_code', 2)->index();
            $table->string('admin_code', 32)->nullable();
            $table->json('name');
            $table->string('name_normalized');               // for duplicate checks and search
            $table->string('slug');
            $table->boolean('is_active')->default(true);     // listed in forms and filters
            $table->boolean('is_open')->nullable();          // market open; null = inherit from parent
            $table->boolean('effective_open')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('population')->nullable();
            $table->unsignedSmallInteger('population_year')->nullable();
            $table->string('population_source')->nullable();
            $table->string('official_code', 32)->nullable(); // DICO (PT) / IBGE
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['parent_id', 'name_normalized']);
            $table->unique(['parent_id', 'slug']);
            $table->index(['type', 'is_active', 'effective_open']);
        });

        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32)->index();             // tattoo_artist | body_piercer | studio
            $table->string('name');
            $table->string('slug');
            $table->string('headline', 160)->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->foreignUuid('base_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('address')->nullable();
            $table->string('postal_code', 16)->nullable();
            $table->string('whatsapp', 32)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('instagram', 64)->nullable();
            $table->string('website')->nullable();
            $table->string('public_email')->nullable();
            $table->string('status', 16)->default('draft')->index();   // draft | published | suspended
            $table->unsignedTinyInteger('onboarding_step')->default(1);
            $table->unsignedTinyInteger('completeness')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['type', 'slug']);
        });

        Schema::create('profile_term', function (Blueprint $table) {
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('term_id')->constrained('taxonomy_terms')->restrictOnDelete();
            $table->primary(['profile_id', 'term_id']);
            $table->index('term_id');
        });

        // Extra cities where the professional also works (the base city lives on profiles).
        Schema::create('profile_service_areas', function (Blueprint $table) {
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('location_id')->constrained('locations')->restrictOnDelete();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->primary(['profile_id', 'location_id']);
            $table->index('location_id');
        });

        /*
         * Subscription periods. Stripe payments arrive in Milestone 3; the table is
         * here now so the admin can already grant free or founder periods and the
         * "only subscribed profiles are public" rule works from day one.
         */
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('source', 16);                   // manual | stripe
            $table->string('kind', 16)->default('paid');    // paid | free | founder | partner
            $table->string('status', 16)->default('active')->index(); // active | cancelled | refunded
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->index();
            $table->string('reason')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stripe_id')->nullable()->index();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('profile_service_areas');
        Schema::dropIfExists('profile_term');
        Schema::dropIfExists('profiles');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('taxonomy_aliases');
        Schema::dropIfExists('taxonomy_terms');
        Schema::dropIfExists('taxonomy_dimensions');
        Schema::dropIfExists('settings');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_admin', 'locale']));
    }
};
