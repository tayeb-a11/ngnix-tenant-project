<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
 public function up(): void
    {
        Schema::table('tenant_projects', function (Blueprint $table) {
            $table->dateTime('subscription_expire_at')->nullable()->after('updated_at');
        });
    }
    /**
     * Reverse the migrations.
     */

  public function down(): void
    {
        Schema::table('tenant_projects', function (Blueprint $table) {
            $table->dropColumn('subscription_expire_at');
        });
    }
};
