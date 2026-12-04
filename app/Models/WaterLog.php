<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterLog extends Model
{
    /**
     * Các thuộc tính được phép gán hàng loạt.
     */
    protected $fillable = [
        'log_date',
        'amount_ml',
    ];

    /**
     * Chuyển đổi kiểu dữ liệu.
     */
    protected function casts(): array
    {
        return [
            'log_date' => 'immutable_date',
            'amount_ml' => 'integer',
        ];
    }

    /**
     * Chuẩn hóa ngày ghi nhận về định dạng Y-m-d.
     */
    protected function logDate(): Attribute
    {
        return Attribute::set(
            fn (string|DateTimeInterface $date) =>
                CarbonImmutable::parse($date)->toDateString()
        );
    }

    /**
     * Nhật ký uống nước thuộc về một người dùng.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}