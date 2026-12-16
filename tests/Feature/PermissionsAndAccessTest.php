<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryItem;
use App\Models\PriceApproval;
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

    public function test_category_scoped_user_can_create_quotes_only_in_assigned_category_and_cannot_lock_or_approve_prices(): void
    {
        $plumbing = Category::factory()->create(['name' => 'سباكة']);
        $electrical = Category::factory()->create(['name' => 'كهرباء']);

        $user = User::factory()->create(['has_all_categories' => false]);
        $user->assignRole('quote-editor');

        $plumbing->users()->attach($user->id, [
            'can_view' => true,
            'can_manage_items' => true,
            'can_create_quotes' => true,
            'can_lock_quotes' => false,
            'can_approve_prices' => false,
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

        $quote1 = Quote::where('title', 'عرض سباكة 1')->firstOrFail();
        $quote2 = Quote::factory()->create(['category_id' => $plumbing->id, 'title' => 'عرض سباكة 2']);
        $item = CategoryItem::factory()->create(['category_id' => $plumbing->id]);
        $quote1->prices()->create(['category_item_id' => $item->id, 'price' => 50]);
        $quote2->prices()->create(['category_item_id' => $item->id, 'price' => 60]);

        // Cannot lock in plumbing
        $this->actingAs($user)
            ->post(route('categories.quotes.lock', [$plumbing, $quote1]), [
                'locked_at' => '2026-12-08',
            ])
            ->assertForbidden();

        // Cannot approve prices in plumbing
        $this->actingAs($user)
            ->post(route('categories.price-approvals.store', $plumbing), [
                'item_ids' => [$item->id],
                'quote_ids' => [$quote1->id, $quote2->id],
            ])
            ->assertForbidden();

        // Cannot access electrical
        $this->actingAs($user)
            ->get(route('categories.show', $electrical))
            ->assertForbidden();
    }

    public function test_user_with_lock_permission_can_lock_and_unlock_but_cannot_approve_prices_without_price_permission(): void
    {
        $category = Category::factory()->create(['name' => 'دهانات']);
        $item = CategoryItem::factory()->create(['category_id' => $category->id]);
        $quote1 = Quote::factory()->create(['category_id' => $category->id]);
        $quote2 = Quote::factory()->create(['category_id' => $category->id]);
        $quote1->prices()->create(['category_item_id' => $item->id, 'price' => 100]);
        $quote2->prices()->create(['category_item_id' => $item->id, 'price' => 120]);

        $locker = User::factory()->create(['has_all_categories' => false]);
        $locker->assignRole('quote-editor');

        $category->users()->attach($locker->id, [
            'can_view' => true,
            'can_manage_items' => false,
            'can_create_quotes' => false,
            'can_lock_quotes' => true,
            'can_approve_prices' => false,
        ]);

        $this->actingAs($locker)
            ->post(route('categories.quotes.lock', [$category, $quote1]), [
                'locked_at' => '2026-12-13',
            ])
            ->assertRedirect();

        $this->assertTrue($quote1->fresh()->isLocked());

        $this->actingAs($locker)
            ->post(route('categories.quotes.unlock', [$category, $quote1]))
            ->assertRedirect();

        $this->assertTrue($quote1->fresh()->isOpen());

        $this->actingAs($locker)
            ->post(route('categories.price-approvals.store', $category), [
                'item_ids' => [$item->id],
                'quote_ids' => [$quote1->id, $quote2->id],
            ])
            ->assertForbidden();

        $approval = PriceApproval::factory()->create(['category_id' => $category->id]);
        $this->actingAs($locker)
            ->delete(route('categories.price-approvals.destroy', [$category, $approval]))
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
                        'can_lock_quotes' => 1,
                    ],
                ],
            ])
            ->assertRedirect();

        $createdUser = User::where('email', 'mohammed@example.com')->firstOrFail();
        $this->assertTrue($createdUser->canInCategory($category, 'create_quotes'));
        $this->assertTrue($createdUser->canInCategory($category, 'lock_quotes'));
        $this->assertFalse($createdUser->canInCategory($category, 'approve_prices'));

        $this->actingAs($admin)
            ->post(route('roles.store'), [
                'name' => 'custom-approver',
                'permissions' => ['categories.view', 'quotes.lock', 'prices.approve'],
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
