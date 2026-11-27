<div class="ft-sidebar-section-label">Tổng quan &amp; Tài khoản</div>
<x-sidebar-link route="admin.dashboard" icon="bi-grid-1x2" label="Tổng quan quản trị" />
<x-sidebar-link route="admin.users.index" icon="bi-people" label="Quản lý tài khoản" />

<div class="ft-sidebar-section-label">Dữ liệu tập luyện</div>
<x-sidebar-link route="admin.muscle-groups.index" icon="bi-diagram-3" label="Nhóm cơ" />
<x-sidebar-link route="admin.exercises.index" icon="bi-activity" label="Thư viện bài tập" />
<x-sidebar-link route="admin.membership-plans.index" icon="bi-stars" label="Gói hội viên" :hide-if-missing="true" />

<div class="ft-sidebar-section-label">Dữ liệu dinh dưỡng</div>
<x-sidebar-link route="admin.foods.index" icon="bi-basket2" label="Thư viện thực phẩm" />
<x-sidebar-link route="admin.articles.index" icon="bi-newspaper" label="Quản lý bài viết" :hide-if-missing="true" />

<div class="ft-sidebar-section-label">Hệ thống</div>
<x-sidebar-link route="password.change" icon="bi-key" label="Đổi mật khẩu" />
