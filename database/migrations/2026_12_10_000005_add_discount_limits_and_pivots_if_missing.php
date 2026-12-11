<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: site discount codes: `discount.quantity/min_age/max_age` and the pivot
 * tables behind App\Models\Discount's competitions(), provinces() and cities().
 *
 * INFERRED from model/controller usage; no production schema dump was available.
 * Compare with production before relying on these definitions. Guarded, so it does
 * nothing where the schema already exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['quantity', 'min_age', 'max_age'] as $column) {
            if (!Schema::hasColumn('discount', $column)) {
                Schema::table('discount', function (Blueprint $table) use ($column) {
                    $table->unsignedInteger($column)->nullable(); // null means no limit
                });
            }
        }

        $pivots = [
            'competition_discount' => 'competition_id',
            'discount_province'    => 'province_id',
            'city_discount'        => 'city_id',
        ];
        foreach ($pivots as $name => $related) {
            if (!Schema::hasTable($name)) {
                Schema::create($name, function (Blueprint $table) use ($related) {
                    $table->unsignedBigInteger('discount_id')->index();
                    $table->unsignedBigInteger($related)->index();
                });
            }
        }
    }

    public function down(): void
    {
        // intentionally empty: this may not have created anything, so it must not drop anything
    }
};
