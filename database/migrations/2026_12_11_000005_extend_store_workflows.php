<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address', 250)->nullable();
            $table->timestamps();
        });
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 160)->unique();
            $table->string('topic', 100)->nullable();
            $table->text('excerpt');
            $table->text('body');
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::table('categories', fn (Blueprint $table) => $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete());
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('compare_at_price')->nullable();
            $table->json('sale_units')->nullable();
            $table->text('storage_instructions')->nullable();
            $table->string('health_topic', 100)->nullable()->index();
            $table->string('health_topic_source_url', 2048)->nullable();
        });
        Schema::create('product_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });
        Schema::table('users', fn (Blueprint $table) => $table->string('phone', 20)->nullable());
        Schema::table('orders', fn (Blueprint $table) => $table->string('payment_method', 16)->nullable());
        Schema::table('consultations', function (Blueprint $table) {
            $table->string('workflow_status', 24)->default('pending')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
        });
        DB::table('consultations')->whereNotNull('reviewed_at')->update(['workflow_status' => 'answered']);
        Schema::create('consultation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('kind', 24);
            $table->text('body');
            $table->timestamps();
        });
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_returns');
        Schema::dropIfExists('consultation_messages');
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropIndex(['workflow_status']);
            $table->dropColumn('workflow_status');
        });
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('payment_method'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone'));
        Schema::dropIfExists('product_photos');
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropIndex(['health_topic']);
            $table->dropColumn(['compare_at_price', 'sale_units', 'storage_instructions', 'health_topic', 'health_topic_source_url']);
        });
        Schema::table('categories', fn (Blueprint $table) => $table->dropConstrainedForeignId('parent_id'));
        Schema::dropIfExists('articles');
        Schema::dropIfExists('suppliers');
    }
};
