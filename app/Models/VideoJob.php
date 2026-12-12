<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'provider_job_id',
        'source_image_path',
        'prompt',
        'motion_preset',
        'consent_confirmed',
        'ai_generated',
        'status',
        'output_url',
        'thumbnail_url',
        'error_message',
    ];

    protected $casts = [
        'consent_confirmed' => 'boolean',
        'ai_generated' => 'boolean',
    ];

    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
