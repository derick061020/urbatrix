<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'first_name',
    'last_name',
    'email',
    'extra_emails',
    'password',
    'role',
    'last_seen',
    'google_id',
    'apple_id',
    'avatar',
    'phone',
    'country',
    'verification_status',
    'kyc_id_document',
    'kyc_id_document_back',

    'crm_id',
    'position',
    'company',
    'contact_type',
    'responsible',
    'broker',
    'agency',
    'project',

    'birthdate',
    'document_type',
    'document_number',
    'document_issue_date',
    'document_issue_place',
    'nationality',
    'age',
    'marital_status',
    'gender',
    'birth_place',

    'profession',
    'occupation',
    'depends_on_third',

    'address',
    'city',
    'province',
    'sector',
    'country_residence',
    'country_address',
    'building',
    'apartment',
    'postal_code',

    'spouse_name',
    'spouse_nationality',
    'spouse_document',

    'crm_raw',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'first_name', 'last_name', 'email', 'extra_emails', 'password', 'role',
        'last_seen', 'google_id', 'apple_id', 'avatar',
        'phone', 'country', 'verification_status', 'kyc_id_document', 'kyc_id_document_back',
        // Proyecto por el que el cliente está interesado (ver migración 2026-10-08).
        'project_id',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_seen' => 'datetime',
            // 2FA: el secreto y los códigos se guardan cifrados en la BD.
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'crm_raw' => 'array',
            'referred_at' => 'datetime',
            // Correos adicionales (sólo contacto; el principal sigue siendo `email`).
            'extra_emails' => 'array',
            // Primeros pasos / visita guiada (App\Support\Onboarding).
            'onboarding' => 'array',
            'can_edit_payment_plan' => 'boolean',
        ];
    }

    /* ========================= Correos adicionales ========================= */

    /**
     * Correos adicionales normalizados: sin vacíos, sin duplicados y sin el
     * correo principal. Son sólo dato de contacto — el sistema envía siempre
     * al correo principal.
     */
    public function extraEmails(): array
    {
        return static::normalizeExtraEmails($this->extra_emails, $this->email);
    }

    /** Nombre comparable: sin tildes, mayúsculas ni espacios de más. */
    public static function nameKey(?string $name): string
    {
        return preg_replace('/\s+/', ' ', trim(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii((string) $name))));
    }

    /**
     * Cliente ya dado de alta con alguno de esos correos (principal o
     * adicional) o con el mismo nombre completo. Para no registrarlo dos veces.
     */
    public static function findDuplicateClient(?string $name, array $emails): ?self
    {
        $emails = array_values(array_filter(array_map(fn ($e) => \Illuminate\Support\Str::lower(trim((string) $e)), $emails)));
        $key = static::nameKey($name);
        if (! $emails && $key === '') return null;

        return static::where('role', 'user')->get()->first(function (self $u) use ($emails, $key) {
            $mine = array_map(fn ($e) => \Illuminate\Support\Str::lower($e), $u->allEmails());
            $full = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));

            return array_intersect($emails, $mine)
                || ($key !== '' && in_array($key, [static::nameKey($u->name), static::nameKey($full)], true));
        });
    }

    /** Correo principal + adicionales, en ese orden. */
    public function allEmails(): array
    {
        return array_values(array_filter(array_merge([$this->email], $this->extraEmails())));
    }

    /**
     * Limpia una lista de correos adicionales: recorta, pasa a minúsculas,
     * descarta vacíos/duplicados y quita el correo principal si viene repetido.
     */
    public static function normalizeExtraEmails($emails, ?string $primary = null): array
    {
        $list = collect(is_array($emails) ? $emails : [])
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter()
            ->unique();

        if ($primary) {
            $list = $list->reject(fn ($e) => $e === strtolower(trim($primary)));
        }

        return $list->values()->all();
    }

    /* ============================ 2FA / TOTP ============================ */

    /** ¿El usuario tiene la autenticación de dos factores activa y confirmada? */
    public function hasTwoFactorEnabled(): bool
    {
        return ! is_null($this->two_factor_secret)
            && ! is_null($this->two_factor_confirmed_at);
    }

    /** Devuelve los códigos de respaldo aún disponibles. */
    public function recoveryCodes(): array
    {
        return $this->two_factor_recovery_codes ?? [];
    }

    /** Genera un nuevo lote de 8 códigos de respaldo (formato XXXX-XXXX). */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        return collect(range(1, $count))->map(function () {
            return strtoupper(\Illuminate\Support\Str::random(4) . '-' . \Illuminate\Support\Str::random(4));
        })->all();
    }

    /**
     * Consume un código de respaldo (si coincide) eliminándolo del lote.
     * Devuelve true si el código era válido.
     */
    public function consumeRecoveryCode(string $code): bool
    {
        $code  = strtoupper(trim($code));
        $codes = $this->recoveryCodes();
        $index = array_search($code, array_map('strtoupper', $codes), true);
        if ($index === false) {
            return false;
        }
        unset($codes[$index]);
        $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
        return true;
    }

    public function getIsAdminAttribute(): bool
    {
        // «viewer» ve el panel como un admin; ReadOnlyViewer le bloquea las escrituras.
        return in_array($this->role, ['admin', 'viewer'], true);
    }

    /** Acceso de solo lectura al panel (p. ej. finanzas, auditoría). */
    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    /** Puede modificar un plan de pagos ya aceptado o firmado (y dar ese permiso). */
    public function canEditPaymentPlan(): bool
    {
        return $this->role === 'admin' && (bool) $this->can_edit_payment_plan;
    }

    /** Vendedor por cuyo enlace (/r/{código}) llegó el cliente. Ver App\Support\Referral. */
    public function referrer()
    {
        return $this->belongsTo(self::class, 'referred_by');
    }

    /** Código del enlace personal de un broker o vendedor; se crea la primera vez que se pide. */
    public function referralCode(): string
    {
        if ($this->referral_code) return $this->referral_code;
        $base = \Illuminate\Support\Str::slug($this->name ?: strtok((string) $this->email, '@')) ?: 'vendedor';
        $base = \Illuminate\Support\Str::limit($base, 40, '');
        $code = $base;
        while (static::where('referral_code', $code)->where('id', '!=', $this->id)->exists()) {
            $code = $base . '-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4));
        }
        $this->forceFill(['referral_code' => $code])->saveQuietly();

        return $code;
    }

    /** Ficha de alta (sólo brokers que se registran solos; los que da de alta el admin no la tienen). */
    public function brokerProfile()
    {
        return $this->hasOne(\App\Models\BrokerProfile::class);
    }

    public function isBroker(): bool
    {
        return $this->role === 'broker';
    }

    public function assignedUnits()
    {
        return $this->belongsToMany(Unit::class, 'broker_unit')->withTimestamps();
    }

    /**
     * Proyecto por el que el cliente está interesado.
     *
     * Ojo: la columna `project` (varchar) es otra cosa — viene del CRM anterior
     * y guarda ciudades. La relación buena es esta.
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function brokerDocuments()
    {
        return $this->hasMany(BrokerDocument::class)->latest();
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function hasActiveReservation(): bool
    {
        return $this->reservations()
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereRaw('LOWER(status) <> ?', ['cancelled']);
            })
            ->exists();
    }

    public function postAuthRedirectPath(): string
    {
        if ($this->role === 'broker') {
            return '/broker';
        }
        return $this->hasActiveReservation() ? '/dashboard' : '/';
    }

    public function hasKycDocument(): bool
    {
        if (! $this->kyc_id_document) return false;
        return \Illuminate\Support\Facades\Storage::disk('public')->exists($this->kyc_id_document);
    }

    public function hasKycDocumentBack(): bool
    {
        if (! $this->kyc_id_document_back) return false;
        return \Illuminate\Support\Facades\Storage::disk('public')->exists($this->kyc_id_document_back);
    }

    public function isPendingVerification(): bool
    {
        return $this->verification_status === 'pending';
    }

    public function isApproved(): bool
    {
        return ($this->verification_status ?? 'approved') === 'approved';
    }
}
