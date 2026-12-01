<?php

namespace Tests\Feature\Lang;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizedErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_post_without_a_csrf_token_shows_the_vietnamese_419_page(): void
    {
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->post(route('login.submit'))
            ->assertStatus(419)
            ->assertSee('Phiên làm việc đã hết hạn')
            ->assertSee('Vui lòng quay lại trang trước, tải lại trang và thử lại.')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_existing_web_error_pages_keep_their_vietnamese_headings(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Bạn không có quyền truy cập trang này');

        $this->get('/missing-fittrack-page')
            ->assertNotFound()
            ->assertSee('Không tìm thấy trang bạn yêu cầu');
    }
}
