<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_role_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_email');
            $table->string('account_name');
            $table->string('account_email');
            $table->string('previous_role', 32);
            $table->string('new_role', 32);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_role_changes');
    }
};
