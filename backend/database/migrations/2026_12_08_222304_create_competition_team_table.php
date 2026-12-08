<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competition_team', function (Blueprint $table) {
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('season_year', 16)->nullable();
            $table->timestamps();

            $table->primary(['competition_id', 'team_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_team');
    }
};
