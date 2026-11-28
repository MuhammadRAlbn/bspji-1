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
        Schema::table('zona_integritas_pengaduans', function (Blueprint $table) {
            $table->string('privacy_notice_version')->nullable();
            $table->timestamp('privacy_notice_accepted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('zona_integritas_pengaduans', function (Blueprint $table) {
            $table->dropColumn(['privacy_notice_version', 'privacy_notice_accepted_at']);
        });
    }
};
