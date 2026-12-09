<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Quote;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_category_scoped_user_can_create_quotes_only_in_assigned_category_and_cannot_approve(): void
    {
        $plumbing = Category::factory()->create(['name' => 'سباكة']);
        $electrical = Category::factory()->create(['name' => 'كهرباء']);

        $user = User::factory()->create(['has_all_categories' => false]);
        $user->assignRole('quote-editor');

        $plumbing->users()->attach($user->id, [
            'can_view' => true,
            'can_manage_items' => true,
            'can_create_quotes' => true,
            'can_approve_quotes' => false,
        ]);

        // Can access and create quote in plumbing
        $this->actingAs($user)
            ->get(route('categories.show', $plumbing))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('categories.quotes.store', $plumbing), [
                'title' => 'عرض سباكة 1',
            ])
            ->assertRedirect();

        $quote = Quote::where('title', 'عرض سباكة 1')->firstOrFail();

        // Cannot approve in plumbing
        $this->actingAs($user)
            ->post(route('categories.quotes.approve', [$plumbing, $quote]), [
                'approved_at' => '2026-12-08',
            ])
            ->assertForbidden();

        // Cannot access electrical
        $this->actingAs($user)
            ->get(route('categories.show', $electrical))
            ->assertForbidden();
    }

    public function test_admin_can_create_user_with_category_permissions_and_manage_roles(): void
    {
        $admin = User::factory()->create(['has_all_categories' => true]);
        $admin->assignRole('super-admin');

        $category = Category::factory()->create(['name' => 'دهانات']);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'محمد',
                'email' => 'mohammed@example.com',
                'password' => 'secret123',
                'role' => 'quote-editor',
                'has_all_categories' => 0,
                'category_permissions' => [
                    $category->id => [
                        'can_view' => 1,
                        'can_create_quotes' => 1,
                    ],
                ],
            ])
            ->assertRedirect();

        $createdUser = User::where('email', 'mohammed@example.com')->firstOrFail();
        $this->assertTrue($createdUser->canInCategory($category, 'create_quotes'));
        $this->assertFalse($createdUser->canInCategory($category, 'approve_quotes'));

        $this->actingAs($admin)
            ->post(route('roles.store'), [
                'name' => 'custom-approver',
                'permissions' => ['categories.view', 'quotes.approve'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('roles', ['name' => 'custom-approver']);
    }

    public function test_non_admin_cannot_access_users_or_roles_sections(): void
    {
        $editor = User::factory()->create(['has_all_categories' => false]);
        $editor->assignRole('quote-editor');

        $this->actingAs($editor)->get(route('users.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('roles.index'))->assertForbidden();
    }
}
