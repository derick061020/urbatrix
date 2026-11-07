<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Administradores que pueden modificar un plan de pagos ya aceptado
            // o firmado (reunión con Miguel e Iriana, 5 nov).
            $table->boolean('can_edit_payment_plan')->default(false)->after('role');
        });

        // De partida, los que estaban en la reunión.
        DB::table('users')->where('role', 'admin')
            ->whereIn('email', ['ilinarez@dunadevelopment.com', 'miguelpva85@gmail.com'])
            ->update(['can_edit_payment_plan' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('can_edit_payment_plan');
        });
    }
};
