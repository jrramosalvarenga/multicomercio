<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('whatsapp', 30)->nullable()->after('phone');
            $table->string('facebook', 255)->nullable()->after('whatsapp');
            $table->string('instagram', 255)->nullable()->after('facebook');
            $table->string('website', 255)->nullable()->after('instagram');
            $table->string('invoice_footer', 500)->nullable()->after('website');
            $table->decimal('tax_rate', 5, 2)->default(15)->after('invoice_footer');
            $table->string('invoice_prefix', 10)->default('FAC')->after('tax_rate');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['whatsapp','facebook','instagram','website','invoice_footer','tax_rate','invoice_prefix']);
        });
    }
};
