<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_budgets', function (Blueprint $table) {
            $table->id('budget_id');

            $table->enum('area', ['cafe', 'laundry'])->unique();
            $table->enum('period', ['weekly', 'monthly']);
            $table->decimal('amount', 12, 2)->default(0);

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users', 'id')
                ->nullOnDelete();

            $table->timestamps();
        });

        $now = now();

        DB::table('area_budgets')->insert([
            ['area' => 'cafe', 'period' => 'weekly', 'amount' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['area' => 'laundry', 'period' => 'monthly', 'amount' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('area_budgets');
    }
};
