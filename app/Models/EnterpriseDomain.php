<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A white-label / member domain the root host authorized for an enterprise (the enterprise is a license). */
class EnterpriseDomain extends Model
{
    public const APPROVED = 'approved';

    public const REVOKED = 'revoked';

    /** The add-on code whose presence makes a main license an enterprise. */
    public const ENTERPRISE_ADDON = 'enterprise_connect';

    protected $table = 'enterprise_authorized_domains';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
