<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pharmacist_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 24);
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::table('order_returns', function (Blueprint $table) {
            $table->json('requested_items')->nullable();
            $table->json('received_items')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_returns', fn (Blueprint $table) => $table->dropColumn(['requested_items', 'received_items']));
        Schema::dropIfExists('consultation_assignments');
    }
};
