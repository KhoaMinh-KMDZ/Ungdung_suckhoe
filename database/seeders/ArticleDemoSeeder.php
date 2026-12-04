<?php

namespace Database\Seeders;

use App\Models\Article;

class ArticleDemoSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $author = $this->demoUser(2, 'coach1@gmail.com');

        Article::query()->firstOrCreate(['slug' => 'bat-dau-voi-nhat-ky-fittrack'], [
            'author_id' => $author->id,
            'category' => 'Hướng dẫn FitTrack',
            'title' => 'Bắt đầu với nhật ký FitTrack',
            'summary' => 'Cách xem lại các bản ghi tập luyện, ăn uống và uống nước trong ứng dụng.',
            'content' => "Mở mục Nhật ký tập luyện để xem buổi tập đã ghi.\n\nDùng Nhật ký ăn uống và Theo dõi uống nước để xem dữ liệu theo ngày. Dashboard tổng hợp các bản ghi của chính bạn.",
            'is_published' => true,
        ]);
    }
}
