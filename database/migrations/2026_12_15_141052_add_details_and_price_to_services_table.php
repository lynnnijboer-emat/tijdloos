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
        Schema::table('services', function (Blueprint $table) {
            $table->string('details_heading')->nullable()->after('description');
            $table->longText('details')->nullable()->after('details_heading');
            $table->string('price_title')->nullable()->after('features');
            $table->string('price_subtitle')->nullable()->after('price_title');
            $table->decimal('price', 8, 2)->nullable()->after('price_subtitle');
            $table->json('price_features')->nullable()->after('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['details_heading', 'details', 'price_title', 'price_subtitle', 'price', 'price_features']);
        });
    }
};
