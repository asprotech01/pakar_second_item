
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('mobile_api_id')->nullable()->change();

            $table->string('catalog_key')->nullable()->unique();
            $table->string('data_source', 30)->default('legacy');

            $table->json('specification_sources')->nullable();
            $table->json('capabilities')->nullable();

            $table->timestamp('specifications_verified_at')->nullable();
        });

        DB::table('devices')
            ->whereNotNull('mobile_api_id')
            ->update([
                'data_source' => 'mobile_api',
            ]);

        Schema::table('market_values', function (Blueprint $table) {
            $table->string('data_source', 30)->default('legacy');

            $table->json('source_references')->nullable();

            $table->unsignedInteger('sample_count')->nullable();

            $table->string('valuation_method', 50)->nullable();

            $table->timestamp('expires_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('devices')->whereNull('mobile_api_id')->exists()) {
            throw new \RuntimeException(
                'Rollback tidak dapat dilakukan karena terdapat perangkat tanpa MobileAPI ID.'
            );
        }

        Schema::table('market_values', function (Blueprint $table) {
            $table->dropColumn([
                'data_source',
                'source_references',
                'sample_count',
                'valuation_method',
                'expires_at',
            ]);
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->dropUnique(['catalog_key']);

            $table->dropColumn([
                'catalog_key',
                'data_source',
                'specification_sources',
                'capabilities',
                'specifications_verified_at',
            ]);

            $table->string('mobile_api_id')->nullable(false)->change();
        });
    }
};
