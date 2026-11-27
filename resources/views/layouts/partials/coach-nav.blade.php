<div class="ft-sidebar-section-label">Quản lý giáo án</div>
<x-sidebar-link route="coach.workout-plans.index" icon="bi-calendar2-check" label="Giáo án của tôi" />
<x-sidebar-link route="coach.workout-plans.create" icon="bi-plus-circle" label="Tạo giáo án mới" />
<x-sidebar-link route="workout.exercises.index" icon="bi-collection-play" label="Thư viện bài tập" />

<div class="ft-sidebar-section-label">Nội dung chia sẻ</div>
<x-sidebar-link route="coach.articles.index" icon="bi-pencil-square" label="Bài viết sức khỏe" :hide-if-missing="true" />

<div class="ft-sidebar-section-label">Tài khoản cá nhân</div>
<x-sidebar-link route="health.profile.edit" icon="bi-person-heart" label="Hồ sơ sức khỏe của tôi" />
<x-sidebar-link route="password.change" icon="bi-key" label="Đổi mật khẩu" />
