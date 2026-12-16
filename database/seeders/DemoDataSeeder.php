<?php

namespace Database\Seeders;

use App\Enums\QuoteStatus;
use App\Models\Category;
use App\Models\CategoryItem;
use App\Models\Quote;
use App\Models\QuoteItemPrice;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'مدير النظام',
                'password' => Hash::make('password'),
                'has_all_categories' => true,
            ]
        );
        $admin->syncRoles(['super-admin']);

        $approver = User::firstOrCreate(
            ['email' => 'approver@example.com'],
            [
                'name' => 'أحمد المشتريات',
                'password' => Hash::make('password'),
                'has_all_categories' => true,
            ]
        );
        $approver->syncRoles(['procurement-manager']);

        $plumbingEditor = User::firstOrCreate(
            ['email' => 'plumbing@example.com'],
            [
                'name' => 'خالد - مسؤول السباكة',
                'password' => Hash::make('password'),
                'has_all_categories' => false,
            ]
        );
        $plumbingEditor->syncRoles(['quote-editor']);

        if (Category::count() > 0) {
            return;
        }

        $plumbing = Category::create([
            'name' => 'سباكة',
            'slug' => 'plumbing',
            'description' => 'مقارنة عروض أسعار مواد وأعمال السباكة والتأسيس',
            'color' => 'gold',
            'created_by' => $admin->id,
        ]);

        $plumbing->users()->syncWithoutDetaching([
            $plumbingEditor->id => [
                'can_view' => true,
                'can_manage_items' => true,
                'can_create_quotes' => true,
                'can_lock_quotes' => false,
                'can_approve_prices' => false,
            ],
        ]);

        $plumbingItems = collect([
            ['name' => 'ماسورة PVC ضغط عالي 4 بوصة', 'unit' => 'متر'],
            ['name' => 'محبس دفن إيطالي نحاس', 'unit' => 'حبة'],
            ['name' => 'خلاط مغسلة كروم أصلي', 'unit' => 'حبة'],
            ['name' => 'خزان مياه بولي إيثيلين 2000 لتر', 'unit' => 'حبة'],
            ['name' => 'سخان مياه مركزي 80 لتر', 'unit' => 'حبة'],
        ])->map(function (array $item, int $index) use ($plumbing, $admin): CategoryItem {
            return CategoryItem::create([
                'category_id' => $plumbing->id,
                'name' => $item['name'],
                'unit' => $item['unit'],
                'sort_order' => $index + 1,
                'created_by' => $admin->id,
            ]);
        });

        $quote1 = Quote::create([
            'category_id' => $plumbing->id,
            'title' => 'عرض 1 - مؤسسة النهرين',
            'notes' => 'يشمل التوصيل للموقع وضمان سنتين على المحابس',
            'sort_order' => 1,
            'status' => QuoteStatus::Locked,
            'locked_at' => now()->subDays(2)->toDateString(),
            'lock_notes' => 'تم إقفال الأسعار للمرحلة الأولى',
            'locked_by' => $approver->id,
            'created_by' => $plumbingEditor->id,
        ]);

        $quote2 = Quote::create([
            'category_id' => $plumbing->id,
            'title' => 'عرض 2 - شركة الإتقان',
            'notes' => 'الأسعار سارية لمدة 15 يوماً',
            'sort_order' => 2,
            'status' => QuoteStatus::Open,
            'created_by' => $plumbingEditor->id,
        ]);

        $quote3 = Quote::create([
            'category_id' => $plumbing->id,
            'title' => 'عرض 3 - متجر الرواد',
            'notes' => 'توريد فوري من المستودع',
            'sort_order' => 3,
            'status' => QuoteStatus::Open,
            'created_by' => $admin->id,
        ]);

        $plumbingPrices = [
            [45.00, 120.00, 280.00, 1350.00, 690.00],
            [42.00, 135.00, 260.00, 1280.00, 720.00],
            [48.50, 115.00, 295.00, 1400.00, 650.00],
        ];

        foreach ([$quote1, $quote2, $quote3] as $qIndex => $quote) {
            foreach ($plumbingItems as $iIndex => $item) {
                QuoteItemPrice::create([
                    'quote_id' => $quote->id,
                    'category_item_id' => $item->id,
                    'price' => $plumbingPrices[$qIndex][$iIndex],
                    'updated_by' => $admin->id,
                ]);
            }
        }

        $electrical = Category::create([
            'name' => 'كهرباء',
            'slug' => 'electrical',
            'description' => 'مقارنة عروض أسعار الكيابل والقواطع والإنارة',
            'color' => 'obsidian',
            'created_by' => $admin->id,
        ]);

        $electricalItems = collect([
            ['name' => 'كيبل نحاس معزول 16 ملم', 'unit' => 'متر'],
            ['name' => 'قاطع كهربائي رئيسي 100 أمبير', 'unit' => 'حبة'],
            ['name' => 'لوحة توزيع 12 خط مع القواطع', 'unit' => 'حبة'],
            ['name' => 'كشاف LED سقف 18 واط', 'unit' => 'حبة'],
        ])->map(function (array $item, int $index) use ($electrical, $admin): CategoryItem {
            return CategoryItem::create([
                'category_id' => $electrical->id,
                'name' => $item['name'],
                'unit' => $item['unit'],
                'sort_order' => $index + 1,
                'created_by' => $admin->id,
            ]);
        });

        $eQuote1 = Quote::create([
            'category_id' => $electrical->id,
            'title' => 'عرض 1 - أنوار الخليج',
            'notes' => 'كيابل سعودية مطابقة للمواصفات',
            'sort_order' => 1,
            'status' => QuoteStatus::Open,
            'created_by' => $admin->id,
        ]);

        $eQuote2 = Quote::create([
            'category_id' => $electrical->id,
            'title' => 'عرض 2 - الطاقة الحديثة',
            'notes' => 'خصم خاص للكميات',
            'sort_order' => 2,
            'status' => QuoteStatus::Open,
            'created_by' => $admin->id,
        ]);

        $ePrices = [
            [32.00, 240.00, 580.00, 28.00],
            [29.50, 265.00, 540.00, 31.00],
        ];

        foreach ([$eQuote1, $eQuote2] as $qIndex => $quote) {
            foreach ($electricalItems as $iIndex => $item) {
                QuoteItemPrice::create([
                    'quote_id' => $quote->id,
                    'category_item_id' => $item->id,
                    'price' => $ePrices[$qIndex][$iIndex],
                    'updated_by' => $admin->id,
                ]);
            }
        }
    }
}
