<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'onboarding')) return;

        Schema::table('users', function (Blueprint $table) {
            // Primeros pasos (broker / desarrolladora) y visita guiada del cliente.
            $table->json('onboarding')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'onboarding')) return;

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('onboarding');
        });
    }
};
