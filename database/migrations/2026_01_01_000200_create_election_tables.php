<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('draft')->index();
            $table->dateTime('results_published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('max_selections')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('allow_abstain')->default(true);
        });

        Schema::create('partylists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 7)->default('#0055A5');
            $table->string('logo_path')->nullable();
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partylist_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('course', 20)->nullable();
            $table->unsignedTinyInteger('year_level')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('platform')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        // A ballot is deliberately NOT linked to a user: votes are secret.
        Schema::create('ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_code', 10)->unique();
            $table->dateTime('submitted_at');
        });

        Schema::create('ballot_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ballot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->nullable()->constrained()->cascadeOnDelete(); // null = abstain
            $table->index(['position_id', 'candidate_id']);
        });

        // Records THAT a student voted, never WHAT they voted for.
        Schema::create('election_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('voted_at');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->unique(['election_id', 'user_id']); // final guard against double voting
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_voters');
        Schema::dropIfExists('ballot_votes');
        Schema::dropIfExists('ballots');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('partylists');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('elections');
    }
};
