# Quyết định về calo mục tiêu thấp

## Kết quả tái hiện

Chạy `HealthCalculatorService` với ngày tham chiếu 01/12/2026 tại Việt Nam, mục tiêu giảm cân. Form Request hiện chấp nhận chiều cao 100–250 cm, cân nặng 20–300 kg và tuổi 13–100.

| Ca đầu vào | BMR | TDEE | Calo mục tiêu |
| --- | ---: | ---: | ---: |
| Nữ, 100 cm, 20 kg, 100 tuổi, ít vận động | 164,0 | 196,8 | -303,2 |
| Nữ, 150 cm, 45 kg, 30 tuổi, ít vận động | 1.076,5 | 1.291,8 | 791,8 |

Lưới 2.100 tổ hợp gồm hai giới, chiều cao 100/150/170/200/250 cm, cân nặng 20/45/60/75/100/150/300 kg, tuổi 13/18/30/60/85/100 và năm mức vận động. Công thức hiện tại cho 15 tổ hợp âm (0,71%) và 571 tổ hợp thấp hơn BMR (27,19%). Đây là tỷ lệ của lưới kiểm thử, không phải ước tính cho người dùng thật.

## Hành vi trước khi sửa

- Hồ sơ và Dashboard cá nhân hiển thị snapshot trong `health_profiles.target_calories`, kể cả số 0 hoặc âm. Hồ sơ mới chưa thiết lập hiển thị trạng thái thiếu dữ liệu.
- `UserDashboardController` chỉ chia và tính phần trăm khi mục tiêu lớn hơn 0. Blade có điều kiện tương ứng cho thanh tiến độ, nên số 0 và âm không gây lỗi chia cho 0. Số dương thấp vẫn đi vào phần trăm như bình thường.
- Nhật ký bữa ăn hiển thị và cộng calo, macro đã lưu theo từng món. Việc đổi cách trình bày mục tiêu cần giữ nguyên các giá trị nhật ký.
- BMI/BMR/TDEE và mục tiêu được lưu dưới dạng snapshot. Hiện công thức vẫn giữ nguyên và có test tái hiện riêng.

## Các lựa chọn

| Phương án | Hành vi và vùng code cần sửa | Snapshot và kiểm thử |
| --- | --- | --- |
| A. Sàn cố định theo giới | Nếu nhóm thông qua một ngưỡng riêng cho đồ án, đặt trong `HealthCalculatorService` và truyền trạng thái giải thích đến Hồ sơ, Dashboard. Mốc 1.200/1.500 trong ghi chú chỉ là tham số giả định để so sánh phần mềm. | Tính lại `target_calories` cũ theo lệnh backfill chạy thử được và có điều kiện tránh ghi đè đồng thời. Kiểm ở dưới, bằng và trên ngưỡng, tuổi biên và các mục tiêu khác. |
| B. Sàn bằng BMR | Chặn ở mức BMR tính được, chỉ sửa mục tiêu. Dùng cùng thông tin cảnh báo trên Hồ sơ và Dashboard. BMR thấp vẫn cho mục tiêu thấp. | Cùng quy trình backfill như A. Kiểm BMR từng cá nhân, làm tròn và giữ nguyên TDEE, nhật ký. |
| C. Giữ công thức, cảnh báo | Chốt điều kiện hiển thị rồi áp dụng thống nhất trên Hồ sơ và Dashboard. Có thể ẩn số mục tiêu và thanh tiến độ cho trường hợp không thể hiển thị đáng tin, còn calo nạp/đốt vẫn hiện. | Không backfill vì snapshot giữ nguyên. Kiểm null, âm, 0, dương thấp, hợp lệ và giữ nguyên dữ liệu bữa ăn. |
| D. Chặn khi lưu dữ liệu | Chặn ở luồng tạo/cập nhật hồ sơ sau khi tính, đồng thời phải xử lý riêng luồng tính lại khi người dùng ghi hoặc xóa cân nặng. | Snapshot cũ vẫn cần chính sách hiển thị. Kiểm validation, cân nặng đồng bộ và hồ sơ ở biên ngày sinh. Nếu áp dụng hồi tố, cần luồng rà và cập nhật riêng. |

Ở mốc tham chiếu, An 2.127,3, Bình 2.003,6 và Chi 2.007,7 kcal. Cả ba trên BMR tương ứng và trên ngưỡng giả định A, nên số hiển thị giữ nguyên theo A/B, C với cùng ngưỡng tham khảo, hoặc D nếu áp các điều kiện biên nêu trên. Cần chốt ngưỡng D/C trước khi khẳng định với một điều kiện khác.

## Quy tắc hiển thị đã áp dụng

Hồ sơ, Dashboard và Nhật ký ăn uống dùng chung `HealthProfile::calorieTargetForDisplay()`. Ba trang chỉ hiển thị ước tính và tính tiến độ khi người dùng đủ 18 tuổi tại ngày xem và snapshot ít nhất bằng giá trị lớn hơn giữa 1.000 kcal và BMR đã lưu. Với các ca khác, giao diện vẫn hiển thị nhật ký và các tổng nạp/đốt có sẵn.

Đây là điều kiện để trình bày dữ liệu trong đồ án. Mốc 1.000 kcal được tham khảo từ giới hạn đầu vào của công cụ dành cho người trưởng thành; điều kiện so với BMR là quy tắc hiển thị riêng của FitTrack. Ngưỡng này không xác định lượng calo an toàn cho từng người. [NIDDK Body Weight Planner](https://www.niddk.nih.gov/health-information/weight-management/body-weight-planner/)

Công thức, snapshot và dữ liệu bữa ăn giữ nguyên. Kiểm thử bao gồm mức âm, 0, dưới 1.000, dưới BMR, dưới 18 tuổi và đúng ngày đủ 18 tuổi.
