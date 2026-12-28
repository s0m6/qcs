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

    public function test_pdf_can_show_or_hide_tied_lowest_quotes(): void
    {
        $data = [
            'category' => new Category(['name' => 'Materials']),
            'approval' => new PriceApproval(['title' => 'Approval']),
            'generatedAt' => '2026-12-28',
            'isModified' => false,
            'rows' => [['seq' => 1, 'name' => 'Steel', 'unit' => null, 'price' => 100, 'winning_titles' => ['A Ltd', 'B Ltd']]],
        ];
        $this->view('categories.price-approval-pdf', $data + ['showWinner' => false])
            ->assertDontSee('صاحب أقل سعر')->assertDontSee('A Ltd');
        $this->view('categories.price-approval-pdf', $data + ['showWinner' => true])
            ->assertSeeInOrder(['اسم البند', 'السعر', 'صاحب أقل سعر', 'Steel', '100.00', 'A Ltd، B Ltd']);
    }

    public function test_item_can_move_between_rows_with_gaps_in_the_order(): void
    {
        $admin = User::factory()->create(['has_all_categories' => true]);
        $admin->assignRole('super-admin');
        $category = Category::factory()->create();
        [$a, $b, $c] = CategoryItem::factory()->for($category)->count(3)
            ->sequence(['sort_order' => 1], ['sort_order' => 4], ['sort_order' => 4])->create();
        $url = route('categories.items.update', [$category, $c]);
        $data = ['name' => $c->name, 'unit' => $c->unit];

        $this->actingAs($admin)->putJson($url, ['position' => 1])->assertOk();
        $this->assertSame($data, $c->fresh()->only(['name', 'unit']));
        $this->assertSame([$c->id, $a->id, $b->id], $category->items()->pluck('id')->all());
        $this->putJson($url, $data + ['position' => 3])->assertOk();
        $this->putJson($url, $data + ['position' => 4])->assertInvalid('position');
        $this->assertSame([$a->id, $b->id, $c->id], $category->items()->pluck('id')->all());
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
                'quote_date' => '2026-12-20',
                'notes' => 'ملاحظة العرض الأول',
                'attachments' => [$file],
            ])
            ->assertRedirect();

        $quote = Quote::where('title', 'عرض 1')->firstOrFail();
        $this->assertEquals(QuoteStatus::Open, $quote->status);
        $this->assertEquals('2026-12-20', $quote->quote_date?->toDateString());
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
        $response->assertDontSee('الإجمالي الكلي للبنود المختارة');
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
                'quote_date' => '2026-12-27',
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
        $showResponse->assertSee('تحديد كل البنود');
        $this->assertSame($category->items()->count(), substr_count($showResponse->getContent(), 'class="compare-col compare-item-cb '));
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

    public function test_items_can_be_previewed_and_imported_from_xlsx_and_csv(): void
    {
        $admin = User::factory()->create(['has_all_categories' => true]);
        $admin->assignRole('super-admin');

        $category = Category::factory()->create(['name' => 'مواد بناء', 'created_by' => $admin->id]);

        $sharedStringsXml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="4" uniqueCount="4">'
            .'<si><t>إسمنت مقاوم</t></si>'
            .'<si><t>كيس</t></si>'
            .'<si><t>حديد تسليح 16 ملم</t></si>'
            .'<si><t>طن</t></si>'
            .'</sst>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2" t="s"><v>3</v></c></row>'
            .'<row r="3"><c r="A3" t="s"><v>1</v></c></row>'
            .'<row r="4"><c r="B4" t="s"><v>1</v></c></row>'
            .'<row r="5"><c r="A5" t="inlineStr"><is><t>رمل أبيض</t></is></c></row>'
            .'</sheetData>'
            .'</worksheet>';

        $xlsxBinary = $this->buildZipArchive([
            'xl/sharedStrings.xml' => $sharedStringsXml,
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ]);

        $xlsxFile = UploadedFile::fake()->createWithContent('items.xlsx', $xlsxBinary);

        $previewResponse = $this->actingAs($admin)
            ->postJson(route('categories.items.import-preview', $category), [
                'file' => $xlsxFile,
            ]);

        $previewResponse->assertOk()
            ->assertJson([
                'valid_count' => 4,
                'skipped_count' => 1,
            ]);

        $validItems = $previewResponse->json('valid_items');
        $this->assertEquals('إسمنت مقاوم', $validItems[0]['name']);
        $this->assertEquals('كيس', $validItems[0]['unit']);
        $this->assertEquals('حديد تسليح 16 ملم', $validItems[1]['name']);
        $this->assertEquals('طن', $validItems[1]['unit']);
        $this->assertEquals('رمل أبيض', $validItems[3]['name']);
        $this->assertNull($validItems[3]['unit']);

        $this->actingAs($admin)
            ->post(route('categories.items.import-confirm', $category), [
                'items' => $validItems,
            ])
            ->assertRedirect();

        $this->assertCount(4, $category->fresh()->items);
        $this->assertDatabaseHas('category_items', [
            'category_id' => $category->id,
            'name' => 'إسمنت مقاوم',
            'unit' => 'كيس',
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('category_items', [
            'category_id' => $category->id,
            'name' => 'رمل أبيض',
            'unit' => null,
            'sort_order' => 4,
        ]);

        $viewer = User::factory()->create(['has_all_categories' => true]);
        $viewer->assignRole('viewer');

        $csvFile = UploadedFile::fake()->createWithContent('items.csv', "بند 1,حبة\nبند 2,\n");
        $this->actingAs($viewer)
            ->postJson(route('categories.items.import-preview', $category), ['file' => $csvFile])
            ->assertForbidden();
        $this->actingAs($viewer)
            ->post(route('categories.items.import-confirm', $category), ['items' => [['name' => 'test']]])
            ->assertForbidden();
    }

    /**
     * Build a minimal PKZIP archive in memory for testing .xlsx parsing without ext-zip.
     *
     * @param  array<string, string>  $files
     */
    private function buildZipArchive(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $compressed = gzdeflate($content);
            $crc = crc32($content);
            $uncompSize = strlen($content);
            $compSize = strlen($compressed);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                8,
                0,
                0,
                $crc,
                $compSize,
                $uncompSize,
                $nameLen,
                0
            );

            $localData .= $localHeader.$name.$compressed;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                8,
                0,
                0,
                $crc,
                $compSize,
                $uncompSize,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            );

            $centralDir .= $centralHeader.$name;
            $offset += strlen($localHeader) + $nameLen + $compSize;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            count($files),
            count($files),
            strlen($centralDir),
            $offset,
            0
        );

        return $localData.$centralDir.$eocd;
    }

    public function test_price_approval_supports_manual_price_override_with_modified_flag(): void
    {
        $manager = User::factory()->create(['has_all_categories' => true]);
        $manager->assignRole('procurement-manager');

        $category = Category::factory()->create(['name' => 'تشطيبات', 'created_by' => $manager->id]);
        $item1 = CategoryItem::factory()->create(['category_id' => $category->id, 'name' => 'دهان بلاستيك']);
        $item2 = CategoryItem::factory()->create(['category_id' => $category->id, 'name' => 'معجون حوائط']);

        $q1 = Quote::factory()->create(['category_id' => $category->id, 'title' => 'عرض أ', 'quote_date' => '2026-12-25']);
        $q2 = Quote::factory()->create(['category_id' => $category->id, 'title' => 'عرض ب', 'quote_date' => '2026-12-26']);

        $q1->prices()->create(['category_item_id' => $item1->id, 'price' => 100]);
        $q1->prices()->create(['category_item_id' => $item2->id, 'price' => 50]);

        $q2->prices()->create(['category_item_id' => $item1->id, 'price' => 120]);
        $q2->prices()->create(['category_item_id' => $item2->id, 'price' => 45]);

        // Approve with manual override on item1 (85 instead of system min 100)
        $this->actingAs($manager)
            ->post(route('categories.price-approvals.store', $category), [
                'item_ids' => [$item1->id, $item2->id],
                'quote_ids' => [$q1->id, $q2->id],
                'title' => 'اعتماد معدل #1',
                'prices' => [
                    $item1->id => '85.00',
                    $item2->id => '45.00',
                ],
            ])
            ->assertRedirect(route('categories.show', $category));

        $approval = PriceApproval::where('category_id', $category->id)->firstOrFail();
        $this->assertTrue($approval->is_modified);
        $this->assertEquals(130.00, (float) $approval->total_amount);

        $priceMap = $approval->itemPriceMap();
        $this->assertEquals(85.0, $priceMap[$item1->id]);
        $this->assertEquals(45.0, $priceMap[$item2->id]);

        $showResponse = $this->actingAs($manager)->get(route('categories.show', $category));
        $showResponse->assertOk();
        $showResponse->assertSee('معدل يدوياً');
        $showResponse->assertSee('2026-12-25');
        $showResponse->assertSee('85.00');

        $detailsResponse = $this->actingAs($manager)->get(route('categories.price-approvals.show', [$category, $approval]));
        $detailsResponse->assertOk();
        $detailsResponse->assertSee('تم تعديل بعض الأسعار يدوياً وقت الاعتماد');
        $detailsResponse->assertSee('أقل سعر بالنظام:');
        $detailsResponse->assertSee('100.00');
    }
}
