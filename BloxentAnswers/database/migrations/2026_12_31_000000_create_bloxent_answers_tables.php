<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_answers_facts', function (Blueprint $table): void {
            $table->id();
            $table->string('question', 300);
            $table->text('answer');
            $table->string('url', 500)->nullable();
            $table->string('language', 12)->default('');
            $table->string('for', 12)->default('all');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_answers_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('question', 600);
            $table->text('answer')->nullable();
            $table->json('sources')->nullable();
            $table->string('state', 10)->index();
            $table->boolean('helped')->nullable();
            $table->boolean('done')->default(false);
            $table->string('language', 12)->default('');
            $table->unsignedInteger('tokens')->default(0);
            $table->string('problem', 200)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_answers_questions');
        Schema::dropIfExists('ext_bloxent_answers_facts');
    }
};
