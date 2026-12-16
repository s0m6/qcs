<?php

namespace Tests\Feature;

use App\Enums\QuoteStatus;
use App\Models\Category;
use App\Models\CategoryItem;
use App\Models\PriceApproval;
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
                'color' => 'gold',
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
        $this->assertEquals(QuoteStatus::Open, $quote->status);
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

    public function test_quote_can_be_locked_with_date_and_unlocked_again(): void
    {
        $manager = User::factory()->create(['has_all_categories' => true]);
        $manager->assignRole('procurement-manager');

        $category = Category::factory()->create(['created_by' => $manager->id]);
        $item = CategoryItem::factory()->create(['category_id' => $category->id]);
        $quote = Quote::factory()->create(['category_id' => $category->id, 'status' => QuoteStatus::Open]);

        $this->actingAs($manager)
            ->postJson(route('categories.quotes.prices', [$category, $quote]), [
                'prices' => [
                    ['category_item_id' => $item->id, 'price' => 500],
                ],
            ])
            ->assertOk();

        // Lock quote with date
        $this->actingAs($manager)
            ->post(route('categories.quotes.lock', [$category, $quote]), [
                'locked_at' => '2026-12-05',
                'lock_notes' => 'إقفال نهائي للمرحلة',
            ])
            ->assertRedirect();

        $quote->refresh();
        $this->assertEquals(QuoteStatus::Locked, $quote->status);
        $this->assertEquals('2026-12-05', $quote->locked_at?->toDateString());
        $this->assertEquals($manager->id, $quote->locked_by);

        // Editing prices or deleting while locked is blocked
        $this->actingAs($manager)
            ->postJson(route('categories.quotes.prices', [$category, $quote]), [
                'prices' => [
                    ['category_item_id' => $item->id, 'price' => 999],
                ],
            ])
            ->assertStatus(422);

        $this->actingAs($manager)
            ->delete(route('categories.quotes.destroy', [$category, $quote]))
            ->assertSessionHasErrors('quote');

        // Unlock quote
        $this->actingAs($manager)
            ->post(route('categories.quotes.unlock', [$category, $quote]))
            ->assertRedirect();

        $quote->refresh();
        $this->assertEquals(QuoteStatus::Open, $quote->status);
        $this->assertNull($quote->locked_at);
        $this->assertNull($quote->locked_by);

        // Editing prices works again after unlock
        $this->actingAs($manager)
            ->postJson(route('categories.quotes.prices', [$category, $quote]), [
                'prices' => [
                    ['category_item_id' => $item->id, 'price' => 450],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('quote_item_prices', [
            'quote_id' => $quote->id,
            'category_item_id' => $item->id,
            'price' => 450.00,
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
        $response->assertSee('اعتماد السعر');
        $response->assertDontSee('أعلى تفاوت');
        $response->assertDontSee('الفرق بين الأعلى والأقل إجمالاً');
        $response->assertSee('+25.00');
        $response->assertSee('+25.00%');
        $response->assertSee('-20.00');
        $response->assertSee('-10.00%');
    }

    public function test_price_approval_saves_immutable_json_snapshot_and_renders_chronologically_with_new_quotes(): void
    {
        $manager = User::factory()->create(['name' => 'أحمد المشتريات', 'has_all_categories' => true]);
        $manager->assignRole('procurement-manager');

        $category = Category::factory()->create(['name' => 'سباكة', 'created_by' => $manager->id]);
        $item1 = CategoryItem::factory()->create(['category_id' => $category->id, 'name' => 'ماسورة 4 بوصة', 'sort_order' => 1]);
        $item2 = CategoryItem::factory()->create(['category_id' => $category->id, 'name' => 'محبس دفن', 'sort_order' => 2]);

        $q1 = Quote::factory()->create(['category_id' => $category->id, 'title' => 'عرض 1', 'sort_order' => 1]);
        $q2 = Quote::factory()->create(['category_id' => $category->id, 'title' => 'عرض 2', 'sort_order' => 2]);
        $q3 = Quote::factory()->create(['category_id' => $category->id, 'title' => 'عرض 3', 'sort_order' => 3]);

        $q1->prices()->create(['category_item_id' => $item1->id, 'price' => 45]);
        $q1->prices()->create(['category_item_id' => $item2->id, 'price' => 120]);

        $q2->prices()->create(['category_item_id' => $item1->id, 'price' => 40]);
        $q2->prices()->create(['category_item_id' => $item2->id, 'price' => 130]);

        $q3->prices()->create(['category_item_id' => $item1->id, 'price' => 48]);
        $q3->prices()->create(['category_item_id' => $item2->id, 'price' => 115]);

        // Approve lowest prices from the 3 quotes
        $this->actingAs($manager)
            ->post(route('categories.price-approvals.store', $category), [
                'item_ids' => [$item1->id, $item2->id],
                'quote_ids' => [$q1->id, $q2->id, $q3->id],
                'base_quote_id' => $q1->id,
                'title' => 'اعتماد سعر #1',
                'notes' => 'اعتماد أقل الأسعار للدفعة الأولى',
            ])
            ->assertRedirect(route('categories.show', $category));

        $approval = PriceApproval::where('category_id', $category->id)->firstOrFail();
        $this->assertEquals(4, $approval->sort_order);
        $this->assertEquals($manager->id, $approval->approved_by);
        $this->assertNotNull($approval->approved_at);
        $this->assertEquals(155.00, (float) $approval->total_amount);

        $priceMap = $approval->itemPriceMap();
        $this->assertEquals(40.0, $priceMap[$item1->id]);
        $this->assertEquals(115.0, $priceMap[$item2->id]);

        // Now modify quote 2's price and rename quote 3, then add quote 4 after the approval
        $q2->prices()->where('category_item_id', $item1->id)->update(['price' => 999]);
        $q3->update(['title' => 'عرض 3 المعدل']);

        $this->actingAs($manager)
            ->post(route('categories.quotes.store', $category), [
                'title' => 'عرض 4',
            ])
            ->assertRedirect();

        $q4 = Quote::where('title', 'عرض 4')->firstOrFail();
        $this->assertEquals(5, $q4->sort_order);

        // Verify category page renders columns in chronological order: Q1, Q2, Q3, Approval #1, Q4
        $showResponse = $this->actingAs($manager)->get(route('categories.show', $category));
        $showResponse->assertOk();
        $showResponse->assertSeeInOrder(['عرض 1', 'عرض 2', 'عرض 3 المعدل', 'اعتماد سعر #1', 'عرض 4']);
        $showResponse->assertSee('40.00');
        $showResponse->assertSee('115.00');
        $showResponse->assertDontSee('الإجمالي الكلي لكل عمود');

        // Verify details page still shows frozen snapshot values (40.00 and original title 'عرض 3')
        $detailsResponse = $this->actingAs($manager)->get(route('categories.price-approvals.show', [$category, $approval]));
        $detailsResponse->assertOk();
        $detailsResponse->assertSee('اعتماد سعر #1');
        $detailsResponse->assertSee('155.00');
        $detailsResponse->assertSee('تصدير PDF');
        $detailsResponse->assertDontSee('العروض المرتبطة بهذا الاعتماد');

        // Verify PDF export endpoint generates a downloadable PDF without modifying DB snapshot
        $pdfResponse = $this->actingAs($manager)->post(route('categories.price-approvals.pdf', [$category, $approval]), [
            'prices' => [
                0 => '35.00',
                1 => '115.00',
            ],
        ]);
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertEquals(155.00, (float) $approval->fresh()->total_amount);
        $detailsResponse->assertSee('أحمد المشتريات');
        $detailsResponse->assertSee('عرض 3');
        $detailsResponse->assertSee('40.00');
        $detailsResponse->assertSee('115.00');
        $detailsResponse->assertDontSee('999.00');
    }
}
