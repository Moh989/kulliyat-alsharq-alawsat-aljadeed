<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('institutional_resources', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 40)->index();
            $table->string('slug', 160)->unique();
            $table->string('title_ar');
            $table->string('title_en');
            $table->longText('body_ar')->nullable();
            $table->longText('body_en')->nullable();
            $table->unsignedBigInteger('department_id')->nullable()->index();
            $table->string('academic_year', 30)->nullable()->index();
            $table->date('published_at')->nullable();
            $table->text('source_url')->nullable();
            $table->text('external_url')->nullable();
            $table->string('document')->nullable();
            $table->json('metadata')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('institutional_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year', 30);
            $table->unsignedBigInteger('department_id')->default(0);
            foreach (['students', 'faculty', 'programmes', 'research_scopus', 'research_clarivate', 'research_other', 'research_local'] as $metric) {
                $table->unsignedInteger($metric)->nullable();
            }
            $table->text('source_url');
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['academic_year', 'department_id']);
        });
        Schema::create('institutional_feedback', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->string('kind', 20)->index();
            $table->text('name');
            $table->text('email');
            $table->text('phone')->nullable();
            $table->text('message');
            $table->text('answers')->nullable();
            $table->boolean('privacy_consent');
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('due_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
        Schema::create('ministry_evidence', function (Blueprint $table) {
            $table->id();
            $table->string('indicator', 20)->unique();
            $table->string('state', 30)->default('pending');
            $table->text('note')->nullable();
            $table->text('evidence_url')->nullable();
            $table->string('private_document')->nullable();
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('content_origins', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 40);
            $table->text('source_url');
            $table->string('source_key', 180)->unique();
            $table->string('local_table', 80)->nullable();
            $table->unsignedBigInteger('local_id')->nullable();
            $table->string('sha256', 64);
            $table->json('metadata')->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();
        });
    }

    public function down()
    {
        foreach (['content_origins', 'ministry_evidence', 'institutional_feedback', 'institutional_statistics', 'institutional_resources'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
