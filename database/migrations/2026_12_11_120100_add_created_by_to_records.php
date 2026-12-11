<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['company_documents', 'rental_contracts'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('created_by')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['company_documents', 'rental_contracts'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('created_by');
            });
        }
    }
};
