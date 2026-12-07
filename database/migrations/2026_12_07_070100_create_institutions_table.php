<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 500);
            $table->string('type', 32)->index();
            $table->string('network', 500)->nullable();
            $table->string('branch_no', 32)->nullable();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address', 500)->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('fax', 64)->nullable();
            $table->string('email')->nullable();
            $table->string('license_number', 128)->nullable();
            $table->date('license_from')->nullable();
            $table->date('license_to')->nullable();
            $table->string('head_name')->nullable();
            $table->string('responsible_name')->nullable();
            $table->string('responsible_position')->nullable();
            $table->string('responsible_phone', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('email')->constrained()->nullOnDelete();
            $table->string('position')->nullable()->after('name');
            $table->string('phone', 64)->nullable()->after('position');
            $table->string('locale', 5)->default('tg')->after('phone');
            $table->boolean('is_active')->default(true)->after('locale');
            $table->timestamp('last_login_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropColumn(['position', 'phone', 'locale', 'is_active', 'last_login_at']);
        });
        Schema::dropIfExists('institutions');
    }
};
