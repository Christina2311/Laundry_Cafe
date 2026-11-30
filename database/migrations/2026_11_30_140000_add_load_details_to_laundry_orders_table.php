<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laundry_orders', function (Blueprint $table) {
            // Null for laundry orders made before this change.
            $table->enum('service_mode', ['drop_off', 'self_service'])
                ->nullable()
                ->after('customer_name');

            $table->string('basket_tag', 10)->nullable()->after('service_mode');

            $table->decimal('load_weight', 6, 2)->nullable()->after('basket_tag');

            $table->index('basket_tag');
        });
    }

    public function down(): void
    {
        Schema::table('laundry_orders', function (Blueprint $table) {
            $table->dropIndex(['basket_tag']);
            $table->dropColumn(['service_mode', 'basket_tag', 'load_weight']);
        });
    }
};
