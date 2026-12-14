<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Покупка (заказ) платного рецепта / мастер-класса */
class Purchase extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';

    /** Подписи статусов для админ-панели */
    public const STATUS_LABELS = [
        self::STATUS_PAID => 'оплачено',
        self::STATUS_PENDING => 'не оплачено',
        self::STATUS_FAILED => 'ошибка оплаты',
        self::STATUS_EXPIRED => 'истекло время на оплату',
    ];

    /** Время на оплату заказа (минуты) */
    public const PAYMENT_TIME_MINUTES = 1;

    protected $fillable = ['user_id', 'recipe_id', 'total_amount', 'status', 'paid_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'total_amount' => 'float',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class)->withTrashed();
    }

    /** Все неоплаченные заказы, у которых вышло время, помечаем как expired */
    public static function expireOverdue(): void
    {
        self::where('status', self::STATUS_PENDING)
            ->where('expires_at', '<', now())
            ->update(['status' => self::STATUS_EXPIRED]);
    }

    /** Заказ можно удалить из админки только при ошибке оплаты или истёкшем времени */
    public function canBeDeleted(): bool
    {
        return in_array($this->status, [self::STATUS_FAILED, self::STATUS_EXPIRED], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
