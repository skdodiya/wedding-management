<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationGeneration extends Model
{
    protected $fillable = [
        'invitation_id',
        'invitation_name',
        'image_path',
        'generated_by',
    ];

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}
