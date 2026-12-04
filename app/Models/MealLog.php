<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealLog extends Model
{
    use HasFactory;

    /**
     * Các thuộc tính được phép gán hàng loạt.
     */
    protected $fillable = [
        'food_id',
        'log_date',
        'meal_type',
        'quantity_g',
        'unit_at_log',
        'calories',
        'protein',
        'carb',
        'fat',
    ];

    /**
     * Chuyển đổi kiểu dữ liệu của các thuộc tính.
     */
    protected $casts = [
        'log_date' => 'date',
        'quantity_g' => 'decimal:1',
        'calories' => 'decimal:2',
        'protein' => 'decimal:2',
        'carb' => 'decimal:2',
        'fat' => 'decimal:2',
    ];

    /**
     * Nhật ký ăn uống thuộc về một người dùng.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Nhật ký ăn uống liên kết với một thực phẩm.
     */
    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}