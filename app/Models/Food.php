<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Food extends Model
{
    use HasFactory;

    // Tên bảng thực tế trong database.
    // Khai báo rõ vì Laravel có thể suy luận Food thành food.
    protected $table = 'foods';

    // Những thuộc tính được phép thêm và cập nhật hàng loạt.
    protected $fillable = [
        'name',
        'category',
        'unit',
        'calories',
        'protein',
        'carb',
        'fat',
        'image',
        'is_active',
    ];

    // Chuyển trạng thái thành kiểu boolean khi đọc dữ liệu.
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Một thực phẩm có thể xuất hiện trong nhiều nhật ký ăn uống.
     */
    public function mealLogs(): HasMany
    {
        return $this->hasMany(MealLog::class);
    }
}
