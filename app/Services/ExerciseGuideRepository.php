<?php

namespace App\Services;

use App\Models\Exercise;

class ExerciseGuideRepository
{
    /**
     * Trả về bộ hướng dẫn chuẩn hóa cho bài tập (kèm fallback an toàn cho bài tập mới tạo từ Admin).
     *
     * @return array{
     *   summary: string,
     *   preview_steps: list<string>,
     *   steps: list<string>,
     *   dos: list<string>,
     *   mistakes: list<string>,
     *   sets_reps: string,
     *   start_image: ?string
     * }
     */
    public function forExercise(Exercise $exercise): array
    {
        $catalog = config('exercise_guides', []);

        if (isset($catalog[$exercise->id]) && is_array($catalog[$exercise->id])) {
            return $catalog[$exercise->id];
        }

        $baseInstruction = trim((string) ($exercise->instructions ?? ''));
        $equipmentText = $exercise->equipment ? "Chuẩn bị dụng cụ: {$exercise->equipment}." : 'Chuẩn bị không gian thoáng, bằng phẳng để vận động an toàn.';

        return [
            'summary' => $baseInstruction !== ''
                ? $baseInstruction
                : "Bài tập thuộc nhóm cơ {$exercise->muscleGroup?->name}, giúp tăng cường thể lực và đốt cháy khoảng " . number_format((float) $exercise->calories_per_min, 1, ',', '.') . ' kcal/phút.',
            'preview_steps' => [
                'Khởi động kỹ các khớp liên quan trong 3–5 phút trước khi vào bài tập chính.',
                $equipmentText,
            ],
            'steps' => array_values(array_filter([
                'Ổn định tư thế ban đầu, siết nhẹ cơ bụng và giữ cột sống ở trạng thái trung lập.',
                $baseInstruction !== '' ? $baseInstruction : 'Thực hiện chuyển động chậm rãi, có kiểm soát theo đúng biên độ của nhóm cơ mục tiêu.',
                'Dừng nhẹ 1 giây ở điểm siết cơ tối đa rồi hạ/thu về vị trí ban đầu thật chậm.',
                'Duy trì nhịp thở đều (thở ra ở pha gắng sức, hít vào ở pha hạ/nhả lực) xuyên suốt cả hiệp.',
            ])),
            'dos' => [
                'Ưu tiên đúng kỹ thuật trước khi tăng mức tạ hoặc tăng tốc độ.',
                'Giữ nhịp thở đều đặn, không nín thở kéo dài trong lúc tập.',
                'Giãn cơ nhẹ nhàng sau khi hoàn thành để hỗ trợ phục hồi.',
            ],
            'mistakes' => [
                'Dùng đà vung người hoặc tập quá nhanh làm giảm tác động vào đúng nhóm cơ.',
                'Bỏ qua bước khởi động dẫn đến căng cơ hoặc đau khớp.',
            ],
            'sets_reps' => '3 hiệp × 10–12 lần · Nghỉ 60 giây · Thở ra ở pha gắng sức, hít vào khi hạ về.',
            'start_image' => null,
        ];
    }
}
