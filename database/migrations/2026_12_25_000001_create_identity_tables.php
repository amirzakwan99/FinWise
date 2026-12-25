<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 100);
            $table->string('email')->unique();
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestampTz('two_factor_confirmed_at')->nullable();
            $table->timestampsTz();
        });
        Schema::create('workspaces', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_id')->unique()->constrained('users');
            $table->string('name', 100);
            $table->timestampsTz();
        });
        Schema::create('workspace_members', function (Blueprint $table) {
            $table->foreignUuid('workspace_id')->constrained();
            $table->foreignUuid('user_id')->constrained();
            $table->string('role', 20);
            $table->primary(['workspace_id', 'user_id']);
            $table->index('user_id');
        });
        Schema::create('user_settings', function (Blueprint $table) {
            $table->foreignUuid('user_id')->primary()->constrained();
            $table->string('locale', 5)->default('en');
            $table->string('timezone', 64)->default('Asia/Kuala_Lumpur');
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestampTz('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index()->constrained();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('payload');
            $table->integer('last_activity')->index();
        });
        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('workspace_id');
            $table->foreignUuid('user_id');
            $table->foreign(['workspace_id', 'user_id'])->references(['workspace_id', 'user_id'])->on('workspace_members');
            $table->string('actor', 16);
            $table->string('action', 64);
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['security_events', 'sessions', 'password_reset_tokens', 'user_settings', 'workspace_members', 'workspaces', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
