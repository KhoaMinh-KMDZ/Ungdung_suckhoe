<?php

namespace Tests\Feature\Articles;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_coach_can_write_publish_and_filter_articles_without_exposing_drafts(): void
    {
        Storage::fake('public');
        $coach = User::factory()->coach()->create();
        $this->get(route('coach.articles.create'))->assertRedirect(route('login'));
        $this->actingAs($coach)->get(route('coach.articles.create'))->assertOk();
        $content = '<script>alert("test")</script>';
        $draft = [
            'title' => 'Cách theo dõi nhật ký',
            'category' => 'Hướng dẫn',
            'content' => $content,
            'is_published' => 0,
        ];

        $this->post(route('coach.articles.store'), $draft + [
            'author_id' => User::factory()->create()->id,
            'thumbnail' => new UploadedFile(base_path('tests/Fixtures/Health/avatar.png'), 'cover.png', 'image/png', null, true),
        ])->assertRedirect(route('coach.articles.index'))->assertSessionHasNoErrors();

        $article = Article::sole();
        $this->assertSame($coach->id, (int) $article->author_id);
        Storage::disk('public')->assertExists($article->thumbnail);
        $public = route('articles.show', ['article' => $article->slug]);
        $this->get($public)->assertNotFound();

        $draft['is_published'] = 1;
        $this->put(route('coach.articles.update', $article), $draft)
            ->assertRedirect(route('coach.articles.index'));

        $this->get($public)->assertOk()->assertSee($content)->assertDontSee($content, false);
        $this->get(route('articles.index', ['q' => 'nhật ký', 'category' => 'Hướng dẫn']))
            ->assertOk()->assertSee($article->title);
        $this->get(route('articles.index', ['category' => 'Khác']))->assertDontSee($article->title);
    }

    public function test_guest_can_read_public_articles_and_management_enforces_author_and_role(): void
    {
        $owner = User::factory()->coach()->create();
        $other = User::factory()->coach()->create();
        $admin = User::factory()->admin()->create();
        $article = Article::create([
            'title' => 'Bài của Coach',
            'category' => 'Nhật ký',
            'slug' => 'bai-cua-coach',
            'content' => 'Nội dung mẫu',
            'author_id' => $owner->id,
            'is_published' => true,
        ]);

        $this->get(route('articles.show', ['article' => $article->slug]))->assertOk();
        $this->actingAs($other)->get(route('coach.articles.index'))->assertOk()->assertDontSee($article->title);
        $this->get(route('coach.articles.edit', $article))->assertForbidden();
        $this->put(route('coach.articles.update', $article), [])->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.articles.store'), [])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.articles.edit', $article))->assertOk();
        $this->put(route('admin.articles.update', $article), [
            'title' => $article->title,
            'category' => $article->category,
            'content' => $article->content,
            'is_published' => 0,
        ])->assertRedirect(route('admin.articles.index'));
        $this->assertFalse($article->fresh()->is_published);
        $this->assertSame($owner->id, (int) $article->fresh()->author_id);
    }
}
