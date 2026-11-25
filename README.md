PHÂN CÔNG NHIỆM VỤ – NHÓM 6
ĐỀ TÀI 5: ỨNG DỤNG THEO DÕI SỨC KHỎE VÀ TẬP LUYỆN
Công nghệ: PHP / Laravel • MySQL • Laragon • Composer • Chart.js | 3 vai trò: User – Coach/PT – Admin
Ưu tiên bàn giao hồ sơ, nhật ký tập luyện, ăn uống, nước uống và dashboard cá nhân. Giáo án miễn phí làm trước Premium. Premium và bài viết là phần mở rộng.

## Thư mục làm việc

Cả nhóm dùng chung một ứng dụng Laravel. Bắt đầu nhánh tính năng từ `dev` và đưa pull request về `dev` khi xong phần mình.

| Thành viên | Controller và giao diện | Kiểm thử |
| --- | --- | --- |
| **Nguyễn Minh Khoa** | [Xác thực](app/Http/Controllers/Auth), [hồ sơ và cân nặng](app/Http/Controllers/Health), [quản lý tài khoản](resources/views/admin/users), [layout chung](resources/views/layouts), [trang lỗi](resources/views/errors) | [Xác thực và phân quyền](tests/Feature/Auth), [hồ sơ và cân nặng](tests/Feature/Health), [tính chỉ số sức khỏe](tests/Unit/Health) |
| **Phan Thái Toàn** | [Bài tập, nhật ký và giáo án](app/Http/Controllers/Workout), [giao diện người tập](resources/views/workout), [giao diện Coach](resources/views/coach/workout-plans), [quản lý nhóm cơ](resources/views/admin/muscle-groups) và [bài tập](resources/views/admin/exercises) | [Kiểm thử tập luyện và giáo án](tests/Feature/Workout) |
| **Vũ Tiến Thành** | [Thực phẩm, ăn uống và nước](app/Http/Controllers/Nutrition), [giao diện dinh dưỡng](resources/views/nutrition), [quản lý thực phẩm](resources/views/admin/foods), [dashboard cá nhân](resources/views/dashboard) | [Luồng dinh dưỡng và dashboard](tests/Feature/Nutrition), [tính calo và macro](tests/Unit/Nutrition) |

- Khoa đặt middleware ở [`app/Http/Middleware`](app/Http/Middleware). Controller quản trị của cả nhóm nằm trong [`app/Http/Controllers/Admin`](app/Http/Controllers/Admin). Toàn đặt controller giáo án của huấn luyện viên trong [`Coach`](app/Http/Controllers/Coach). Thành đặt controller dashboard cá nhân trong [`User`](app/Http/Controllers/User).
- Cả nhóm dùng chung [`routes`](routes), [`app/Models`](app/Models), [`app/Http/Requests`](app/Http/Requests), [`app/Policies`](app/Policies) và [`app/Services`](app/Services). Khoa đặt `HealthCalculatorService.php` và Thành đặt `NutritionService.php` trong `app/Services`.
- Đặt migration, seeder và factory theo tính năng trong [`database`](database). Bảng `users` cần có trước các bảng tham chiếu `user_id` hoặc `coach_id`. Đặt mã JavaScript của biểu đồ ở [`resources/js`](resources/js).
- Phần mở rộng có sẵn chỗ cho [Premium](app/Http/Controllers/Membership) và [bài viết](app/Http/Controllers/Articles), cùng giao diện [gói hội viên](resources/views/membership) và [bài viết](resources/views/articles).
- Các file `.gitkeep` giúp Git giữ thư mục trống. Khoa ghép bộ khung Laravel vào repo rồi làm xác thực để cả nhóm có thể chạy ứng dụng và tích hợp các phần còn lại.

Thành Viên 1: Nguyễn Minh Khoa – 2001240207
Phụ trách: Khung hệ thống, Xác thực & Phân quyền, Hồ sơ sức khỏe (BMI/BMR/TDEE), Cân nặng & Admin Quản lý User
Bảng MySQL phụ trách: users, health_profiles, weight_logs
Nhiệm vụ:
1. Dựng khung dự án Laravel & Giao diện chung
•	Tạo project Laravel chạy trên Laragon, cấu hình .env kết nối MySQL và chạy storage:link.
•	Tạo 3 layout dùng Blade Component: giao diện Khách/User, giao diện Coach/PT và giao diện Admin.
•	Tạo trang lỗi riêng 403 (không có quyền) và 404 (không tìm thấy).
•	Làm trang chủ giới thiệu (Landing Page) kèm công cụ tính thử BMI nhanh cho khách chưa đăng nhập.
2. Xác thực (Auth) & Phân quyền 3 vai trò
•	Làm chức năng Đăng ký, Đăng nhập (kiểm tra tài khoản đang hoạt động is_active = 1), Đăng xuất, Đổi mật khẩu.
•	Viết Form Request Validate cho Đăng ký / Đăng nhập (email hợp lệ, không trùng, mật khẩu tối thiểu 6 ký tự).
•	Viết Middleware kiểm tra quyền (role:admin, role:coach) để bảo vệ các route /admin/* và /coach/*.
3. Xây dựng Service tính chỉ số sức khỏe (Dependency Injection)
•	Viết HealthCalculatorService tính tự động: BMI & phân loại, BMR (công thức Mifflin-St Jeor), TDEE (theo mức độ vận động) và Calo mục tiêu (Giảm cân / Giữ cân / Tăng cơ).
•	Tiêm Service vào Controller qua Dependency Injection để dùng chung cho Hồ sơ và Dashboard.
4. Hồ sơ sức khỏe & Cài đặt mục tiêu (User)
•	Cho User cập nhật chiều cao, cân nặng hiện tại, cân nặng mục tiêu, ngày sinh, giới tính, mức vận động, mục tiêu uống nước/ngày và upload ảnh đại diện (validate mimes:jpg,png,webp).
•	Tự động tính và lưu lại BMI, BMR, TDEE mỗi khi User cập nhật hồ sơ.
5. Nhật ký cân nặng & Biểu đồ biến động (User)
•	Cho User ghi lại cân nặng theo ngày, xem lịch sử cân nặng (phân trang) và vẽ biểu đồ đường (Chart.js) so với cân nặng mục tiêu.
•	Viết WeightLogPolicy để chặn User sửa/xóa bản ghi cân nặng của người khác.
6. Trang Admin: Quản lý Tài khoản & Thống kê tổng quan
•	Dashboard Admin hiển thị tổng User, tổng Coach và tổng lượt tập (dùng Cache::remember). Thêm số gói Premium đang hoạt động khi có phần nâng cấp.
•	Quản lý tài khoản: tìm kiếm theo tên/email, lọc theo vai trò, phân trang, khóa/mở tài khoản, cấp hoặc thu hồi quyền Coach/PT.


Thành Viên 2: Phan Thái Toàn – 2001240505
Phụ trách: Thư viện bài tập, Nhật ký tập luyện, Giáo án mẫu (Coach/PT) & Gói hội viên Premium
Bảng MySQL phụ trách: muscle_groups, exercises, workout_logs, workout_plans, workout_plan_items, user_workout_plans, membership_plans, user_subscriptions
Nhiệm vụ:
1. Tạo Migration, Model & Seeder kho bài tập, gói hội viên
•	Viết Migration, Model và quan hệ Eloquent cho 6 bảng tập luyện. Bổ sung 2 bảng hội viên khi triển khai Premium.
•	Seed 7 nhóm cơ và 30+ bài tập mẫu kèm ảnh, calo/phút. Khi triển khai Premium, seed 3 gói Free, Premium Tháng và Premium Năm.
2. Trang Admin: CRUD Nhóm cơ & Thư viện bài tập
•	Thêm, sửa, xóa/ẩn Nhóm cơ và Bài tập (tên, nhóm cơ, độ khó, dụng cụ, calo/phút, link video, hướng dẫn, upload ảnh đúng rule mimes).
•	Có Form Request Validate, tìm kiếm theo tên, lọc theo nhóm cơ/độ khó, phân trang.
•	Nếu bài tập đã có trong nhật ký tập của User thì chuyển is_active = 0 (ẩn) thay vì xóa cứng để tránh lỗi khóa ngoại.
3. Tra cứu bài tập & Nhật ký tập luyện (User)
•	Trang Thư viện bài tập cho Khách/User xem, tìm kiếm, lọc theo nhóm cơ và độ khó.
•	Nhật ký tập luyện: User chọn bài tập, nhập số phút / số hiệp / số lần → tự động tính calo đốt cháy (phút × calo/phút).
•	Xem lịch sử tập theo ngày/tuần, thống kê tổng phút tập & tổng calo đốt; viết WorkoutLogPolicy bảo vệ dữ liệu cá nhân.
4. Trang Coach/PT: Tạo & Quản lý Giáo án mẫu (Workout Plans)
•	Coach tạo, sửa và quản lý giáo án của mình, gồm tên, trình độ, số tuần, ảnh bìa và bài tập cho từng ngày. Thêm nhãn Premium khi có phần nâng cấp.
•	Coach xem người đăng ký và tiến độ trong giáo án của mình. Hồ sơ sức khỏe và nhật ký cá nhân chỉ dành cho chủ tài khoản.
5. Đăng ký & Theo dõi tiến độ Giáo án (User)
•	User xem và lọc giáo án theo trình độ. Khi mở Premium, kiểm tra gói còn hạn ở máy chủ trước khi cho xem nội dung hoặc bắt đầu giáo án Premium.
•	User nhấn 'Bắt đầu tập' và tick hoàn thành từng ngày tập để cập nhật thanh tiến độ (%).
6. Nâng cấp gói hội viên Premium (phần mở rộng)
•	Hiển thị bảng so sánh gói Free / Premium và mô phỏng thanh toán nâng cấp gói.
•	Dùng DB::transaction() khi kích hoạt gói: tắt gói cũ (nếu có), tạo bản ghi đăng ký mới (ngày bắt đầu, ngày hết hạn, mã giao dịch).
•	Hiển thị lịch sử đăng ký gói cho User và trang quản lý gói hội viên cho Admin.



Thành Viên 3: Vũ Tiến Thành – 2044240312
Phụ trách: Thư viện thực phẩm, Nhật ký ăn uống & Calo/Macro, Uống nước, Dashboard biểu đồ, Bài viết & Testing
Bảng MySQL phụ trách: foods, meal_logs, water_logs, articles
Nhiệm vụ:
1. Tạo Migration, Model & Seeder thực phẩm, bài viết
•	Viết Migration, Model và quan hệ Eloquent cho thực phẩm, nhật ký ăn uống và uống nước. Tạo bảng bài viết khi triển khai phần mở rộng.
•	Seed 40+ món ăn mẫu kèm calo, protein, carb và fat. Thêm bài viết mẫu khi triển khai chuyên mục bài viết.
2. Trang Admin: CRUD Thư viện thực phẩm
•	Thêm, sửa, ẩn/xóa món ăn (tên, nhóm thực phẩm, đơn vị/100g, calo, protein, carb, fat, upload ảnh).
•	Có Form Request Validate (chỉ số dinh dưỡng >= 0, ảnh đúng mimes), tìm kiếm, lọc theo nhóm và phân trang.
•	Chuyển is_active = 0 nếu món ăn đã được ghi trong nhật ký bữa ăn của User.
3. Nhật ký ăn uống & Tính Calo / Macro hằng ngày (User)
•	Viết NutritionService (DI) cộng tổng Calo, Protein, Carb, Fat theo từng bữa (Sáng / Trưa / Tối / Phụ) và cả ngày.
•	Cho User chọn ngày, món ăn và nhập khối lượng/khẩu phần. Tự tính dinh dưỡng và so sánh calo đã nạp với calo mục tiêu lấy từ HealthCalculatorService theo hồ sơ.
•	Viết MealLogPolicy chặn sửa/xóa bữa ăn của người khác.
4. Theo dõi uống nước hằng ngày (User)
•	Giao diện bấm thêm nhanh (+200ml, +250ml, +500ml hoặc nhập tay) theo ngày, cho phép xóa nếu bấm nhầm.
•	Hiển thị thanh tiến độ % so với mục tiêu uống nước trong hồ sơ (mặc định 2000ml/ngày).
5. Dashboard Cá nhân (Biểu đồ) & Chuyên mục Bài viết
•	Trang Dashboard tổng hợp cho User (dùng Eager Loading with() tối ưu truy vấn): hiển thị thẻ chỉ số hôm nay (BMI, Calo nạp / Mục tiêu, Calo đốt, Nước uống) và biểu đồ 7 ngày gần nhất bằng Chart.js.
•	Phần mở rộng bài viết. Coach/Admin đăng và sửa bài, gồm ảnh đại diện. Khách/User đọc, tìm kiếm và lọc theo chuyên mục.
6. Viết Kiểm thử tự động (PHPUnit Testing)
•	Cấu hình PHPUnit dùng SQLite in-memory và chuẩn bị RefreshDatabase cùng factory dùng chung.
•	Viết Unit Test cho NutritionService và Feature Test cho nhật ký ăn uống, uống nước và quyền truy cập dữ liệu cá nhân.
•	Chạy php artisan test sau khi ghép code. Trao đổi với chủ module để sửa các test chưa đạt.
Lưu ý chung khi làm nhóm:
•	Git: Dùng nhánh main (bản chạy ổn định) và dev (ghép code). Mỗi người code trên nhánh riêng (feat/khoa-..., feat/toan-..., feat/thanh-...) rồi merge vào dev.
•	Sau khi pull, chạy composer install nếu composer.lock đổi và php artisan migrate để giữ dữ liệu. Chạy php artisan storage:link khi thiết lập lần đầu. Chỉ dùng migrate:fresh --seed để reset database mẫu.
•	Dùng Form Request cho phần nhập liệu, middleware cho trang quản trị và Policy cho nhật ký cá nhân. Chỉ chủ tài khoản được truy cập nhật ký của mình.
•	Kiểm thử theo module. Khoa viết test đăng nhập, phân quyền, HealthCalculatorService và cân nặng. Toàn viết test bài tập, nhật ký tập và giáo án. Thành kiểm thử phần mình và chạy bộ test chung.
•	Khi ghép code, Khoa chia sẻ quy ước route, bảng users và layout chung. Khoa và Toàn thống nhất dữ liệu hồ sơ, nhật ký tập để Thành đưa vào dashboard.
