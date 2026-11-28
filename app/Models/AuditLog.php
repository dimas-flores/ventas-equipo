<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'event_type',
        'action',
        'route_name',
        'method',
        'path',
        'status_code',
        'user_identifier',
        'ip_address',
        'browser',
        'platform',
        'device',
        'session_hash',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'status_code' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getEventLabelAttribute(): string
    {
        return match ($this->event_type) {
            'login_success' => 'Inicio de sesión',
            'login_failed' => 'Acceso fallido',
            'login_blocked' => 'Acceso bloqueado',
            'logout' => 'Cierre de sesión',
            default => 'Movimiento',
        };
    }
}
