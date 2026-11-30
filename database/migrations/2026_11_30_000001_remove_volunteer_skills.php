<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('skill_volunteer');
        Schema::dropIfExists('volunteer_skills');

        if (Schema::hasColumn('volunteer_needs', 'required_skills')) {
            Schema::table('volunteer_needs', function (Blueprint $table): void {
                $table->dropColumn('required_skills');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('volunteer_needs') && ! Schema::hasColumn('volunteer_needs', 'required_skills')) {
            Schema::table('volunteer_needs', function (Blueprint $table): void {
                $table->json('required_skills')->nullable();
            });
        }

        if (! Schema::hasTable('volunteer_skills')) {
            Schema::create('volunteer_skills', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('skill_volunteer')) {
            Schema::create('skill_volunteer', function (Blueprint $table): void {
                $table->foreignId('volunteer_id')->constrained()->cascadeOnDelete();
                $table->foreignId('volunteer_skill_id')->constrained()->cascadeOnDelete();
                $table->primary(['volunteer_id', 'volunteer_skill_id']);
            });
        }
    }
};
