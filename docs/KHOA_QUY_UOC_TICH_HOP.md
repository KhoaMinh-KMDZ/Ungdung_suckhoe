# Quy ước tích hợp FitTrack

## Database và tài khoản demo

| Mục đích | Kết nối | Cách tạo |
| --- | --- | --- |
| Demo đầy đủ | MySQL, `health_fitness_db` | Import `database/health_fitness_db.sql`. Database này dùng dữ liệu từ SQL. |
| Phát triển | MySQL, `health_fitness_dev` | Tạo DB local với `utf8mb4_unicode_ci`, chạy `php artisan migrate` rồi `php artisan db:seed` nếu cần dữ liệu demo. |
| Kiểm thử | SQLite `:memory:` | `php artisan test`. `RefreshDatabase` chạy migration và từng test tự chọn factory hoặc seeder. |

Dùng `php artisan db:show` để xác minh DB đang kết nối trước khi ghi schema hoặc seed. `php artisan migrate:fresh --seed` xóa toàn bộ bảng của kết nối hiện tại. Dành lệnh này cho DB dev riêng có thể reset. Với `health_fitness_db`, chỉ dùng luồng import SQL.

Seeder demo chạy ở `local` hoặc `testing`, chặn database `health_fitness_db`, và từ chối nếu ID hoặc email mẫu đang thuộc tài khoản khác. `DatabaseSeeder` gọi `UserSeeder`, `HealthProfileSeeder`, `WeightLogSeeder` theo thứ tự. Hồ sơ tính chỉ số lúc seed. Ngày của nhật ký cân nặng tính theo `Asia/Ho_Chi_Minh`.

| ID | Tên | Email | Vai trò | Trạng thái |
| --- | --- | --- | --- | --- |
| 1 | Quản Trị Viên | `admin@gmail.com` | Admin | Hoạt động |
| 2 | HLV Nguyễn Hoàng | `coach1@gmail.com` | Coach | Hoạt động |
| 3 | HLV Trần Lan | `coach2@gmail.com` | Coach | Hoạt động |
| 4 | Lê Văn An | `an@gmail.com` | User | Hoạt động |
| 5 | Phạm Thị Bình | `binh@gmail.com` | User | Hoạt động |
| 6 | Võ Minh Chi | `chi@gmail.com` | User | Đã khóa, dùng để kiểm thông báo khi đăng nhập |

Mật khẩu của sáu tài khoản mẫu là `password`. An có 7 lần cân, Bình có 2 lần cân. Chi có hồ sơ mẫu và chưa có lần cân.

## Route và quyền

- Khoa duy trì `routes/web.php`. Toàn thêm route vào `routes/workout.php`. Thành thêm route vào `routes/nutrition.php`. Hai file module được nạp cuối `web.php` và thừa hưởng nhóm `web`.
- `EnsureUserIsActive` kiểm tài khoản đã đăng nhập ở nhóm `web`. Với khu `admin.*` dùng `auth` và `role:admin`. Với khu `coach.*` dùng `auth` và `role:coach` hoặc danh sách vai trò có Coach.
- Thư viện bài tập và danh sách bài viết mở cho khách và người đã đăng nhập. Các route nghiệp vụ còn lại cần `auth`. Route thay đổi dữ liệu dùng POST, PUT, PATCH hoặc DELETE.
- Sidebar có thể dùng `Route::has` để hiện link khi module có route. Controller gọi tên route đã có theo hợp đồng, tránh dùng `Route::has` để thay đổi luồng chuyển hướng. Sau đăng nhập/đăng ký, giữ URL `intended` nếu cùng origin, là route GET và hợp vai trò. Nếu không, dùng `dashboard` cho User, `coach.workout-plans.index` cho Coach và `admin.dashboard` cho Admin. Trang dành riêng cho khách không thể là đích.
- Các route của Toàn và Thành bên dưới là tên giao diện đang chờ. Test kiểm đúng method khi module thêm route thực tế. Route hạ tầng `GET /up` không nằm trong bảng 33 tên giao diện.

| Chủ | Tên route | Method | Middleware ngoài web |
| --- | --- | --- | --- |
| Khoa | `home` | GET | Mở cho mọi người |
| Khoa | `login` | GET | `guest` |
| Khoa | `login.submit` | POST | `guest` |
| Khoa | `register` | GET | `guest` |
| Khoa | `register.submit` | POST | `guest` |
| Khoa | `logout` | POST | `auth` |
| Khoa | `password.change` | GET | `auth` |
| Khoa | `password.change.update` | PUT | `auth` |
| Khoa | `health.profile.edit` | GET | `auth` |
| Khoa | `health.profile.update` | PUT | `auth` |
| Khoa | `health.weights.index` | GET | `auth` |
| Khoa | `health.weights.store` | POST | `auth` |
| Khoa | `health.weights.destroy` | DELETE | `auth` |
| Khoa | `admin.dashboard` | GET | `auth`, `role:admin` |
| Khoa | `admin.users.index` | GET | `auth`, `role:admin` |
| Khoa | `admin.users.toggle-status` | PATCH | `auth`, `role:admin` |
| Khoa | `admin.users.toggle-role` | PATCH | `auth`, `role:admin` |
| Toàn | `workout.exercises.index` | GET | Mở cho mọi người |
| Toàn | `workout.logs.index` | GET | `auth` |
| Toàn | `workout.plans.index` | GET | `auth` |
| Toàn | `admin.muscle-groups.index` | GET | `auth`, `role:admin` |
| Toàn | `admin.exercises.index` | GET | `auth`, `role:admin` |
| Toàn | `coach.workout-plans.index` | GET | `auth`, `role:coach` |
| Toàn | `coach.workout-plans.create` | GET | `auth`, `role:coach` |
| Toàn | `membership.index` | GET | `auth` |
| Toàn | `admin.membership-plans.index` | GET | `auth`, `role:admin` |
| Thành | `dashboard` | GET | `auth` |
| Thành | `nutrition.meal-logs.index` | GET | `auth` |
| Thành | `nutrition.water-logs.index` | GET | `auth` |
| Thành | `admin.foods.index` | GET | `auth`, `role:admin` |
| Thành | `articles.index` | GET | Mở cho mọi người |
| Thành | `admin.articles.index` | GET | `auth`, `role:admin` |
| Thành | `coach.articles.index` | GET | `auth`, `role:coach` |

## User, layout và JavaScript

- `User` có `id`, `name`, `email`, `email_verified_at`, `password`, `role`, `is_active`, `avatar`, `remember_token`, `created_at`, `updated_at`. Các hằng số là `ROLE_USER`, `ROLE_COACH`, `ROLE_ADMIN`. Kiểm vai trò bằng cột `role` và hằng số. Model hiện có `healthProfile()` và `weightLogs()`. Thêm quan hệ mới ở cuối class, mỗi phương thức một khối.
- Các trang người tập dùng `@extends('layouts.app')`, đặt `@section('title', ...)`, `@section('page_title', ...)` và `@section('content')`. Có thể dùng `topbar_actions` cho nút ở thanh đầu trang. Trang Coach và Admin dùng `layouts.coach` hoặc `layouts.admin`. Đặt script riêng bằng `@push('scripts')`.
- Layout đã render `<x-flash-alert />` ở khu vực tài khoản, hỗ trợ `success`, `status`, `error`, `warning`, `info`. Dùng `<x-form-field name="..." label="..." />` để đọc old input và lỗi trường. `<x-pagination :paginator="$items" item-label="bản ghi" />` giữ query string.
- `<x-confirm-modal />` đã có trong `layouts.base`. Ví dụ nút xóa trong view kế thừa layout.

~~~blade
<button type="button" data-confirm-trigger
        data-action="{{ route('health.weights.destroy', $log) }}"
        data-method="DELETE" data-title="Xóa bản ghi cân nặng">
    Xóa
</button>
~~~

- JS dùng POST kèm CSRF và trường `_method`. `data-expected-active` và `data-expected-role` chỉ cần ở thao tác cần kiểm trạng thái cũ. Hai trường ẩn mặc định vô hiệu.
- `public/js/fittrack.js` là file dùng chung. Đặt JS của module ở file riêng để tránh thay hành vi dùng chung. README cũ chỉ vị trí `resources/js`. Hiện Blade trực tiếp nạp `public/js/fittrack.js` và `public/js/weight-chart.js`. Chart.js và Bootstrap được tải qua CDN. Giữ cách nạp hiện tại khi ghép.

## Nguồn dữ liệu Dashboard của Thành

| Chỉ số | Nguồn |
| --- | --- |
| BMI, BMR, TDEE, calo mục tiêu | Các cột `bmi`, `bmr`, `tdee` trong `health_profiles`. Calo mục tiêu đi qua `calorieTargetForDisplay()` để áp dụng [quy tắc hiển thị chung](KHOA_QUYET_DINH_CALO.md) |
| Cân nặng hiện tại và mục tiêu | `health_profiles.current_weight_kg`, `target_weight_kg`. Khi có nhật ký, lần cân mới nhất đồng bộ vào hồ sơ |
| Biểu đồ cân nặng | `weight_logs` của user hiện tại theo `log_date`, dùng `weight_kg` |
| Nước uống | Mục tiêu từ `health_profiles.water_goal_ml`, mặc định 2000 ml khi chưa có hồ sơ. Lượng đã uống từ `water_logs.amount_ml` |
| Calo từng ngày | Tổng `meal_logs.calories` và tổng `workout_logs.calories_burned` được truy vấn riêng theo user và `log_date` |

Các mục cần hồ sơ trả về `null` khi hồ sơ chưa có. Nhật ký cân nặng có thể tồn tại trước khi người dùng tạo hồ sơ. BMR/TDEE là số đã lưu và có thể chậm cập nhật sau sinh nhật.

`HealthCalculatorService::calculate()` nhận chiều cao, cân nặng, ngày sinh, giới tính, mức vận động, mục tiêu và ngày tham chiếu tùy chọn. `classifyBmi()` nhận BMI đã làm tròn. `HealthProfileService` cung cấp `saveProfile()`, `recordWeight()` và `deleteWeight()`. `syncFromWeightLogs()` là phương thức nội bộ, được gọi khi ghi hoặc xóa cân nặng. Dashboard đọc các cột đã lưu để cùng kết quả với hồ sơ.

Admin dùng `DB::table('workout_logs')->count()` nếu có bảng. Khi ghép module tập luyện, nối với model của Toàn và quyết định cách vô hiệu cache sau khi ghi tập. Dashboard Admin đếm người dùng có Premium còn hạn qua `UserSubscription::currentPremium()`. Truy vấn chạy mỗi lần mở trang để phản ánh kích hoạt và thời điểm sang ngày.

## Migration, kiểm thử và Git

- Dùng `database/health_fitness_db.sql` làm chuẩn tên bảng, kiểu và cột. Đặt timestamp migration mới sau migration `users` và sau bảng mà migration mới tham chiếu. Giữ các migration Mốc 1–3, thêm migration riêng khi phát triển module.
- HTTP test dùng `RefreshDatabase` trên SQLite `:memory:`. `UserFactory` có `admin()`, `coach()`, `inactive()`, `unverified()`. `HealthProfileFactory` có `withCalculatedMetrics()`. `WeightLogFactory` tạo log theo ngày, có thể dùng `for($user)`.
- Dùng `$this->app['auth']->forgetGuards()` giữa các request nếu ca kiểm cần đọc lại người dùng từ DB. Dùng `travelTo()` cho biên ngày và tuổi. CHECK của hồ sơ/cân nặng được thêm trên MySQL/MariaDB. SQLite chỉ dùng để kiểm tìm kiếm hoa thường ASCII và ký tự đại diện theo nghĩa đen. Kiểm tìm tiếng Việt có/không dấu trên MySQL theo collation.
- Sau khi pull, chạy `composer install` nếu `composer.lock` đổi, rồi `php artisan migrate` trên DB dev. Trao đổi trước khi thêm package. Gộp cập nhật từ `dev` vào nhánh mình thường xuyên và chạy `php artisan test` trước khi mở PR.
- Trên `SESSION_DRIVER=database`, đổi mật khẩu thu hồi các phiên cũ và giữ trình duyệt đang thực hiện. Khóa tài khoản thu hồi cả phiên và cookie ghi nhớ. Khi mở lại, người dùng đăng nhập mới. Các luồng này dùng bảng `sessions` và `users.remember_token` hiện có.
- Mốc 7 đã gom thông báo vào `lang/vi`. Mốc 8 đã Việt hóa các lỗi validation và trang 419. Mốc 9 đã hoàn tất điều hướng theo vai trò và thống kê Premium. Xem `KHOA_QUYET_DINH_CALO.md` cho quyết định còn mở về calo mục tiêu.

## Thông báo tiếng Việt

- `lang/vi/khoa_auth.php`, `khoa_health.php` và `khoa_admin.php` chứa thông báo PHP của Khoa. Mỗi module tạo file riêng, ví dụ `lang/vi/toan_workout.php` và `lang/vi/thanh_nutrition.php`. Thêm khóa vào file của module mình.
- `lang/vi/validation.php` dùng chung. Chỉ thêm khóa mới khi nhóm cần dùng chung. Dùng `attributes` cho tên trường dùng chung và `attributes()` trong Form Request khi tên trường phụ thuộc màn hình. Các quy tắc `bail`, `sometimes` và `nullable` điều khiển validation và không có thông báo riêng.
- Dùng `__('toan_workout.plans.saved')` để đọc câu. Với câu như `Còn :seconds giây.`, truyền tham số `['seconds' => $seconds]`. Giữ tên khóa flash và lỗi, ví dụ `success`, `auth` và `account_locked`.
- Ứng dụng mặc định locale `vi`, fallback `en`. Form Request của Toàn và Thành chỉ cần khai báo quy tắc và đặt tên trường qua `attributes()` khi cần. Laravel tự lấy lỗi mặc định đã dịch từ danh mục dùng chung. Dùng `messages()` khi cần câu riêng cho nghiệp vụ hoặc ngữ cảnh. Trang hết phiên HTTP 419 có hướng dẫn tiếng Việt.
