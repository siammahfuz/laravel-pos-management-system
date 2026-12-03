<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('client_token', 64)->nullable()->unique()->after('invoice_no');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('client_token', 64)->nullable()->unique()->after('reference_no');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->string('client_token', 64)->nullable()->unique()->after('reference_no');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropUnique(['client_token']);
            $table->dropColumn('client_token');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['client_token']);
            $table->dropColumn('client_token');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['client_token']);
            $table->dropColumn('client_token');
        });
    }
};
