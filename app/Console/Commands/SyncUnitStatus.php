<?php

namespace App\Console\Commands;

use App\Models\Unit;
use App\Support\EstadoUnidad;
use Illuminate\Console\Command;

/** Pone al día el estado de las unidades según lo pagado (vendida / reservada). */
class SyncUnitStatus extends Command
{
    protected $signature = 'units:sync-status {--dry : Sólo enseña lo que cambiaría}';
    protected $description = 'Vendida si pagó el down payment; reservada si sólo pagó la reserva';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry');
        $cambios = [];
        foreach (Unit::orderBy('id')->get() as $u) {
            $c = EstadoUnidad::calcular($u);
            $r = EstadoUnidad::sincronizar($u, ! $dry);
            if ($r) {
                $cambios[] = [$u->id, $u->name, $r[0], $r[1], number_format($c['pagado'], 2), number_format($c['objetivo'], 2), $c['reserva']?->reservation_code];
            }
        }
        $this->table(['id', 'unidad', 'antes', 'después', 'pagado', 'inicial pactado', 'reserva'], $cambios);
        $this->info(($dry ? 'Cambiarían ' : 'Cambiadas ').count($cambios).' unidades.');
        return self::SUCCESS;
    }
}
