<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_categories', function (Blueprint $table) {
            $table->enum('area', ['cafe', 'laundry'])
                ->default('cafe')
                ->after('category_name');
        });

        // Existing categories: everything stays Cafe except Laundry/Cleaning groups.
        DB::table('inventory_categories')
            ->whereIn('category_name', [
                'Laundry Supplies',
                'Laundry Packaging',
                'Cleaning Supplies',
            ])
            ->update(['area' => 'laundry']);
    }

    public function down(): void
    {
        Schema::table('inventory_categories', function (Blueprint $table) {
            $table->dropColumn('area');
        });
    }
};
