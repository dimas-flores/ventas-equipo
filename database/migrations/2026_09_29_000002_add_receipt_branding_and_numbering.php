<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('icon')->nullable()->after('logo');
            $table->string('receipt_series', 4)->default('B001')->after('nit_ruc');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('document_series', 4)->nullable()->after('id');
            $table->unsignedBigInteger('document_number')->nullable()->after('document_series');
            $table->string('currency', 3)->default('PEN')->after('tax');
        });

        DB::table('sales')->update([
            'document_series' => 'B001',
            'document_number' => DB::raw('id'),
        ]);

        Schema::table('sales', function (Blueprint $table) {
            $table->unique(['document_series', 'document_number']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['document_series', 'document_number']);
            $table->dropColumn(['document_series', 'document_number', 'currency']);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['icon', 'receipt_series']);
        });
    }
};
