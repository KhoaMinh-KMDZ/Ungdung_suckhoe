# FitTrack — Ứng dụng theo dõi sức khỏe và tập luyện

Nhóm 6 · Đề tài 5 · Môn PHP lập trình mã nguồn mở

Công nghệ: PHP / Laravel 12 • MySQL • Laragon • Composer • Chart.js | 3 vai trò: User – Coach/PT – Admin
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
- Đặt migration, seeder và factory theo tính năng trong [`database`](database). Bảng `users` cần có trước các bảng tham chiếu `user_id` hoặc `coach_id`. Blade nạp JavaScript biểu đồ từ [`public/js`](public/js).
- Các phần mở rộng gồm [Premium](app/Http/Controllers/Membership) và [bài viết](app/Http/Controllers/Articles), cùng giao diện [gói hội viên](resources/views/membership) và [bài viết](resources/views/articles).

## Cài đặt lần đầu trên Laragon

Dùng PHP 8.2 trở lên, Composer và MySQL 8.0.16 trở lên. Bật `pdo_mysql` cho ứng dụng và `pdo_sqlite` cho kiểm thử. Bootstrap và Chart.js đi qua CDN, còn CSS, JavaScript và hình của FitTrack nằm trong `public/`.

Nếu PHP trên Windows báo `bootstrap/cache` hoặc `storage` không ghi được khi repo nằm trong OneDrive, dùng bản clone ở thư mục local ngoài OneDrive.

1. Nếu tải ZIP từ GitHub, giải nén trước rồi mở thư mục chứa `artisan` trong VS Code hoặc Laragon Terminal. Chạy `composer install` tại thư mục đó.
2. Tạo `.env` từ `.env.example` nếu máy chưa có file này. Trong PowerShell, dùng `Copy-Item .env.example .env`. Chạy `php artisan key:generate` một lần để tạo khóa riêng cho máy.
3. Khởi động MySQL trong Laragon. Tạo database `health_fitness_dev` với `utf8mb4` và `utf8mb4_unicode_ci`, rồi điền cổng và thông tin kết nối thực tế vào `.env`.
4. Chạy `php artisan config:clear` rồi `php artisan db:show` để xác minh database. Với `health_fitness_dev`, chạy `php artisan migrate` rồi `php artisan db:seed` nếu cần tài khoản mẫu. Nếu chọn import SQL, dùng `DB_DATABASE=health_fitness_db` và làm theo bảng bên dưới.
5. Chạy `php artisan storage:link` để hiển thị ảnh tải lên. Với `php artisan serve`, dùng `APP_URL=http://127.0.0.1:8000` và mở địa chỉ đó. Nếu dùng domain Laragon, trỏ document root vào `public/` và đặt `APP_URL` theo domain thực tế. Nếu cổng 8000 bận, chạy `php artisan serve --port=8001` và cập nhật `APP_URL` sang cổng 8001.
6. Chạy `composer test` để xóa config cache và kiểm trên SQLite in-memory. Có thể dùng `php artisan route:list` để xem route và `php artisan view:cache` để kiểm biên dịch Blade.

| Mục đích | Database | Nguồn tạo bảng |
| --- | --- | --- |
| Phát triển local | MySQL `health_fitness_dev` | `php artisan migrate` |
| Demo có dữ liệu mẫu | MySQL `health_fitness_db` | Import `database/health_fitness_db.sql` khi tạo hoặc reset môi trường demo |
| Kiểm thử | SQLite `:memory:` | `RefreshDatabase` và factory trong test |

Kiểm tra database thực tế bằng `php artisan db:show` trước khi chạy lệnh ghi schema hoặc seed. Dành `migrate`, `migrate:fresh` và `db:seed` cho DB Laravel quản lý. File SQL demo có lệnh xóa bảng khi import lại.

Đăng ký và đăng nhập dùng địa chỉ có đuôi `@gmail.com`. Ví dụ tài khoản demo `admin@gmail.com` hoặc `an@gmail.com`, cùng mật khẩu `password`.

### Chạy bằng Virtual Host của Laragon

Cấu hình mẫu trên máy demo dùng `http://fittrack.test:8080`. Đặt `ServerName fittrack.test` và trỏ `DocumentRoot` cùng khối `<Directory>` vào thư mục `public/` của bản FitTrack trên máy mình. Cổng trong Virtual Host phải khớp cổng Apache đang nghe. Nếu thiết lập tên miền thủ công, thêm `127.0.0.1 fittrack.test` vào file hosts của Windows, rồi reload Apache.

Trong `.env`, đặt `APP_URL=http://fittrack.test:8080` nếu dùng đúng tên và cổng trên. Chạy `php artisan config:clear` sau khi đổi. Khi dùng cổng HTTP mặc định 80, mở `http://fittrack.test` và đặt `APP_URL` theo địa chỉ đó.

## Seed dữ liệu demo

Sau khi chạy migration trên DB local `health_fitness_dev`, dùng `php artisan db:seed` để tạo sáu tài khoản mẫu, hồ sơ và cân nặng, danh mục bài tập và thực phẩm, giáo án miễn phí và Premium, gói hội viên, bài viết. Với DB đã có seed tài khoản và danh mục, dùng `php artisan db:seed --class=WorkoutPlanDemoSeeder` hoặc `php artisan db:seed --class=ArticleDemoSeeder` để bổ sung riêng hai nhóm mẫu. Nếu dùng file SQL, import vào DB demo riêng `health_fitness_db` theo phần cài đặt.

## Kịch bản demo

Mật khẩu các tài khoản dưới đây là `password`. Chọn một cách tạo DB ở trên trước khi chạy thử.

| Vai trò | Tài khoản | Luồng kiểm tra |
| --- | --- | --- |
| User | `an@gmail.com` | Mở hồ sơ, ghi cân nặng, ghi một buổi tập, thêm bữa ăn và +250 ml nước. Đổi ngày trên hai nhật ký ăn uống và uống nước rồi về Dashboard kiểm tổng và biểu đồ 7 ngày. |
| User | `an@gmail.com` | Mở giáo án miễn phí và đánh dấu một buổi để xem tiến độ đổi. Mở giáo án Premium, kích hoạt gói bằng thanh toán mô phỏng rồi quay lại xem lịch tập. |
| Coach | `coach1@gmail.com` | Quản lý giáo án, xem tiến độ học viên của mình, tạo bài viết nháp rồi xuất bản để khách xem. |
| Admin | `admin@gmail.com` | Mở Dashboard quản trị, tìm tài khoản, xem các danh mục, gói hội viên và danh sách bài viết. |
| User bị khóa | `chi@gmail.com` | Kiểm tra hệ thống từ chối đăng nhập dù mật khẩu đúng. |

Premium dùng luồng thanh toán mô phỏng. Các chỉ số sức khỏe và calo hiển thị dưới dạng ước tính. Xem [Quy ước tích hợp và tài khoản demo](docs/KHOA_QUY_UOC_TICH_HOP.md) để biết tên route, middleware và cách kiểm thử chung.

## Quy ước triển khai

- Nhóm dùng Laravel 12. Tham khảo cách tổ chức route, controller, service và test trong `hoc-laravel`. [SQL trong repo](database/health_fitness_db.sql) là chuẩn tên bảng và tên cột. Các nhật ký dùng `log_date`, hồ sơ dùng `goal` và `water_goal_ml`, thực phẩm dùng `unit` và `carb`.
- Môi trường demo MySQL dùng `DB_DATABASE=health_fitness_db`, `SESSION_DRIVER=database`, `CACHE_STORE=database` và `QUEUE_CONNECTION=sync`. Chỉ import SQL để tạo hoặc reset DB demo vì file có lệnh xóa bảng. Chạy `migrate` trên DB riêng do Laravel quản lý.
- Với `RefreshDatabase`, viết migration và seeder riêng theo schema này. Tạo view sau các bảng giáo án. Với Premium, dùng chỉ mục duy nhất có điều kiện trên SQLite để mỗi người có tối đa một gói `active`. Kiểm thử thêm trên MySQL cho các ràng buộc dùng trong demo.
- Mỗi `workout_plan_days.day_number` là một buổi của toàn giáo án. Lấy `workout_plan_id` từ lượt đăng ký đã được Policy cho phép, rồi lưu vào bảng tick. Đọc số buổi và phần trăm từ `user_workout_plan_progress`. Các mẫu là lịch một tuần, trong đó An hoàn thành 2 trên 5 buổi.
- Dashboard chỉ truy vấn nhật ký của người đang đăng nhập và cộng từng loại theo ngày. Hiển thị `unit_at_log` cho bữa ăn cũ và giữ calo, macro đã lưu. Khi đổi món, tạo lại thông tin dinh dưỡng của dòng theo món mới.

## Phân công

### Thành viên 1 · Nguyễn Minh Khoa – 2001240207
Phụ trách: Khung hệ thống, Xác thực & Phân quyền, Hồ sơ sức khỏe (BMI/BMR/TDEE), Cân nặng & Admin Quản lý User
Bảng MySQL phụ trách: users, health_profiles, weight_logs
Nhiệm vụ:
1. Dựng khung dự án Laravel & Giao diện chung
•	Khởi tạo dự án Laravel 12 trên Laragon. Cấu hình MySQL, session/cache database và queue sync trong .env. Chạy storage:link khi thiết lập lần đầu.
•	Tạo 3 layout dùng Blade Component: giao diện Khách/User, giao diện Coach/PT và giao diện Admin.
•	Tạo trang lỗi riêng 403 (không có quyền) và 404 (không tìm thấy).
•	Làm trang chủ giới thiệu (Landing Page) kèm công cụ tính thử BMI nhanh cho khách chưa đăng nhập.
2. Xác thực (Auth) & Phân quyền 3 vai trò
•	Làm đăng ký, đăng nhập, đăng xuất và đổi mật khẩu. Chỉ tài khoản có is_active = 1 được đăng nhập hoặc tiếp tục dùng phiên cũ.
•	Tách Form Request đăng ký và đăng nhập. Kiểm tra email không trùng khi đăng ký. Khi đăng nhập, kiểm tra email và mật khẩu hợp lệ.
•	Viết Middleware kiểm tra quyền (role:admin, role:coach) để bảo vệ các route /admin/* và /coach/*.
3. Xây dựng Service tính chỉ số sức khỏe (Dependency Injection)
•	Viết HealthCalculatorService tính tự động: BMI & phân loại, BMR (công thức Mifflin-St Jeor), TDEE (theo mức độ vận động) và Calo mục tiêu (Giảm cân / Giữ cân / Tăng cơ).
•	Tiêm Service vào Controller qua Dependency Injection để dùng chung cho Hồ sơ và Dashboard.
4. Hồ sơ sức khỏe & Cài đặt mục tiêu (User)
•	Cho User cập nhật chiều cao, cân nặng hiện tại, cân nặng mục tiêu, ngày sinh, giới tính, mức vận động, mục tiêu uống nước/ngày và upload ảnh đại diện (validate mimes:jpg,png,webp).
•	Tự động tính và lưu lại BMI, BMR, TDEE mỗi khi User cập nhật hồ sơ.
5. Nhật ký cân nặng & Biểu đồ biến động (User)
•	Ghi cân nặng theo ngày với updateOrCreate và rule numeric|min:20|max:300. Dùng bản ghi mới nhất để đồng bộ hồ sơ, BMI và dashboard. Khi chưa có bản ghi, lấy cân nặng nhập trong hồ sơ.
•	Viết WeightLogPolicy để chỉ chủ tài khoản được xem, sửa hoặc xóa nhật ký cân nặng. Danh sách chỉ lấy dữ liệu của người đang đăng nhập.
6. Trang Admin: Quản lý Tài khoản & Thống kê tổng quan
•	Dashboard Admin hiển thị tổng User, số Coach và số lượt ghi bài tập (Cache::remember). Thêm số gói Premium còn hiệu lực khi triển khai phần mở rộng.
•	Quản lý tài khoản: tìm kiếm theo tên/email, lọc theo vai trò, phân trang, khóa/mở tài khoản, cấp hoặc thu hồi quyền Coach/PT.


### Thành viên 2 · Phan Thái Toàn – 2001240505
Phụ trách: Thư viện bài tập, Nhật ký tập luyện, Giáo án mẫu (Coach/PT) & Gói hội viên Premium
Bảng MySQL phụ trách: muscle_groups, exercises, workout_logs, workout_plans, workout_plan_days, workout_plan_items, user_workout_plans, user_plan_day_completions, membership_plans, user_subscriptions
Nhiệm vụ:
1. Tạo Migration, Model & Seeder kho bài tập, gói hội viên
•	Viết migration và Model cho 8 bảng tập luyện. Tạo view đọc tiến độ. Bổ sung 2 bảng hội viên khi triển khai Premium.
•	Seed 8 nhóm và 36 bài tập mẫu kèm calo/phút. Hiện ảnh mặc định khi dữ liệu chưa có ảnh. Khi triển khai Premium, seed ba gói Free, Premium Tháng và Premium Năm.
2. Trang Admin: CRUD Nhóm cơ & Thư viện bài tập
•	Thêm, sửa, xóa/ẩn Nhóm cơ và Bài tập (tên, nhóm cơ, độ khó, dụng cụ, calo/phút, link video, hướng dẫn, upload ảnh đúng rule mimes).
•	Có Form Request Validate, tìm kiếm theo tên, lọc theo nhóm cơ/độ khó, phân trang.
•	Ẩn bài tập bằng is_active = 0 khi bài đã được dùng trong nhật ký hoặc giáo án để giữ lịch sử.
3. Tra cứu bài tập & Nhật ký tập luyện (User)
•	Trang Thư viện bài tập cho Khách/User xem, tìm kiếm, lọc theo nhóm cơ và độ khó.
•	Nhật ký tập luyện: User chọn bài tập, nhập số phút / số hiệp / số lần → tự động tính calo đốt cháy (phút × calo/phút).
•	Xem lịch sử tập theo ngày/tuần, thống kê tổng phút tập & tổng calo đốt; viết WorkoutLogPolicy bảo vệ dữ liệu cá nhân.
4. Trang Coach/PT: Tạo & Quản lý Giáo án mẫu (Workout Plans)
•	Coach quản lý giáo án của mình, gồm tên, trình độ, số tuần, ảnh bìa và các buổi được đánh số xuyên suốt giáo án. Ẩn giáo án đã có người theo. Giữ lịch của giáo án đang có học viên.
•	Coach xem người đăng ký và tiến độ trong giáo án của mình. Hồ sơ sức khỏe và nhật ký cá nhân chỉ dành cho chủ tài khoản.
5. Đăng ký & Theo dõi tiến độ Giáo án (User)
•	User xem và lọc giáo án theo trình độ. Khi mở Premium, kiểm tra gói còn hạn ở máy chủ trước khi cho xem nội dung hoặc bắt đầu giáo án Premium.
•	User bắt đầu giáo án và tick buổi thuộc lượt đăng ký của mình. Đọc progress_percent từ user_workout_plan_progress, tính theo số buổi đã tick trên số buổi của toàn giáo án.
6. Nâng cấp gói hội viên Premium (phần mở rộng)
•	Hiển thị bảng so sánh gói Free / Premium và mô phỏng thanh toán nâng cấp gói.
•	Khi kích hoạt gói, khóa dòng User trong DB::transaction(), kết thúc gói cũ rồi lưu gói mới. Kiểm tra trạng thái active cùng ngày bắt đầu và ngày hết hạn khi mở quyền.
•	Hiển thị lịch sử đăng ký gói cho User và trang quản lý gói hội viên cho Admin.



### Thành viên 3 · Vũ Tiến Thành – 2044240312
Phụ trách: Thư viện thực phẩm, Nhật ký ăn uống & Calo/Macro, Uống nước, Dashboard biểu đồ, Bài viết & Testing
Bảng MySQL phụ trách: foods, meal_logs, water_logs, articles
Nhiệm vụ:
1. Tạo Migration, Model & Seeder thực phẩm, bài viết
•	Viết Migration, Model và quan hệ Eloquent cho thực phẩm, nhật ký ăn uống và uống nước. Tạo bảng bài viết khi triển khai phần mở rộng.
•	Seed 40+ món ăn mẫu kèm calo, protein, carb và fat. Thêm bài viết mẫu khi triển khai chuyên mục bài viết.
2. Trang Admin: CRUD Thư viện thực phẩm
•	Thêm, sửa, ẩn hoặc xóa món ăn. Lưu calo, protein, carb và fat theo đơn vị 100g hoặc 100ml, kèm nhóm thực phẩm và ảnh.
•	Có Form Request Validate (chỉ số dinh dưỡng >= 0, ảnh đúng mimes), tìm kiếm, lọc theo nhóm và phân trang.
•	Chuyển is_active = 0 nếu món ăn đã được ghi trong nhật ký bữa ăn của User.
3. Nhật ký ăn uống & Tính Calo / Macro hằng ngày (User)
•	Viết NutritionService (DI) cộng tổng Calo, Protein, Carb, Fat theo từng bữa (Sáng / Trưa / Tối / Phụ) và cả ngày.
•	Cho User chọn ngày, món ăn và nhập g hoặc ml. Lưu unit_at_log cùng calo và macro lúc ghi. Đọc đơn vị từ nhật ký khi hiển thị, rồi so sánh với calo mục tiêu theo hồ sơ.
•	Viết Policy cho nhật ký ăn uống và nước. Chỉ chủ tài khoản được đọc, sửa hoặc xóa bản ghi của mình.
4. Theo dõi uống nước hằng ngày (User)
•	Giao diện bấm thêm nhanh (+200ml, +250ml, +500ml hoặc nhập tay) theo ngày, cho phép xóa nếu bấm nhầm.
•	Hiển thị thanh tiến độ % so với mục tiêu uống nước trong hồ sơ (mặc định 2000ml/ngày).
5. Dashboard Cá nhân (Biểu đồ) & Chuyên mục Bài viết
•	Dashboard hiển thị cân nặng, calo nạp trên mục tiêu, calo tập và nước trên mục tiêu. Dùng Chart.js cho 7 ngày gần nhất. User chưa có hồ sơ thấy nút Thiết lập hồ sơ.
•	Phần mở rộng bài viết. Coach/Admin đăng và sửa bài, gồm ảnh đại diện. Khách/User đọc, tìm kiếm và lọc theo chuyên mục.
6. Viết Kiểm thử tự động (PHPUnit Testing)
•	Cấu hình PHPUnit dùng SQLite in-memory và chuẩn bị RefreshDatabase cùng factory dùng chung.
•	Viết Unit Test cho NutritionService và Feature Test cho nhật ký ăn uống, uống nước và quyền truy cập dữ liệu cá nhân.
•	Chạy php artisan test sau khi ghép code. Trao đổi với chủ module để sửa các test chưa đạt.
Lưu ý chung khi làm nhóm:
•	Git: Dùng nhánh main (bản chạy ổn định) và dev (ghép code). Mỗi người code trên nhánh riêng (feat/khoa-..., feat/toan-..., feat/thanh-...) rồi merge vào dev.
•	Dùng SQL để khởi tạo hoặc reset riêng DB demo. Chạy migration trên DB do Laravel quản lý, gồm SQLite in-memory cho test. Sau khi pull, chạy composer install nếu composer.lock thay đổi.
•	Dùng Form Request cho phần nhập liệu, middleware cho trang quản trị và Policy cho nhật ký cá nhân. Chỉ chủ tài khoản được truy cập nhật ký của mình.
•	Kiểm thử theo module. Khoa viết test đăng nhập, phân quyền, HealthCalculatorService và cân nặng. Toàn viết test bài tập, nhật ký tập và giáo án. Thành kiểm thử phần mình và chạy bộ test chung.
•	Khi ghép code, Khoa chia sẻ quy ước route, bảng users và layout chung. Khoa và Toàn thống nhất dữ liệu hồ sơ, nhật ký tập để Thành đưa vào dashboard.
