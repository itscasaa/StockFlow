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
            if (! Schema::hasColumn('packages', 'location_id')) {
                $table->foreignId('location_id')
                    ->nullable()
                    ->after('warehouse_id')
                    ->constrained('product_locations')
                    ->nullOnDelete();
            }
        });

        // Assign initial rack locations to existing sample packages if present
        $assignments = [
            'PKT-20261204-A101' => 1,
            'PKT-20261204-B204' => 2,
            'PKT-20261203-C309' => 3,
            'PKT-20261202-D412' => 4,
            'PKT-20261204-E515' => 3,
        ];
        foreach ($assignments as $code => $locId) {
            if (DB::table('product_locations')->where('id', $locId)->exists()) {
                DB::table('packages')
                    ->where('package_code', $code)
                    ->whereNull('location_id')
                    ->update(['location_id' => $locId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            if (Schema::hasColumn('packages', 'location_id')) {
                $table->dropConstrainedForeignId('location_id');
            }
        });
    }
};
