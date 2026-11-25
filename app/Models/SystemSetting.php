<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stored system setting. Read and written only through
 * App\Services\SystemSettings, which encodes the value and encrypts secrets;
 * `value` is hidden so a secret can never leak through serialization.
 */
#[Fillable(['key', 'value'])]
#[Hidden(['value'])]
class SystemSetting extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }
}
