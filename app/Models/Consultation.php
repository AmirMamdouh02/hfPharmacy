<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'topic', 'for_whom', 'age', 'message', 'attachment', 'contact_method', 'phone',
    'status', 'reply', 'replied_by', 'replied_at',
])]
class Consultation extends Model
{
    /** الصور على الـ disk الخاص (زي الروشتات) */
    public const DISK = 'local';

    public const TOPICS = [
        'medication' => 'bi-capsule',
        'dosage' => 'bi-clock-history',
        'side_effects' => 'bi-exclamation-diamond',
        'alternatives' => 'bi-arrow-left-right',
        'interactions' => 'bi-intersect',
        'chronic' => 'bi-heart-pulse',
        'mother_baby' => 'bi-balloon-heart',
        'skin' => 'bi-droplet',
        'other' => 'bi-chat-dots',
    ];

    public const STATUS_COLORS = ['new' => 'warning', 'in_progress' => 'info', 'answered' => 'success', 'closed' => 'secondary'];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime', 'age' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pharmacist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function getCodeAttribute(): string
    {
        return 'C-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
