<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->date('operation_date');
            $table->string('type', 24);

            // The item: a catalogue entry, or typed in when it is not in the catalogue yet.
            $table->foreignId('substance_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_key', 600)->index();
            $table->string('category', 32);
            $table->string('substance_name');
            $table->string('dosage_form');
            $table->string('unit', 32)->nullable();

            $table->decimal('quantity', 16, 3);
            $table->decimal('pure_amount', 16, 6)->nullable();
            $table->string('pure_unit', 16)->nullable();

            $table->string('counterparty', 500)->nullable();   // supplier / recipient organisation
            $table->string('patient_code', 128)->nullable();
            $table->string('prescription_no', 128)->nullable();
            $table->string('prescriber', 500)->nullable();
            $table->string('reason', 500)->nullable();
            $table->string('country', 128)->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->text('note')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Entries are never edited or deleted; a wrong entry is cancelled with a reason.
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['institution_id', 'operation_date']);
            $table->index(['institution_id', 'item_key', 'operation_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations');
    }
};
