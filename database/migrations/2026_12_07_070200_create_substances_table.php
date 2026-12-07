<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('substances', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('inn')->nullable();
            $table->string('category', 32)->index();
            $table->string('dosage_form');
            $table->string('strength')->nullable();
            $table->string('unit', 32);
            $table->decimal('pure_per_unit', 14, 6)->nullable();
            $table->string('pure_unit', 16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['name', 'dosage_form', 'strength']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('substances');
    }
};
