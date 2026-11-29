<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReservation extends Model
{
    use HasFactory;

    public const MAX_ACTIVE_PER_USER = 3;

    public const MIN_WALK_IN_BUFFER_STOCK = 1;

    public const EXPIRATION_HOURS = 48;

    protected $fillable = [
        'user_id',
        'book_id',
        'notes',
        'reserved_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
