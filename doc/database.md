# بنية قاعدة البيانات (MySQL)

يعتمد النظام على قاعدة بيانات **MySQL** (`test1`) ويتكون من الجداول التالية:

## 1. جدول المستخدمين (`users`)
يحتوي على بيانات الحسابات الأساسية، بالإضافة إلى العمود:
- `has_all_categories` (`boolean`, افتراضي `false`): يحدد ما إذا كان المستخدم يملك صلاحية الوصول الشاملة لكل التصنيفات وفق دوره الوظيفي، أم أن صلاحياته مخصصة لتصنيفات محددة في جدول `category_user`.

## 2. جداول الصلاحيات والأدوار (`spatie/laravel-permission`)
- `roles`: الأدوار الوظيفية (مثل `super-admin`، `procurement-manager`، `quote-editor`، `viewer`).
- `permissions`: الصلاحيات العامة في النظام.
- `model_has_roles` / `model_has_permissions` / `role_has_permissions`: جداول الربط الخاصة بمكتبة Spatie.

## 3. جدول التصنيفات (`categories`)
- `id`: المعرف الأساسي.
- `name`: اسم التصنيف (مثال: سباكة، كهرباء).
- `slug`: معرف نصي فريد.
- `description`: وصف مختصر للتصنيف (اختياري).
- `color`: اسم سمة اللون المتدرج (`indigo`, `emerald`, `violet`, `amber`, `sky`, `rose`).
- `created_by`: مرجع للمستخدم المنشئ (`users.id`).

## 4. جدول صلاحيات المستخدمين على التصنيفات (`category_user`)
يربط المستخدم بالتصنيفات المسموح له بها مع صلاحيات دقيقة لكل تصنيف:
- `category_id` -> `categories.id`
- `user_id` -> `users.id`
- `can_view` (`boolean`): صلاحية عرض التصنيف وجدول المقارنة.
- `can_manage_items` (`boolean`): صلاحية إضافة وتعديل وحذف البنود داخل هذا التصنيف.
- `can_create_quotes` (`boolean`): صلاحية إنشاء عروض الأسعار وتعديل أسعارها ومرفقاتها داخل هذا التصنيف.
- `can_approve_quotes` (`boolean`): صلاحية اعتماد عروض الأسعار وإقفالها داخل هذا التصنيف.
- قيد فريد على (`category_id`, `user_id`).

## 5. جدول بنود التصنيف (`category_items`)
- `id`: المعرف الأساسي.
- `category_id` -> `categories.id` (حذف متتالي عند حذف التصنيف).
- `name`: اسم البند.
- `unit`: وحدة القياس (اختيارية مثل: متر، حبة).
- `sort_order`: ترتيب العرض التسلسلي.
- `created_by` -> `users.id`.

## 6. جدول عروض الأسعار (`quotes`)
- `id`: المعرف الأساسي.
- `category_id` -> `categories.id`.
- `title`: اسم عرض السعر (مثال: `عرض 1 - مؤسسة النهرين`).
- `notes`: ملاحظات العرض.
- `status`: حالة العرض (`draft` مسودة، `approved` معتمد).
- `approved_at` (`date`, nullable): تاريخ الاعتماد المسجل من قِبل المستخدم.
- `approval_notes`: ملاحظات الاعتماد.
- `approved_by` -> `users.id`: المستخدم الذي اعتمد العرض.
- `created_by` -> `users.id`: المستخدم الذي أنشأ العرض.

## 7. جدول مرفقات عروض الأسعار (`quote_attachments`)
- `id`: المعرف الأساسي.
- `quote_id` -> `quotes.id`.
- `original_name`: اسم الملف الأصلي.
- `file_path`: مسار الملف المخزن.
- `mime_type`: نوع الملف.
- `file_size`: حجم الملف بالبايت.

## 8. جدول أسعار البنود في العروض (`quote_item_prices`)
- `id`: المعرف الأساسي.
- `quote_id` -> `quotes.id`.
- `category_item_id` -> `category_items.id`.
- `price` (`decimal(14, 2)`, nullable): سعر البند ضمن هذا العرض.
- `notes`: ملاحظة على سعر البند (اختياري).
- `updated_by` -> `users.id`: آخر مستخدم قام بتحديث السعر.
- قيد فريد على (`quote_id`, `category_item_id`).

---

## العلاقات المختصرة

```text
User ──< Category (created_by)
User >──< Category (عبر category_user للصلاحيات المخصصة)
Category ──< CategoryItem ──< QuoteItemPrice
Category ──< Quote ──< QuoteAttachment
Quote ──< QuoteItemPrice
```
