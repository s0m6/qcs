<?php

namespace Tests\Feature;

use App\Enums\QuoteStatus;
use App\Models\Category;
use App\Models\CategoryItem;
use App\Models\Quote;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryAndQuoteWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_create_category_items_quotes_with_attachments_and_prices(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['has_all_categories' => true]);
        $admin->assignRole('super-admin');

        $this->actingAs($admin)
            ->post(route('categories.store'), [
                'name' => 'سباكة',
                'description' => 'أعمال السباكة',
                'color' => 'indigo',
            ])
            ->assertRedirect();

        $category = Category::where('name', 'سباكة')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('categories.items.store', $category), [
                'bulk_names' => "ماسورة 4 بوصة\nمحبس دفن",
                'unit' => 'حبة',
            ])
            ->assertRedirect();

        $this->assertCount(2, $category->items);

        $file = UploadedFile::fake()->create('quote1.pdf', 120, 'application/pdf');

        $this->actingAs($admin)
            ->post(route('categories.quotes.store', $category), [
                'title' => 'عرض 1',
                'notes' => 'ملاحظة العرض الأول',
                'attachments' => [$file],
            ])
            ->assertRedirect();

        $quote = Quote::where('title', 'عرض 1')->firstOrFail();
        $this->assertEquals(QuoteStatus::Draft, $quote->status);
        $this->assertCount(1, $quote->attachments);
        Storage::disk('local')->assertExists($quote->attachments->first()->file_path);

        $items = $category->items;

        $this->actingAs($admin)
            ->postJson(route('categories.quotes.prices', [$category, $quote]), [
                'prices' => [
                    ['category_item_id' => $items[0]->id, 'price' => 100],
                    ['category_item_id' => $items[1]->id, 'price' => 250.5],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'saved' => true,
                'total' => 350.5,
            ]);
    }

    public function test_approved_quote_stores_approval_date_and_locks_prices(): void
    {
        $approver = User::factory()->create(['has_all_categories' => true]);
        $approver->assignRole('procurement-manager');

        $category = Category::factory()->create(['created_by' => $approver->id]);
        $item = CategoryItem::factory()->create(['category_id' => $category->id]);
        $quote = Quote::factory()->create(['category_id' => $category->id, 'status' => QuoteStatus::Draft]);

        $this->actingAs($approver)
            ->postJson(route('categories.quotes.prices', [$category, $quote]), [
                'prices' => [
                    ['category_item_id' => $item->id, 'price' => 500],
                ],
            ])
            ->assertOk();

        $this->actingAs($approver)
            ->post(route('categories.quotes.approve', [$category, $quote]), [
                'approved_at' => '2026-12-05',
                'approval_notes' => 'اعتماد نهائي',
            ])
            ->assertRedirect();

        $quote->refresh();
        $this->assertEquals(QuoteStatus::Approved, $quote->status);
        $this->assertEquals('2026-12-05', $quote->approved_at?->toDateString());
        $this->assertEquals($approver->id, $quote->approved_by);

        $this->actingAs($approver)
            ->postJson(route('categories.quotes.prices', [$category, $quote]), [
                'prices' => [
                    ['category_item_id' => $item->id, 'price' => 999],
                ],
            ])
            ->assertStatus(422);

        $this->actingAs($approver)
            ->delete(route('categories.quotes.destroy', [$category, $quote]))
            ->assertSessionHasErrors('quote');

        $this->assertDatabaseHas('quote_item_prices', [
            'quote_id' => $quote->id,
            'category_item_id' => $item->id,
            'price' => 500.00,
        ]);
    }

    public function test_comparison_page_computes_price_and_percentage_differences(): void
    {
        $user = User::factory()->create(['has_all_categories' => true]);
        $user->assignRole('procurement-manager');

        $category = Category::factory()->create(['name' => 'كهرباء']);
        $item1 = CategoryItem::factory()->create(['category_id' => $category->id, 'name' => 'كيبل 16 ملم']);
        $item2 = CategoryItem::factory()->create(['category_id' => $category->id, 'name' => 'قاطع 100 أمبير']);

        $quoteA = Quote::factory()->create(['category_id' => $category->id, 'title' => 'عرض أ']);
        $quoteB = Quote::factory()->create(['category_id' => $category->id, 'title' => 'عرض ب']);

        $quoteA->prices()->create(['category_item_id' => $item1->id, 'price' => 100]);
        $quoteA->prices()->create(['category_item_id' => $item2->id, 'price' => 200]);

        $quoteB->prices()->create(['category_item_id' => $item1->id, 'price' => 125]);
        $quoteB->prices()->create(['category_item_id' => $item2->id, 'price' => 180]);

        $response = $this->actingAs($user)->get(route('categories.compare', [
            'category' => $category,
            'item_ids' => [$item1->id, $item2->id],
            'quote_ids' => [$quoteA->id, $quoteB->id],
            'base_quote_id' => $quoteA->id,
        ]));

        $response->assertOk();
        $response->assertSee('كيبل 16 ملم');
        $response->assertSee('+25.00');
        $response->assertSee('+25.00%');
        $response->assertSee('-20.00');
        $response->assertSee('-10.00%');
    }
}
