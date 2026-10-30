<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Una persona (un navegador) que entró por el enlace de un vendedor. Ver App\Support\Referral. */
class ReferralVisit extends Model
{
    protected $fillable = ['referrer_id', 'visitor_key', 'user_id', 'ip_hash', 'user_agent', 'landing', 'visits', 'first_seen_at', 'last_seen_at'];

    protected $casts = ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
