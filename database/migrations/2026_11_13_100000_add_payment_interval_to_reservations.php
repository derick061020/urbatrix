<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            // Intervalo de las cuotas de construcción: mensual (por defecto),
            // bimestral, trimestral, cuatrimestral, semestral, anual o hitos.
            if (! Schema::hasColumn('reservations', 'payment_interval')) {
                $table->string('payment_interval', 20)->nullable()->after('payment_installments');
            }
            // Por hitos: [{nombre, fecha}] uno por cuota.
            if (! Schema::hasColumn('reservations', 'payment_milestones')) {
                $table->json('payment_milestones')->nullable()->after('payment_interval');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            foreach (['payment_milestones', 'payment_interval'] as $c) {
                if (Schema::hasColumn('reservations', $c)) $table->dropColumn($c);
            }
        });
    }
};
