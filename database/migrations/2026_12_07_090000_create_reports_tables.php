<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->string('form', 16);
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('period_months');
            $table->string('status', 16)->default('draft')->index();

            // Header and footer as printed on the form. Copied from the institution
            // when the report is created, editable until submission, then frozen.
            $table->string('institution_name', 500);
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('fax', 64)->nullable();
            $table->string('license_number', 128)->nullable();
            $table->date('license_from')->nullable();
            $table->date('license_to')->nullable();
            $table->string('head_name')->nullable();
            $table->string('responsible_name')->nullable();
            $table->string('responsible_position')->nullable();
            $table->string('responsible_phone', 64)->nullable();
            $table->date('compiled_on')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->timestamps();

            $table->unique(['institution_id', 'form', 'year', 'period_months']);
            $table->index(['year', 'period_months', 'form']);
        });

        Schema::create('report_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('substance_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 32);
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('substance_name');
            $table->string('dosage_form');
            $table->string('unit', 32)->nullable();

            // Form A (usage)
            $table->decimal('opening_qty', 16, 3)->nullable();
            $table->decimal('received_qty', 16, 3)->nullable();
            $table->decimal('used_qty', 16, 3)->nullable();
            $table->decimal('closing_qty', 16, 3)->nullable();

            // Forms B and C
            $table->decimal('quantity', 16, 3)->nullable();
            $table->decimal('pure_amount', 16, 6)->nullable();
            $table->string('pure_unit', 16)->nullable();
            $table->string('reason', 500)->nullable();       // B
            $table->string('from_country', 128)->nullable(); // C
            $table->string('to_country', 128)->nullable();   // C

            $table->timestamps();
            $table->index(['report_id', 'category', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_rows');
        Schema::dropIfExists('reports');
    }
};
