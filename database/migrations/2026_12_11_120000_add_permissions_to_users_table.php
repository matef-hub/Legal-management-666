<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // الأدمن بيدير كل حاجة ومش ممكن حد يشيل عنه الصلاحية غير أدمن تاني
            $table->boolean('is_admin')->default(false)->index();
            // {"company_documents":{"view":true,"create":false,"update":false,"delete":false}, ...}
            $table->json('permissions')->nullable();
            // none | own | all
            $table->string('records_scope', 10)->default('none');
        });

        Schema::table('users', function (Blueprint $table) {
            // SQLite refuses to drop a column that still has an index
            $table->dropIndex(['role']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('viewer')->index();
            $table->dropColumn(['is_admin', 'permissions', 'records_scope']);
        });
    }
};
