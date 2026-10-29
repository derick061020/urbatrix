<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Recoloca los campos de los clientes importados de Bitrix. El importador leía
 * a partir de «Broker» tres columnas de más: el broker guardaba el proyecto, la
 * agencia la nacionalidad, y así hasta el cónyuge. La fila original está en
 * users.crm_raw, así que se vuelve a leer de ahí. Ojo: MySQL guarda ese JSON
 * con las claves reordenadas, así que se busca por nombre de columna, con el
 * orden real de la cabecera del CSV de Bitrix (database/data/clientes.csv).
 *
 * Sólo cambia un campo si aún tiene el valor mal importado (o está vacío): lo
 * que alguien haya corregido a mano se respeta. Además, las reservas sin broker
 * ni agencia heredan las del cliente.
 *
 *   php artisan clients:fix-crm-fields            # ensayo: sólo cuenta
 *   php artisan clients:fix-crm-fields --apply
 */
class FixCrmFields extends Command
{
    protected $signature = 'clients:fix-crm-fields {--apply : Guardar los cambios} {--csv= : CSV de Bitrix del que leer la cabecera}';

    protected $description = 'Recoloca broker, agencia y demás campos de Bitrix desplazados en la importación';

    /** Campo => columna correcta del export (la mala era tres más). */
    private const MAP = [
        'broker' => 60, 'agency' => 61, 'document_number' => 62, 'project' => 63,
        'nationality' => 64, 'age' => 65, 'city' => 66, 'document_type' => 67,
        'document_issue_date' => 68, 'document_issue_place' => 69, 'marital_status' => 70,
        'gender' => 71, 'birth_place' => 72, 'country_residence' => 73, 'address' => 74,
        'province' => 75, 'sector' => 76, 'country_address' => 77, 'building' => 78,
        'apartment' => 79, 'postal_code' => 80, 'profession' => 81, 'occupation' => 82,
        'depends_on_third' => 83, 'spouse_name' => 88, 'spouse_nationality' => 89,
        'spouse_document' => 90,
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $csv = $this->option('csv') ?: database_path('data/clientes.csv');
        if (! is_readable($csv) || ! ($fh = fopen($csv, 'r'))) {
            $this->error("No se puede leer la cabecera de $csv");
            return self::FAILURE;
        }
        $header = array_map(fn ($h) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), fgetcsv($fh) ?: []);
        fclose($fh);
        if (($header[60] ?? '') !== 'Broker' || ($header[61] ?? '') !== 'Agencia') {
            $this->error('La cabecera no tiene «Broker» y «Agencia» en las columnas 60 y 61.');
            return self::FAILURE;
        }
        $users = 0; $fields = 0; $kept = 0; $res = 0;

        DB::transaction(function () use ($apply, $header, &$users, &$fields, &$kept, &$res) {
            User::whereNotNull('crm_raw')->chunkById(500, function ($chunk) use ($apply, $header, &$users, &$fields, &$kept, &$res) {
                foreach ($chunk as $user) {
                    $byName = (array) $user->crm_raw;
                    if (array_is_list($byName)) {
                        $raw = $byName;
                    } else {
                        $raw = array_map(fn ($h) => $byName[$h] ?? '', $header);
                    }
                    if (count($raw) < 94) continue;
                    $changed = false;
                    foreach (self::MAP as $field => $i) {
                        $good  = $this->fix($raw[$i] ?? '');
                        $wrong = $this->fix($raw[$i + 3] ?? '');
                        $now   = trim((string) $user->getAttribute($field));
                        if ($now === $good) continue;
                        if ($now !== '' && $now !== $wrong) { $kept++; continue; }
                        $user->setAttribute($field, $good !== '' ? $good : null);
                        $changed = true; $fields++;
                    }
                    if ($changed) {
                        $users++;
                        if ($apply) $user->saveQuietly();
                    }

                    // Reservas del cliente sin origen: el de su ficha de Bitrix.
                    $broker = $this->fix($raw[60] ?? ''); $agency = $this->fix($raw[61] ?? '');
                    if ($broker === '' && $agency === '') continue;
                    foreach (Reservation::where('user_id', $user->id)->get() as $r) {
                        $upd = array_filter([
                            'broker_name' => blank($r->broker_name) && $broker !== '' ? $broker : null,
                            'agency'      => blank($r->agency) && $agency !== '' ? $agency : null,
                        ]);
                        if (! $upd) continue;
                        $res++;
                        if ($apply) $r->update($upd);
                    }
                }
            });
        });

        $this->info(($apply ? 'Corregido' : 'Ensayo') . ": $users clientes, $fields campos, $res reservas con broker/agencia. $kept campos editados a mano se dejan como están.");
        if (! $apply) $this->line('Para guardar: php artisan clients:fix-crm-fields --apply');

        return self::SUCCESS;
    }

    private function fix(?string $s): string
    {
        $s = trim((string) $s);
        if ($s !== '' && (str_contains($s, 'Ã') || str_contains($s, 'Â'))) {
            $converted = @mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
            if ($converted !== false && $converted !== '') $s = $converted;
        }

        return $s;
    }
}
