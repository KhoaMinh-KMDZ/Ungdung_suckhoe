<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MuscleGroup;
use App\Models\Exercise;

class WorkoutCatalogSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function seedDemo(): void
    {
        $groups = [
            'Ngực' => 'Nhóm cơ ngực lớn, ngực nhỏ',
            'Lưng' => 'Cơ xô, cơ thang, lưng dưới',
            'Vai' => 'Cơ delta trước, giữa và sau',
            'Tay' => 'Cơ tay trước và tay sau',
            'Chân' => 'Đùi trước, đùi sau, mông và bắp chân',
            'Bụng' => 'Cơ bụng và cơ lõi',
            'Cardio' => 'Các bài tập tim mạch',
            'Yoga & Giãn cơ' => 'Các bài tập linh hoạt và thăng bằng',
        ];

        $exercises = [
            'Ngực' => [
                ['Hít đất (Push-up)', 'beginner', 'Không dụng cụ', 7.00, 'Chống tay rộng bằng vai, hạ ngực rồi đẩy lên, giữ thân thẳng.'],
                ['Đẩy ngực tạ đòn (Bench Press)', 'intermediate', 'Tạ đòn, ghế phẳng', 6.00, 'Nằm ghế, hạ tạ về phía ngực rồi đẩy lên.'],
                ['Đẩy ngực tạ đơn ghế dốc', 'intermediate', 'Tạ đơn, ghế dốc', 5.50, 'Nằm trên ghế dốc, đẩy hai tạ lên rồi hạ có kiểm soát.'],
                ['Ép ngực máy (Pec Deck)', 'beginner', 'Máy Pec Deck', 4.50, 'Ngồi thẳng lưng, ép hai tay về trước ngực.'],
            ],
            'Lưng' => [
                ['Kéo xà (Pull-up)', 'advanced', 'Xà đơn', 8.00, 'Nắm xà, kéo người lên rồi hạ xuống có kiểm soát.'],
                ['Kéo cáp ngồi (Seated Row)', 'beginner', 'Máy cáp', 5.00, 'Ngồi thẳng, kéo tay cầm về bụng và siết bả vai.'],
                ['Deadlift', 'advanced', 'Tạ đòn', 8.50, 'Giữ lưng trung tính, nâng tạ bằng cách duỗi hông và gối.'],
                ['Chèo tạ đơn một tay', 'intermediate', 'Tạ đơn, ghế', 5.50, 'Một tay chống ghế, tay còn lại kéo tạ về phía hông.'],
            ],
            'Vai' => [
                ['Đẩy vai tạ đơn', 'intermediate', 'Tạ đơn', 5.50, 'Ngồi thẳng, đẩy tạ lên qua đầu rồi hạ về ngang vai.'],
                ['Nâng tạ đơn sang ngang (Lateral Raise)', 'beginner', 'Tạ đơn', 4.00, 'Nâng hai tay sang ngang đến ngang vai rồi hạ chậm.'],
                ['Đẩy vai tạ đòn (Overhead Press)', 'advanced', 'Tạ đòn', 6.00, 'Đứng thẳng, đẩy tạ từ vai lên qua đầu.'],
                ['Face Pull', 'beginner', 'Dây cáp', 4.00, 'Kéo dây cáp về phía mặt, khuỷu tay mở sang hai bên.'],
            ],
            'Tay' => [
                ['Cuốn tạ đơn tay trước (Bicep Curl)', 'beginner', 'Tạ đơn', 4.00, 'Giữ khuỷu sát thân, cuốn tạ lên rồi hạ chậm.'],
                ['Cuốn tạ đòn EZ', 'intermediate', 'Tạ đòn EZ', 4.50, 'Cuốn thanh EZ lên phía ngực và hạ có kiểm soát.'],
                ['Hít xà kép tay sau (Dips ghế)', 'beginner', 'Ghế', 5.50, 'Chống tay lên ghế chắc chắn, gập khuỷu rồi đẩy người lên.'],
                ['Đẩy tay sau dây cáp (Triceps Pushdown)', 'beginner', 'Dây cáp', 4.00, 'Giữ khuỷu gần thân, duỗi tay để đẩy dây cáp xuống.'],
            ],
            'Chân' => [
                ['Squat không tạ', 'beginner', 'Không dụng cụ', 6.00, 'Đứng chân rộng bằng vai, hạ hông rồi đứng lên.'],
                ['Squat tạ đòn', 'advanced', 'Tạ đòn, giá squat', 8.00, 'Đặt tạ trên lưng trên, hạ hông rồi đứng lên có kiểm soát.'],
                ['Lunge', 'intermediate', 'Không dụng cụ', 6.50, 'Bước một chân về trước, hạ gối sau rồi trở lại.'],
                ['Đạp đùi máy (Leg Press)', 'beginner', 'Máy Leg Press', 6.00, 'Đẩy bàn đạp lên và hạ chậm trong tầm kiểm soát.'],
                ['Nâng bắp chân (Calf Raise)', 'beginner', 'Không dụng cụ', 3.50, 'Kiễng gót lên cao rồi hạ chậm.'],
            ],
            'Bụng' => [
                ['Plank', 'beginner', 'Thảm', 4.00, 'Chống khuỷu tay, giữ thân thẳng và siết bụng.'],
                ['Gập bụng (Crunch)', 'beginner', 'Thảm', 4.50, 'Nằm ngửa, dùng cơ bụng nâng nhẹ vai khỏi thảm.'],
                ['Nâng chân treo xà', 'advanced', 'Xà đơn', 5.50, 'Treo người trên xà, nâng chân rồi hạ có kiểm soát.'],
                ['Russian Twist', 'intermediate', 'Thảm', 5.00, 'Ngồi hơi ngả thân, xoay chậm sang hai bên.'],
                ['Mountain Climber', 'intermediate', 'Thảm', 9.00, 'Giữ tư thế chống tay, luân phiên đưa gối về phía ngực.'],
            ],
            'Cardio' => [
                ['Chạy bộ', 'intermediate', 'Giày chạy', 10.00, 'Chạy với tốc độ vừa phải và giữ nhịp thở đều.'],
                ['Đạp xe', 'beginner', 'Xe đạp', 8.00, 'Đạp với nhịp đều ở mức gắng sức phù hợp.'],
                ['Nhảy dây', 'intermediate', 'Dây nhảy', 12.00, 'Nhảy nhẹ và dùng cổ tay xoay dây.'],
                ['Burpee', 'advanced', 'Không dụng cụ', 11.00, 'Hạ người, chống tay, đưa chân về sau rồi đứng lên và bật nhẹ.'],
                ['Đi bộ nhanh', 'beginner', 'Giày thể thao', 5.00, 'Đi nhanh, vung tay tự nhiên và giữ lưng thẳng.'],
                ['Bơi lội', 'intermediate', 'Hồ bơi', 9.00, 'Bơi sải với nhịp thở đều.'],
            ],
            'Yoga & Giãn cơ' => [
                ['Yoga chào mặt trời', 'beginner', 'Thảm', 4.00, 'Phối hợp động tác vươn tay, gập người và plank với nhịp thở.'],
                ['Giãn cơ toàn thân', 'beginner', 'Thảm', 2.50, 'Giãn lần lượt bắp chân, đùi, tay và lưng trong tầm thoải mái.'],
                ["Tư thế đứa trẻ (Child's Pose)", 'beginner', 'Thảm', 2.00, 'Quỳ, đưa hông về gót chân, cúi thân và thở chậm.'],
                ['Pilates cơ bản', 'beginner', 'Thảm', 3.50, 'Nằm ngửa, co gối rồi từ từ nâng và hạ hông.'],
            ],
        ];

        foreach ($groups as $groupName => $description) {
            $group = MuscleGroup::firstOrCreate(
                ['name' => $groupName],
                ['description' => $description]
            );

            foreach($exercises[$groupName] as [$name, $difficulty, $equipment, $calories, $instructions]) {
                Exercise::firstOrCreate(
                    ['name' => $name],
                    [
                        'muscle_group_id' => $group->id,
                        'difficulty' => $difficulty,
                        'equipment' => $equipment,
                        'calories_per_min' => $calories,
                        'instructions' => $instructions,
                    ]
                );
            }
        }
    }
}
