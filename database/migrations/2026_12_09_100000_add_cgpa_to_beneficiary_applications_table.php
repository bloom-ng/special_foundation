<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiary_applications', function (Blueprint $table) {
            // Stored as typed (e.g. "4.25/5.00") because the scale varies by institution.
            $table->string('cgpa', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('beneficiary_applications', function (Blueprint $table) {
            $table->dropColumn('cgpa');
        });
    }
};
