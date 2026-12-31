<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invitation extends Model
{
    protected $fillable = [
        'wedding_id',
        'guest_id',
        'invitation_template_id',
        'invitation_name',
        'image_path',
        'generation_status',
        'generation_error',
        'generated_at',
        'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(InvitationTemplate::class, 'invitation_template_id');
    }

    public function generations(): HasMany
    {
        return $this->hasMany(InvitationGeneration::class);
    }

    public function sendLogs(): HasMany
    {
        return $this->hasMany(InvitationSendLog::class);
    }
}
