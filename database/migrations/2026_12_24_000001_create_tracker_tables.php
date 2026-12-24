<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->default(0); // 0 = the seller's own settings
            $table->string('key', 40);
            $table->text('value')->nullable();
            $table->primary(['company_id', 'key']);
        });

        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('area', 120)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // One row per person per day.
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->boolean('on_leave')->default(false);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'day']);
            $table->index(['company_id', 'day']);
        });

        // A task belongs to one day. Unfinished work is copied to the next day, so old reports never change.
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('origin_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->date('day');
            $table->date('since')->nullable(); // first day it was planned, when carried over
            $table->string('title', 160);
            $table->string('status', 10)->default('todo');
            $table->text('note')->nullable();
            $table->boolean('moved')->default(false); // already carried to a later day
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'day']);
            $table->index(['site_id', 'day']);
            $table->index(['company_id', 'day']);
        });

        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->string('path', 120);
            $table->timestamps();
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_id', 40)->unique();
            $table->unsignedSmallInteger('months');
            $table->unsignedInteger('amount'); // rupees, fixed when the order is made
            $table->string('status', 10)->default('created'); // created, paid, failed, expired
            $table->string('session_id', 500)->nullable();
            $table->string('gateway_id', 60)->nullable();
            $table->string('method', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['payments', 'comments', 'photos', 'tasks', 'reports', 'sites', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
