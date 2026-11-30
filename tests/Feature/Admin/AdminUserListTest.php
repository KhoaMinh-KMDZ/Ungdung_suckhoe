<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminUserListTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_paginates_in_id_order_and_preserves_filters_in_links_and_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $members = User::factory()->count(13)->create(['name' => 'List Group', 'is_active' => true]);
        User::factory()->coach()->create(['name' => 'List Group']);
        $filters = ['q' => ' List Group ', 'role' => 'user', 'status' => 'active'];

        $this->actingAs($admin);
        $first = $this->get(route('admin.users.index', $filters))->assertOk()
            ->assertSee('class="page-link"', false);
        $this->assertSame($members->take(10)->modelKeys(), $this->ids($first));
        parse_str(parse_url($first->viewData('users')->nextPageUrl(), PHP_URL_QUERY), $nextQuery);
        $this->assertSame(['q' => 'List Group', 'role' => 'user', 'status' => 'active', 'page' => '2'], $nextQuery);

        $second = $this->get(route('admin.users.index', [...$filters, 'page' => 2]))->assertOk();
        $this->assertSame($members->skip(10)->values()->modelKeys(), $this->ids($second));
        $this->assertStringContainsString(
            'data-action="'.e(route('admin.users.toggle-status', [
                'user' => $members->last()->id, 'q' => 'List Group', 'role' => 'user', 'status' => 'active', 'page' => 2,
            ])).'"',
            $second->getContent(),
        );
        $second->assertSee('name="expected_active"', false)->assertSee('name="expected_role"', false)
            ->assertSee('data-expected-active="1"', false)->assertSee('data-expected-role="user"', false);
    }

    public function test_it_searches_name_and_email_case_insensitively_and_escapes_wildcards(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Admin Sample', 'email' => 'admin@healthapp.test']));
        $percent = User::factory()->create(['name' => 'ALPHA 100%', 'email' => 'first@healthapp.test']);
        $underscore = User::factory()->create(['name' => 'a_b', 'email' => 'second@healthapp.test']);
        $bang = User::factory()->create(['name' => 'Bang!mark', 'email' => 'custom-token@healthapp.test']);
        User::factory()->create(['name' => 'Plain 1000 acb', 'email' => 'plain@healthapp.test']);

        foreach ([
            [' alpha ', $percent],
            ['CUSTOM-TOKEN', $bang],
            ['%', $percent],
            ['_', $underscore],
            ['!', $bang],
        ] as [$search, $account]) {
            $response = $this->get(route('admin.users.index', ['q' => $search]))->assertOk();
            $this->assertSame([$account->id], $this->ids($response));
        }
    }

    public function test_roles_and_status_can_be_combined_and_invalid_filters_are_ignored(): void
    {
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->coach()->inactive()->create(['name' => 'Marked Coach']);
        $member = User::factory()->create(['name' => 'Marked User']);
        $this->actingAs($admin);

        foreach (['admin' => $admin, 'coach' => $coach, 'user' => $member] as $role => $account) {
            $this->assertSame([$account->id], $this->ids($this->get(route('admin.users.index', ['role' => $role]))->assertOk()));
        }

        $this->assertSame([$coach->id], $this->ids($this->get(route('admin.users.index', [
            'q' => 'Marked', 'role' => 'coach', 'status' => 'locked',
        ]))->assertOk()));

        $this->assertSame([$admin->id, $member->id], $this->ids(
            $this->get(route('admin.users.index', ['status' => 'active']))->assertOk()
        ));
        $this->assertSame([$admin->id, $coach->id, $member->id], $this->ids(
            $this->get(route('admin.users.index', ['role' => 'invalid', 'status' => 'invalid', 'q' => ['invalid']]))->assertOk()
        ));
    }

    public function test_admin_actions_are_hidden_escaped_and_do_not_query_per_row(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $account = User::factory()->inactive()->create(['name' => '<script>sample</script>']);
        $this->actingAs($admin);

        DB::enableQueryLog();
        try {
            $response = $this->get(route('admin.users.index'))->assertOk();
            $smallPageQueries = count(DB::getQueryLog());

            $response->assertSee('Bạn')->assertSee('Mở khóa')->assertSee('Cấp Coach')
                ->assertSee('<script>sample</script>')
                ->assertDontSee('<script>sample</script>', false);

            foreach ([$admin, $otherAdmin] as $protected) {
                $response->assertDontSee(route('admin.users.toggle-status', $protected))
                    ->assertDontSee(route('admin.users.toggle-role', $protected));
            }
            $response->assertSee(route('admin.users.toggle-status', $account));

            User::factory()->count(7)->create();
            DB::flushQueryLog();
            $this->get(route('admin.users.index'))->assertOk();
            $this->assertSame($smallPageQueries, count(DB::getQueryLog()));
        } finally {
            DB::disableQueryLog();
        }
    }

    private function ids(TestResponse $response): array
    {
        return $response->viewData('users')->getCollection()->modelKeys();
    }
}
