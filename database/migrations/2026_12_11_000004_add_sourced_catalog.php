<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_type', 20)->default('demo')->index();
            $table->boolean('online_enabled')->default(false);
            $table->string('source_url', 2048)->nullable();
            $table->date('source_checked_on')->nullable();
            $table->string('registration_number', 80)->nullable()->unique();
            $table->string('manufacturer', 255)->nullable();
            $table->string('dosage_form', 255)->nullable();
            $table->string('strength', 255)->nullable();
            $table->text('ingredients')->nullable();
            $table->text('packaging')->nullable();
            $table->text('indications')->nullable();
            $table->text('directions')->nullable();
            $table->text('contraindications')->nullable();
            $table->string('price_kind', 16)->default('simulated');
            $table->date('price_collected_on')->nullable();
            $table->string('image_source_url', 2048)->nullable();
            $table->string('image_license', 100)->nullable();
            $table->string('image_credit', 255)->nullable();
        });

        foreach (['orders', 'consultations'] as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->string('seed_key', 50)->nullable()->unique());
        }
    }

    public function down(): void
    {
        foreach (['orders', 'consultations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['seed_key']);
                $table->dropColumn('seed_key');
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropIndex(['product_type']);
            $table->dropUnique(['registration_number']);
            $table->dropColumn([
                'brand_id', 'product_type', 'online_enabled', 'source_url', 'source_checked_on', 'registration_number',
                'manufacturer', 'dosage_form', 'strength', 'ingredients', 'packaging', 'indications', 'directions',
                'contraindications', 'price_kind', 'price_collected_on', 'image_source_url', 'image_license', 'image_credit',
            ]);
        });
        Schema::dropIfExists('brands');
    }
};
