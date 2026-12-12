<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'provider_reference_id',
        'applicant_id',
        'status',
        'level_name',
        'consent_confirmed',
        'consent_given_at',
        'result_summary',
        'reviewed_at',
    ];

    protected $casts = [
        'consent_confirmed' => 'boolean',
        'consent_given_at' => 'datetime',
        'result_summary' => 'array',
        'reviewed_at' => 'datetime',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_NEEDS_ATTENTION = 'needs_attention';
    const STATUS_REJECTED = 'rejected';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
