<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            if (! Schema::hasColumn('packages', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('location_id')
                    ->constrained('product_categories')
                    ->nullOnDelete();
            }
        });

        $assignments = [
            'PKT-20261204-A101' => 1,
            'PKT-20261204-B204' => 1,
            'PKT-20261203-C309' => 2,
            'PKT-20261202-D412' => 3,
            'PKT-20261204-E515' => 4,
        ];
        foreach ($assignments as $code => $catId) {
            if (DB::table('product_categories')->where('id', $catId)->exists()) {
                DB::table('packages')
                    ->where('package_code', $code)
                    ->whereNull('category_id')
                    ->update(['category_id' => $catId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            if (Schema::hasColumn('packages', 'category_id')) {
                $table->dropConstrainedForeignId('category_id');
            }
        });
    }
};
