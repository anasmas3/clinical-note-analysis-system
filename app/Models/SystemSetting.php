<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * system_settings (SDD 4.2). Read values through App\Services\SettingsService.
 */
class SystemSetting extends Model
{
    protected $primaryKey = 'setting_key';
    protected $keyType = 'string';
    public $incrementing = false;

    const CREATED_AT = null;

    protected $fillable = ['setting_key', 'setting_value', 'description', 'updated_by'];

    /** The Admin who last changed it (FR-10). */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
