<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WeightLogFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeightLog extends Model
{
    /** @use HasFactory<WeightLogFactory> */
    use HasFactory;

    protected $fillable = ['log_date', 'weight_kg', 'note'];

    protected function casts(): array
    {
        return [
            'log_date' => 'immutable_date',
            'weight_kg' => 'decimal:1',
        ];
    }

    protected function logDate(): Attribute
    {
        // Giữ Y-m-d trong SQLite để khớp khóa theo ngày trên MySQL.
        return Attribute::set(fn (string|DateTimeInterface $date) => CarbonImmutable::parse($date)->toDateString());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
