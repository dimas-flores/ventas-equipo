<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('business_activity')->nullable()->after('nit_ruc');
            $table->string('website')->nullable()->after('email');
            $table->string('mobile')->nullable()->after('phone');
            $table->string('district')->nullable()->after('address');
            $table->string('province')->nullable()->after('district');
            $table->string('department')->nullable()->after('province');
            $table->string('country')->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn([
                'business_activity',
                'website',
                'mobile',
                'district',
                'province',
                'department',
                'country',
            ]);
        });
    }
};
