<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who publishes packages. "storefolks" is the first-party publisher.
        Schema::create('publishers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->boolean('verified')->default(false);
            $table->string('status')->default('active'); // active | suspended
            $table->timestamps();
        });

        // One row per installable thing: a theme, a block or an app.
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->string('kind'); // theme | block | app
            $table->string('slug');
            $table->string('name');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->string('source')->default('database'); // database | bundled (code shipped with the platform)
            $table->string('status')->default('published'); // draft | in_review | published | suspended
            $table->boolean('default_install')->default(false);
            $table->string('latest_version')->nullable();
            $table->timestamps();

            $table->unique(['publisher_id', 'slug', 'kind']);
            $table->index(['kind', 'status']);
        });

        // Immutable once published: a new release is a new row, so caches never need clearing.
        Schema::create('package_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->string('version');
            $table->json('manifest');
            $table->string('checksum', 64);
            $table->string('status')->default('published'); // in_review | published | rejected | withdrawn
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['package_id', 'version']);
        });

        // What each store has installed, and at which version.
        Schema::create('store_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_version_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('on'); // on | off
            $table->text('settings')->nullable(); // encrypted json
            $table->timestamp('installed_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'package_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_packages');
        Schema::dropIfExists('package_versions');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('publishers');
    }
};
