<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Lee un documento de plan de pagos (PDF o imagen) con OpenAI y devuelve las
 * cuotas estructuradas: concepto, tipo, número de cuota, monto y fecha.
 *
 * Usa la Responses API con salida estructurada estricta (json_schema), así el
 * modelo está obligado a devolver exactamente el esquema que esperamos.
 */
class PaymentPlanExtractor
{
    public const SUPPORTED = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    /** Tipos de pago válidos en la tabla `payments`. */
    private const TYPES = ['reservation', 'initial', 'legal', 'installment', 'construction', 'delivery'];

    /**
     * @return array{currency:string, payments:array<int,array{concept:string,type:string,installment_number:?int,amount:float,due_date:?string}>}
     */
    public function extract(UploadedFile $file, ?\Carbon\CarbonInterface $referenceDate = null): array
    {
        $key = config('services.openai.key');
        if (! $key) {
            throw new RuntimeException(__('Falta configurar la clave de OpenAI (OPENAI_API_KEY).'));
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (! in_array($ext, self::SUPPORTED, true)) {
            throw new RuntimeException(__('Formato no admitido. Sube un PDF o una imagen (JPG, PNG, WEBP).'));
        }

        $ref = ($referenceDate ?? now())->format('Y-m-d');
        $b64 = base64_encode(file_get_contents($file->getRealPath()));

        // El documento puede ser un PDF o una imagen; cada uno va con su parte.
        if ($ext === 'pdf') {
            $filePart = [
                'type'      => 'input_file',
                'filename'  => 'plan.pdf',
                'file_data' => 'data:application/pdf;base64,'.$b64,
            ];
        } else {
            $mime = $ext === 'jpg' ? 'jpeg' : $ext;
            $filePart = [
                'type'      => 'input_image',
                'image_url' => 'data:image/'.$mime.';base64,'.$b64,
            ];
        }

        $instructions = 'Eres un asistente de extracción de datos para un CRM inmobiliario. '
            ."Te paso un documento con un plan de pagos/financiamiento de una unidad. "
            ."Extrae TODAS las líneas de pago (reserva, pago inicial, costos legales, cuotas, pago en construcción, pago en entrega, etc.). "
            ."Para cada una devuelve: concepto tal como aparece, tipo, número de cuota si aplica, monto numérico y fecha de vencimiento. "
            ."Convierte los montos a número sin símbolos ni separadores de miles (usa punto decimal). "
            ."Las fechas en formato YYYY-MM-DD. Si el documento solo da plazos relativos (p. ej. 'mes 3', 'a 30 días', 'trimestral'), "
            ."calcula la fecha absoluta tomando como inicio la fecha de referencia {$ref}. "
            ."Si una fecha es realmente imposible de determinar, deja due_date en null. "
            ."No inventes líneas que no estén en el documento. Si un monto no se lee con claridad, estima desde el contexto pero no lo omitas.";

        $schema = [
            'type'                 => 'object',
            'additionalProperties' => false,
            'properties'           => [
                'currency' => ['type' => 'string', 'description' => 'Moneda del plan, p. ej. USD, DOP, EUR.'],
                'payments' => [
                    'type'  => 'array',
                    'items' => [
                        'type'                 => 'object',
                        'additionalProperties' => false,
                        'properties'           => [
                            'concept'            => ['type' => 'string'],
                            'type'               => ['type' => 'string', 'enum' => [...self::TYPES, 'other']],
                            'installment_number' => ['type' => ['integer', 'null']],
                            'amount'             => ['type' => 'number'],
                            'due_date'           => ['type' => ['string', 'null']],
                        ],
                        'required' => ['concept', 'type', 'installment_number', 'amount', 'due_date'],
                    ],
                ],
            ],
            'required' => ['currency', 'payments'],
        ];

        $response = Http::withToken($key)
            ->timeout(120)
            ->acceptJson()
            ->post('https://api.openai.com/v1/responses', [
                'model' => config('services.openai.model', 'gpt-4o'),
                'input' => [
                    [
                        'role'    => 'user',
                        'content' => [
                            ['type' => 'input_text', 'text' => $instructions],
                            $filePart,
                        ],
                    ],
                ],
                'text' => [
                    'format' => [
                        'type'   => 'json_schema',
                        'name'   => 'payment_plan',
                        'strict' => true,
                        'schema' => $schema,
                    ],
                ],
            ]);

        if ($response->failed()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException(__('OpenAI no pudo leer el documento: ').mb_substr((string) $msg, 0, 300));
        }

        $json = $this->readOutputText($response->json());
        $data = json_decode($json, true);
        if (! is_array($data) || ! isset($data['payments']) || ! is_array($data['payments'])) {
            throw new RuntimeException(__('No se pudo interpretar el plan de pagos del documento.'));
        }

        $payments = [];
        foreach ($data['payments'] as $p) {
            $amount = (float) ($p['amount'] ?? 0);
            if ($amount <= 0) {
                continue; // sin monto no es una cuota útil
            }
            $type = in_array(($p['type'] ?? ''), self::TYPES, true) ? $p['type'] : 'installment';
            $date = $p['due_date'] ?? null;
            if ($date !== null) {
                try {
                    $date = Carbon::parse($date)->format('Y-m-d');
                } catch (\Throwable $e) {
                    $date = null;
                }
            }
            $payments[] = [
                'concept'            => trim((string) ($p['concept'] ?? '')) ?: __('Cuota'),
                'type'               => $type,
                'installment_number' => isset($p['installment_number']) ? (int) $p['installment_number'] ?: null : null,
                'amount'             => round($amount, 2),
                'due_date'           => $date,
            ];
        }

        if (empty($payments)) {
            throw new RuntimeException(__('El documento no contenía cuotas con monto que se pudieran leer.'));
        }

        return [
            'currency'  => (string) ($data['currency'] ?? ''),
            'payments'  => $payments,
        ];
    }

    /** Saca el texto de salida del cuerpo de la Responses API. */
    private function readOutputText(array $body): string
    {
        // Atajo que algunas respuestas incluyen.
        if (! empty($body['output_text']) && is_string($body['output_text'])) {
            return $body['output_text'];
        }
        foreach ($body['output'] ?? [] as $item) {
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? '') === 'output_text' && isset($part['text'])) {
                    return (string) $part['text'];
                }
            }
        }
        throw new RuntimeException(__('OpenAI devolvió una respuesta vacía.'));
    }
}
