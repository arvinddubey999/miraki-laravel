<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_offers', function (Blueprint $table) {
            if (!Schema::hasColumn('promo_offers', 'scope')) {
                $table->string('scope', 20)->default('CATEGORY')->after('get_qty'); // CATEGORY, ALL
            }
            if (!Schema::hasColumn('promo_offers', 'show_header_badge')) {
                $table->boolean('show_header_badge')->default(true)->after('target_category_slug');
            }
        });
    }

    public function down(): void
    {
        Schema::table('promo_offers', function (Blueprint $table) {
            if (Schema::hasColumn('promo_offers', 'show_header_badge')) {
                $table->dropColumn('show_header_badge');
            }
            if (Schema::hasColumn('promo_offers', 'scope')) {
                $table->dropColumn('scope');
            }
        });
    }
};
