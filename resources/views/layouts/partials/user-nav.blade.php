<div class="ft-sidebar-section-label">Sức khỏe cá nhân</div>
<x-sidebar-link route="dashboard" icon="bi-speedometer2" label="Tổng quan hôm nay" />
<x-sidebar-link route="health.profile.edit" icon="bi-person-heart" label="Hồ sơ sức khỏe" />
<x-sidebar-link route="health.weights.index" icon="bi-graph-down-arrow" label="Nhật ký cân nặng" />

<div class="ft-sidebar-section-label">Tập luyện</div>
<x-sidebar-link route="workout.exercises.index" icon="bi-collection-play" label="Thư viện bài tập" />
<x-sidebar-link route="workout.logs.index" icon="bi-journal-check" label="Nhật ký tập luyện" />
<x-sidebar-link route="workout.plans.index" icon="bi-calendar2-week" label="Giáo án tập luyện" />

<div class="ft-sidebar-section-label">Dinh dưỡng</div>
<x-sidebar-link route="nutrition.meal-logs.index" icon="bi-egg-fried" label="Nhật ký ăn uống" />
<x-sidebar-link route="nutrition.water-logs.index" icon="bi-droplet" label="Theo dõi uống nước" />
<x-sidebar-link route="articles.index" icon="bi-journal-richtext" label="Kiến thức sức khỏe" :hide-if-missing="true" />
<x-sidebar-link route="membership.index" icon="bi-stars" label="Gói hội viên" :hide-if-missing="true" />

@if (in_array($user->role ?? '', ['coach', 'admin'], true))
    <div class="ft-sidebar-section-label">Khu vực chuyên môn</div>
    @if (($user->role ?? '') === 'coach')
        <x-sidebar-link route="coach.workout-plans.index" icon="bi-award" label="Khu vực Coach/PT" />
    @endif
    @if (($user->role ?? '') === 'admin')
        <x-sidebar-link route="admin.dashboard" icon="bi-shield-check" label="Trang quản trị" />
    @endif
@endif

<div class="ft-sidebar-section-label">Tài khoản</div>
<x-sidebar-link route="password.change" icon="bi-key" label="Đổi mật khẩu" />
