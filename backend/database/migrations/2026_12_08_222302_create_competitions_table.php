<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->nullable()->unique();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('type')->nullable();
            $table->string('emblem_url')->nullable();
            $table->string('area_name')->nullable();
            $table->string('area_code', 10)->nullable();
            $table->date('current_season_start')->nullable();
            $table->date('current_season_end')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitions');
    }
};
