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
        Schema::table('internal_assigns', function (Blueprint $table) {
            $table->string('refund_sequences')->nullable()->after('missing_packages');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('internal_assigns', function (Blueprint $table) {
            $table->dropColumn('refund_sequences');
        });
    }
};
