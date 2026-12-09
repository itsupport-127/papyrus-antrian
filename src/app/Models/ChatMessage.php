<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['channel', 'user_id', 'body', 'reply_to_id', 'mentions', 'deleted_at'];

    protected function casts(): array
    {
        return ['mentions' => 'array', 'deleted_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
