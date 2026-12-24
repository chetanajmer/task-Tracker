<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('price')->nullable(); // rupees a month; empty = the normal price, 0 = free
            $table->timestamp('ends_at')->nullable(); // trial or paid time runs until here
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete(); // empty only for the seller
            $table->string('name');
            $table->string('phone', 10)->unique();
            $table->string('password');
            $table->string('job', 60)->nullable();
            $table->boolean('is_admin')->default(false); // manages one company
            $table->boolean('is_super')->default(false); // the seller, manages companies and prices
            $table->boolean('reports')->default(true); // expected to send a daily report
            $table->boolean('active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('companies');
    }
};
