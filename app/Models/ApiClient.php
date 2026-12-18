<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** api_clients (SDD 4.2): who may call the simulated FHIR API. Only the key's SHA-256 is stored. */
class ApiClient extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $hidden = ['api_key_hash'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_used_at' => 'datetime'];
    }

    public static function hashKey(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    public static function findActiveByKey(string $plainKey): ?self
    {
        return static::where('api_key_hash', static::hashKey($plainKey))->where('is_active', true)->first();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
