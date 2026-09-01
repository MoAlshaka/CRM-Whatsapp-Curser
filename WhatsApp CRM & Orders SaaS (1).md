# WhatsApp CRM & Orders SaaS
## وثيقة المتطلبات التنفيذية والتقنية الموجهة إلى AI Agent

**الإصدار:** 1.0
**نوع المنتج:** B2B Multi-Tenant SaaS
**السوق المستهدف:** مصر أولًا، ثم الدول العربية
**المؤلف:** Manus AI
**حالة الوثيقة:** جاهزة للتنفيذ مع تسجيل القرارات المفتوحة

---

## 1. تعليمات مباشرة إلى AI Agent

أنت مسؤول عن تصميم وتنفيذ منصة SaaS متعددة المستأجرين تساعد الشركات على إدارة دورة البيع كاملة حول WhatsApp، بدايةً من استقبال الرسالة، مرورًا بإدارة العميل المحتمل والمتابعة، وانتهاءً بإنشاء الطلب والدفع والتوصيل والتقارير.

نفّذ المشروع باعتباره **Modular Monolith** وليس Microservices في النسخة الأولى. يجب أن تكون كل المكونات قابلة للاختبار، وأن يكون عزل بيانات المستأجرين وصلاحيات المستخدمين مطبقًا في الـ Backend وليس في الواجهة فقط.

لا تبدأ ببناء كل الخصائص دفعة واحدة. الأولوية هي إنجاز Workflow موثوق وقابل للبيع:

> WhatsApp Message → Contact → Lead → Assignment → Follow-up → Order → Delivery → Dashboard

عند وجود قرار غير محدد في هذه الوثيقة، اختر الحل الأبسط والأكثر أمانًا والقابل للتوسعة، ثم سجّل القرار في `DECISIONS.md` بدل إيقاف التنفيذ. لا تضف خصائص خارج نطاق الـ MVP إلا بعد عزلها خلف Feature Flag أو وضعها في Backlog.

كل Feature تعتبر مكتملة فقط عندما تتضمن: Migration، Model، Relations، Validation، Authorization، Business Logic، API، UI، Error Handling، Logging، Tests، Documentation، واختبار Tenant Isolation.

---

## 2. الرؤية والقيمة الأساسية

المنتج ليس مجرد WhatsApp Inbox، بل نظام إدارة مبيعات مبني حول WhatsApp، يجمع المحادثات والعملاء المحتملين والمبيعات والطلبات في مساحة تشغيل واحدة.

### القيمة المقترحة

> من أول رسالة WhatsApp حتى إتمام الطلب، كل شيء داخل نظام واحد.

### المشكلة التي يحلها المنتج

تعتمد الشركات الصغيرة والمتوسطة على WhatsApp وExcel وGoogle Sheets ودفاتر ورقية وأنظمة منفصلة، مما يؤدي إلى ضياع العملاء المحتملين، نسيان المتابعات، عدم وضوح مسؤولية كل موظف، تكرار بيانات العملاء، وصعوبة معرفة أداء فريق المبيعات وعدد الطلبات والإيرادات.

### المستخدمون المستهدفون

يبدأ المنتج في مصر، مع قابلية التوسع للدول العربية. القطاعات الأولى المقترحة هي العقارات، متاجر الملابس والموبايلات، الأثاث والتشطيبات، المطاعم والمطابخ السحابية، السيارات، التدريب والكورسات، الخدمات والصيانة، والتجارة الإلكترونية.

---

## 3. نطاق الإصدار الأول MVP

| المجال | داخل MVP | مؤجل بعد MVP |
|---|---|---|
| الهوية | التسجيل، الدخول، استعادة كلمة المرور، التحقق من البريد | SSO و2FA المتقدم |
| المستأجرون | شركة/حساب مستقل مع عزل كامل للبيانات | Dedicated Database وWhite Label |
| الفريق | المستخدمون والأدوار والصلاحيات | هيكل فرق متقدم |
| CRM | Contacts، Leads، Pipeline، Stages، Assignment، Tags، Notes، Tasks | Lead Scoring وAI Classification |
| WhatsApp | Channel، Webhook، استقبال وإرسال الرسائل، Inbox | Instagram، Facebook Messenger، Email، Web Chat |
| المبيعات | Products، Categories، Orders، Order Items، حالات الطلب | محاسبة كاملة وERP |
| المخزون | كمية المخزون والحجز والتحرير عند التأكيد/الإلغاء | مستودعات متعددة |
| التقارير | Platform Admin Dashboard + Tenant Dashboard وتقارير أساسية | تقارير BI متقدمة |
| التشغيل | Notifications، Activity Logs، Queue، Retry، Monitoring hooks | Workflow Builder متقدم |
| الفوترة | Plans، Subscription States، Limits، Billing أساسيات | Usage Billing المعقد |
| التطبيقات | Web Application Responsive — `/platform/*` + `/app/*` | تطبيقات iOS وAndroid |
| الإدارة | Platform Admin Panel + Tenant Workspace (Dashboards منفصلة) | Support Impersonation |

---

## 4. الأدوار والصلاحيات

يجب تنفيذ RBAC باستخدام `spatie/laravel-permission`، مع التحقق من كل Permission في الـ Backend عبر Policies أو Authorization Middleware. يجب أن تكون الأدوار والصلاحيات Tenant-aware، وألا يؤدي تغيير Role داخل Tenant إلى التأثير على مستخدم في Tenant آخر.

| الدور | المسؤوليات الافتراضية |
|---|---|
| Owner | صلاحيات كاملة داخل الشركة، بما فيها الفوترة وإدارة الفريق |
| Admin | إدارة النظام والفريق والإعدادات، وفق الصلاحيات الممنوحة |
| Sales Manager | إدارة Leads وAgents وPipeline وتقارير المبيعات |
| Sales Agent | المحادثات والعملاء المحتملون والعملاء والمتابعات والطلبات المسموح بها |
| Order Agent | إدارة الطلبات وحالاتها والدفع والتوصيل |
| Viewer | قراءة فقط دون إنشاء أو تعديل أو حذف |

### مجموعة الصلاحيات الأساسية

```text
contacts.view, contacts.create, contacts.update, contacts.delete
leads.view, leads.create, leads.update, leads.delete, leads.assign
conversations.view, conversations.reply, conversations.assign, conversations.close
orders.view, orders.create, orders.update, orders.cancel
products.view, products.create, products.update, products.delete
reports.view
users.manage
settings.manage
billing.manage
```

ينبغي تطبيق مبدأ أقل صلاحية، ومنع Mass Assignment، وإخفاء الموارد التابعة لمستأجر آخر حتى عند تخمين الـ ID.

---

## 5. المعمارية التقنية

### القرار الأساسي

استخدم **Laravel Modular Monolith** مع فصل واضح للمجالات داخليًا. لا تستخدم Microservices في MVP؛ يمكن فصل WhatsApp أو Notifications أو Reporting أو Billing لاحقًا فقط عند ظهور Bottleneck حقيقي.

### التقنية المقترحة

| الطبقة | الاختيار |
|---|---|
| Backend | PHP + Laravel |
| API | REST API بإصدار `/api/v1` |
| Authentication | Laravel Sanctum |
| Authorization | `spatie/laravel-permission` لإدارة Roles وPermissions |
| Database | MySQL افتراضيًا، مع قابلية PostgreSQL |
| Cache/Queue | Redis + Laravel Queue + Horizon |
| Web server | Nginx + PHP-FPM |
| Frontend | Blade + Tailwind CSS + Livewire + Alpine.js + Toastr |
| Storage | Laravel Filesystem + S3-compatible Object Storage، وPrivate Storage للملفات الحساسة |
| Scheduling | Laravel Scheduler كل دقيقة |
| Localization | `mcamara/laravel-localization` لدعم العربية والإنجليزية والـ locale prefix والـ localized routes |
| Deployment | CI/CD مع اختبارات وHealth Check وRollback Plan |

### معايير OOP وClean Code الإلزامية

يجب تنفيذ المشروع بالكامل باستخدام Object-Oriented Programming وClean Code. هذه ليست توصيات اختيارية؛ بل شروط قبول أساسية لأي Module أو Feature جديدة. يجب أن تكون الكلاسات صغيرة وواضحة، وأن يكون لكل Class مسؤولية واحدة مفهومة، وأن تكون أسماء المتغيرات والـ Methods معبرة عن الغرض الحقيقي منها.

#### مبادئ التصميم

| المبدأ | قاعدة التنفيذ |
|---|---|
| Encapsulation | إخفاء تفاصيل التنفيذ الداخلية، وعدم تعديل حالة الكائن مباشرة من خارج حدوده |
| Abstraction | تعريف Interfaces وContracts للمكونات التي قد تتغير، خصوصًا WhatsApp Providers وPayment Providers |
| Inheritance | استخدامه بحذر عند وجود علاقة حقيقية، وتفضيل Composition عندما يكون أكثر وضوحًا |
| Polymorphism | السماح بتبديل Provider أو Strategy دون تعديل الـ Business Logic الأساسي |
| SOLID | تطبيق Single Responsibility وOpen/Closed وLiskov Substitution وInterface Segregation وDependency Inversion |

#### قواعد Clean Code

1. لا تضع Business Logic داخل Controllers أو Blade Views أو Models بشكل متضخم. استخدم Actions وDomain Services وPolicies وValue Objects حسب المسؤولية.
2. يجب أن يكون كل Method قصيرًا وينفذ مهمة واحدة، مع تقليل الـ Nested Conditions والـ Boolean Flags غير الواضحة.
3. استخدم Dependency Injection بدل إنشاء Dependencies داخل الكلاس باستخدام `new` متى كان ذلك يؤثر على الاختبار أو قابلية التبديل.
4. اعتمد أسماء واضحة بصيغة ثابتة؛ مثل `CreateOrderAction` و`ProcessIncomingMessageAction` و`OrderStatusTransitionService`. تجنب أسماء عامة مثل `Helper` و`Manager` و`Utils` دون سبب دقيق.
5. امنع تكرار الكود عبر استخراج Abstractions مناسبة، لكن لا تنشئ Abstraction مبكرة بلا حاجة فعلية.
6. افصل Domain Logic عن Framework Logic قدر الإمكان، واجعل التكاملات الخارجية خلف Interfaces وAdapters.
7. استخدم DTOs أو Form Requests للتحقق من المدخلات، وAPI Resources لتحديد المخرجات، ولا تمرر Request كاملًا إلى Domain Service.
8. لا تستخدم Magic Numbers أو Magic Strings؛ ضع الحالات والأحداث والقيم الثابتة في Enums أو Constants مناسبة.
9. لا تضع Queries ثقيلة أو Side Effects مخفية داخل Accessors أو Observers دون توثيق واختبار.
10. كل تعديل يجب أن يحافظ على Backward Compatibility داخل `/api/v1` أو يرفع إصدار API عند الحاجة.

#### الأنماط المطلوبة عند الحاجة

استخدم Strategy/Adapter لتعدد WhatsApp Providers وPayment Methods، وFactory لإنشاء الرسائل أو الخدمات حسب النوع، وRepository فقط عندما يضيف قيمة حقيقية لعزل مصدر البيانات أو تعقيد الاستعلامات، وService/Action لتنسيق حالات الاستخدام. لا تستخدم Design Pattern لمجرد الاستخدام الشكلي.

#### مراجعة الكود

قبل دمج أي Feature، يجب تشغيل Formatter وStatic Analysis والاختبارات، ومراجعة حجم وتعقيد الكلاسات، والتأكد من عدم وجود Business Logic داخل Controller، وعدم وجود Duplicate Code أو Dead Code أو Debug Statements. أي استثناء من هذه القواعد يجب توثيقه في `DECISIONS.md`.

#### مثال الهيكل الصحيح

```php
final class CreateOrderAction
{
    public function __construct(
        private readonly OrderCalculator $calculator,
        private readonly InventoryService $inventory,
    ) {}

    public function execute(CreateOrderData $data): Order
    {
        // Validate business rules, calculate totals, reserve stock, persist order.
    }
}
```

يجب اختبار الـ Action بشكل مستقل، وحقن Dependencies قابلة للاستبدال، وترك Controller مسؤولًا فقط عن استقبال Request واستدعاء Use Case وإرجاع Resource مناسب.

### الحزم والأدوات الإلزامية

اعتمد الأدوات التالية في التنفيذ، ولا تستبدلها بأدوات أخرى إلا بعد تسجيل السبب في `DECISIONS.md`:

| الأداة/الحزمة | الاستخدام |
|---|---|
| Laravel | إطار الـ Backend والـ API والـ Business Logic |
| Laravel Sanctum | Authentication وإدارة API Tokens/Sessions |
| Tailwind CSS | نظام التصميم والـ Responsive UI |
| Livewire | النماذج والتفاعلات التفاعلية داخل Blade (Forms, Modals, Tables, Filters) |
| Alpine.js | التفاعلات الخفيفة المحلية (Toggle, Tabs, Dropdown) — يأتي مع Livewire |
| Toastr | الإشعارات العامة: نجاح، خطأ، تحذير، ومعلومات |
| `mcamara/laravel-localization` | الترجمة الإلزامية، locale prefix، localized routes، وتبديل اللغة |
| `spatie/laravel-permission` | Roles وPermissions وعمليات Authorization المساعدة |
| Redis | Cache وQueues وLocks |
| Laravel Horizon | مراقبة وإدارة Queue Workers |
| Laravel Scheduler | المهام الدورية والتذكيرات والفوترة |
| Laravel Filesystem | إدارة الملفات والرفع والتخزين الخاص |
| PHPUnit/Pest | Unit وFeature وSecurity Tests |

### سياسة الترجمة Localization

يجب أن يدعم النظام العربية والإنجليزية من البداية، مع جعل العربية هي اللغة الافتراضية للسوق المصري. **الاعتماد الإلزامي على `mcamara/laravel-localization`** لإدارة:

- الـ locale الافتراضي والـ fallback locale
- الـ locale prefix في المسارات (مثل `/ar/...` و`/en/...`)
- localized routes وMiddleware الخاصة باللغة
- تبديل اللغة من الواجهة مع الحفاظ على نفس الصفحة

خزّن النصوص القابلة للترجمة في Laravel Language Files (`lang/ar/` و`lang/en/`)، واستخدم `@lang()` أو `__()` في Blade وJavaScript عبر تمرير الترجمات اللازمة. لا تضع نصوصًا ثابتة داخل Controllers أو Blade Components. يجب أن تدعم الواجهة RTL للعربية وLTR للإنجليزية، وأن تكون التواريخ والأرقام والعملات قابلة للتنسيق حسب اللغة.

### سياسة الواجهة Livewire + Toastr

في MVP، **Livewire + Toastr** هما الأساس للواجهة التفاعلية داخل Blade — **بدون SPA منفصل وبدون AJAX يدوي للنماذج** التي يغطيها Livewire.

#### تقسيم المسؤوليات

| الأداة | المسؤولية |
|---|---|
| **Livewire** | النماذج، `wire:model`، `wire:submit`، Validation، Modals، Tables، Filters، Loading State، تحديث أجزاء الصفحة |
| **Toastr** | إشعارات عامة: نجاح العملية، أخطاء Business، تحذيرات، أخطاء غير متوقعة، رسائل بعد Events |
| **Alpine.js** | UI محلي بسيط لا يحتاج Round-trip للسيرفر (فتح/إغلاق، Tabs، Dropdown) |

#### قواعد إلزامية

1. **Livewire** مسؤول عن كل Create/Update/Delete داخل الواجهة — لا تكرر نفس المنطق بـ Controllers + AJAX يدوي.
2. **Business Logic** تبقى في Actions/Services؛ Livewire Component يستدعي Use Case فقط ولا يحتوي Queries معقدة.
3. **Validation** داخل Livewire عبر `$this->validate()` أو Form Request — اعرض أخطاء الحقول **inline** تحت كل Input بـ `@error`.
4. **Toastr** للإشعارات العامة فقط:
   - ✅ نجاح: `toastr.success()` بعد Create/Update/Delete
   - ❌ خطأ: Business Errors، 403، فشل غير متوقع
   - ⚠️ تحذير: حدود الخطة، اشتراك منتهي
   - ℹ️ معلومات: تنبيهات عامة
5. **لا تستخدم Toastr** لعرض أخطاء Validation field-by-field — Livewire + `@error` يكفيان لذلك.
6. استخدم `wire:loading` و`wire:target` لـ Loading/Disabled State على الأزرار.
7. أرسل أحداث Toastr من Livewire عبر **`$this->dispatch('notify', ...)`** أو **`Livewire.on()`** في Layout — لا تكرر منطق Toastr في كل Component.
8. **`/api/v1`** يبقى منفصلًا للـ API الخارجي/Mobile — Livewire لا يستبدله.

#### مثال Livewire + Toastr

```php
// app/Livewire/Contacts/CreateContact.php
final class CreateContact extends Component
{
    public string $name = '';
    public string $phone = '';

    public function save(CreateContactAction $action): void
    {
        $validated = $this->validate([
            'name'  => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string'],
        ]);

        $action->execute(CreateContactData::from($validated));

        $this->dispatch('notify', type: 'success', message: __('contacts.created'));
        $this->reset(['name', 'phone']);
    }

    public function render(): View
    {
        return view('livewire.contacts.create-contact');
    }
}
```

```blade
{{-- resources/views/livewire/contacts/create-contact.blade.php --}}
<form wire:submit="save">
    <input wire:model="name" type="text" />
    @error('name') <span class="text-red-500">{{ $message }}</span> @enderror

    <input wire:model="phone" type="text" />
    @error('phone') <span class="text-red-500">{{ $message }}</span> @enderror

    <button type="submit" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="save">@lang('actions.save')</span>
        <span wire:loading wire:target="save">@lang('actions.saving')</span>
    </button>
</form>
```

```javascript
// resources/js/app.js — Listener مشترك في Layout
document.addEventListener('livewire:init', () => {
  Livewire.on('notify', ({ type, message }) => {
    toastr[type]?.(message) ?? toastr.info(message);
  });
});
```

#### معايير قبول الواجهة

| المعيار | شرط القبول |
|---|---|
| Livewire | كل Create/Update/Delete من الواجهة عبر Livewire Components |
| Validation | أخطاء الحقول inline عبر `@error` — Toastr للإشعارات العامة فقط |
| Toastr | نجاح/خطأ/تحذير يظهر عبر Event مشترك `notify` |
| i18n | رسائل Validation وToastr مترجمة عبر `mcamara/laravel-localization` |
| UX | `wire:loading` على الأزرار أثناء الإرسال |
| Architecture | Livewire رفيع — Business Logic في Actions/Services |

### نظام التصميم Design System

**المرجع البصري:** Dark Mode احترافي بأسلوب WhatsApp CRM — Sidebar يمين، RTL، أخضر WhatsApp كلون أساسي.

#### المبدأ العام

| القاعدة | التفاصيل |
|---|---|
| Theme | **Dark Mode** افتراضي في MVP — Light Mode مؤجل |
| الاتجاه | RTL للعربية، LTR للإنجليزية |
| Layout | Sidebar يمين + Top Bar + Content Area |
| الزوايا | `rounded-lg` (8px) للـ Cards، `rounded-xl` (12px) للـ Buttons الكبيرة |
| الظل | Glow خفيف أخضر على الأزرار Primary (`shadow-emerald-500/25`) |
| الخط | Arabic: **Cairo** أو **Tajawal** — English: **Inter** |

**Platform Admin** و **Tenant App** يستخدمان **نفس Design System** — الاختلاف في المحتوى والـ Sidebar فقط.

#### لوحة الألوان — Color Palette

| Token | Hex | Tailwind | الاستخدام |
|---|---|---|---|
| `bg-base` | `#0d121f` | `slate-950` / custom | خلفية الصفحة الرئيسية |
| `bg-sidebar` | `#111827` | `gray-900` | Sidebar |
| `bg-card` | `#1e293b` | `slate-800` | Cards، Login Box، Panels |
| `bg-input` | `#0f172a` | `slate-900` | حقول الإدخال |
| `bg-hover` | `#1e293b80` | `slate-800/50` | Hover على Menu Items |
| `primary` | `#10b981` | `emerald-500` | Logo، Active Menu، Links، Icons |
| `primary-hover` | `#059669` | `emerald-600` | Hover على الأزرار |
| `primary-glow` | `#22c55e` | `green-500` | CTA Buttons (Login) + Glow |
| `whatsapp` | `#25D366` | custom | أيقونة WhatsApp الرسمية |
| `secondary` | `#7c3aed` | `violet-600` | Avatar، Badges ثانوية |
| `text-primary` | `#f8fafc` | `slate-50` | العناوين والنصوص الرئيسية |
| `text-secondary` | `#94a3b8` | `slate-400` | Labels، Placeholders، Menu غير نشط |
| `text-muted` | `#64748b` | `slate-500` | Subtitles، Hints |
| `border` | `#334155` | `slate-700` | حدود Inputs وCards |
| `border-focus` | `#10b981` | `emerald-500` | Focus Ring على Inputs |
| `success` | `#22c55e` | `green-500` | Toastr Success |
| `error` | `#ef4444` | `red-500` | Toastr Error، Validation |
| `warning` | `#f59e0b` | `amber-500` | Toastr Warning |

#### Tailwind Config

```javascript
// tailwind.config.js
export default {
  theme: {
    extend: {
      colors: {
        base:    '#0d121f',
        sidebar: '#111827',
        card:    '#1e293b',
        whatsapp:'#25D366',
        primary: {
          DEFAULT: '#10b981',
          hover:   '#059669',
          glow:    '#22c55e',
        },
      },
      fontFamily: {
        sans: ['Cairo', 'Inter', 'sans-serif'],
      },
      boxShadow: {
        'primary-glow': '0 4px 14px 0 rgba(16, 185, 129, 0.25)',
      },
    },
  },
};
```

#### CSS Variables (اختياري — للتوسع لاحقًا)

```css
/* resources/css/theme.css */
:root {
  --color-bg-base:     #0d121f;
  --color-bg-sidebar:  #111827;
  --color-bg-card:     #1e293b;
  --color-bg-input:    #0f172a;
  --color-primary:     #10b981;
  --color-primary-glow:#22c55e;
  --color-secondary:   #7c3aed;
  --color-text:        #f8fafc;
  --color-text-muted:  #94a3b8;
  --color-border:      #334155;
}
```

#### مكونات UI — Component Classes

**Sidebar (Tenant + Platform)**

```html
<aside class="fixed inset-y-0 right-0 w-64 bg-sidebar border-l border-slate-700/50">
  <!-- Logo -->
  <div class="flex items-center gap-3 px-6 py-5">
    <div class="w-10 h-10 rounded-lg bg-primary/20 flex items-center justify-center">
      <!-- WhatsApp Icon — text-primary -->
    </div>
    <div>
      <h1 class="text-text-primary font-bold">WhatsApp CRM</h1>
      <p class="text-text-secondary text-xs">نظام إدارة المبيعات</p>
    </div>
  </div>

  <!-- Active Menu Item -->
  <a class="flex items-center gap-3 px-4 py-3 mx-3 rounded-lg
            bg-primary/10 text-primary border-r-2 border-primary">
    <!-- icon + label -->
  </a>

  <!-- Inactive Menu Item -->
  <a class="flex items-center gap-3 px-4 py-3 mx-3 rounded-lg
            text-text-secondary hover:bg-slate-800/50 hover:text-text-primary">
  </a>

  <!-- Profile (bottom) -->
  <div class="absolute bottom-0 w-full p-4 border-t border-slate-700/50">
    <div class="w-10 h-10 rounded-full bg-secondary flex items-center justify-center">
      <!-- Avatar initials -->
    </div>
  </div>
</aside>
```

**Top Bar**

```html
<header class="h-16 bg-base/80 backdrop-blur border-b border-slate-700/50 px-6
               flex items-center justify-between">
  <div>
    <h2 class="text-text-primary font-semibold">لوحة التحكم</h2>
    <p class="text-text-secondary text-sm">مرحباً، هذا ملخص نشاطك اليوم</p>
  </div>
</header>
```

**Login Card**

```html
<div class="min-h-screen bg-base flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-card rounded-xl p-8 border border-slate-700/50">
    <!-- Logo centered -->
    <div class="w-14 h-14 mx-auto rounded-xl bg-primary/20 flex items-center justify-center mb-4">
    </div>
    <h1 class="text-center text-text-primary text-2xl font-bold">WhatsApp CRM</h1>
    <p class="text-center text-text-secondary text-sm mb-8">نظام إدارة المبيعات المتكامل</p>

    <h2 class="text-text-primary font-semibold mb-6">أهلاً بعودتك 👋</h2>

    <!-- Input -->
    <input class="w-full bg-input border border-slate-700 rounded-lg px-4 py-3
                  text-text-primary placeholder:text-text-secondary
                  focus:border-primary focus:ring-1 focus:ring-primary outline-none" />

    <!-- Primary Button -->
    <button class="w-full bg-primary-glow hover:bg-primary text-white font-semibold
                   py-3 rounded-xl shadow-primary-glow transition-all">
      تسجيل الدخول
    </button>

    <!-- Link -->
    <a class="text-primary text-sm hover:text-primary-hover">سجل مجاناً</a>
  </div>
</div>
```

**Buttons**

| النوع | Classes |
|---|---|
| Primary | `bg-primary-glow hover:bg-primary text-white rounded-xl shadow-primary-glow` |
| Secondary | `bg-slate-700 hover:bg-slate-600 text-text-primary rounded-lg` |
| Ghost | `text-primary hover:bg-primary/10 rounded-lg` |
| Danger | `bg-red-500/10 text-red-400 hover:bg-red-500/20 rounded-lg` |

**Cards (Dashboard KPIs)**

```html
<div class="bg-card rounded-lg p-5 border border-slate-700/50">
  <p class="text-text-secondary text-sm">إجمالي Leads</p>
  <p class="text-text-primary text-2xl font-bold mt-1">1,234</p>
  <span class="text-primary text-xs">+12% هذا الأسبوع</span>
</div>
```

#### Toastr Theme

```javascript
// resources/js/app.js
toastr.options = {
  closeButton: true,
  progressBar: true,
  positionClass: 'toast-top-left', // RTL — أعلى يسار
  timeOut: 4000,
  toastClass: 'bg-card text-text-primary border border-slate-700 rounded-lg shadow-lg',
};
```

| النوع | اللون |
|---|---|
| Success | `bg-green-500/10 border-green-500/30 text-green-400` |
| Error | `bg-red-500/10 border-red-500/30 text-red-400` |
| Warning | `bg-amber-500/10 border-amber-500/30 text-amber-400` |
| Info | `bg-primary/10 border-primary/30 text-primary` |

#### Layouts Structure

```text
resources/views/
├── layouts/
│   ├── guest.blade.php       ← Login/Register (Dark + Centered Card)
│   ├── platform.blade.php    ← Platform Admin (Sidebar + Topbar)
│   └── app.blade.php         ← Tenant App (Sidebar + Topbar)
├── components/
│   ├── ui/
│   │   ├── button.blade.php
│   │   ├── input.blade.php
│   │   ├── card.blade.php
│   │   ├── sidebar-link.blade.php
│   │   └── kpi-card.blade.php
│   └── layout/
│       ├── sidebar.blade.php
│       └── topbar.blade.php
```

#### معايير قبول Design

| المعيار | شرط القبول |
|---|---|
| Theme | Dark Mode على كل الصفحات |
| Colors | استخدام Tokens المحددة — لا ألوان عشوائية |
| RTL | Sidebar يمين + Toastr top-left للعربية |
| Consistency | Platform و Tenant نفس الأسلوب البصري |
| Login | مطابق للمرجع — Card مركزية + زر أخضر Glow |
| Dashboard | KPI Cards + Sidebar + Topbar |
| Accessibility | Contrast ratio ≥ 4.5:1 للنصوص الأساسية |

### سياسة الصلاحيات Authorization

استخدم `spatie/laravel-permission` لإدارة Roles وPermissions، مع ربط الصلاحيات بالمستخدمين داخل Tenant Context. لا تعتمد على إخفاء عناصر الواجهة فقط؛ يجب تنفيذ التحقق في Policies وMiddleware وActions على الـ Backend. سمِّ الصلاحيات بصيغة ثابتة مثل `contacts.view` و`orders.create`، وأضف اختبارات لكل Role رئيسي واختبارات تمنع الوصول عبر Tenant آخر.

### هيكل المجالات

```text
app/
├── Domain/
│   ├── Tenancy/
│   ├── Authentication/
│   ├── Users/
│   ├── CRM/
│   ├── WhatsApp/
│   ├── Orders/
│   ├── Products/
│   ├── Billing/
│   ├── Reports/
│   └── Notifications/
├── Actions/
├── Services/
├── Livewire/
│   ├── Platform/          ← Platform Admin Dashboard
│   └── App/               ← Tenant Workspace
├── Jobs/
├── Events/
├── Listeners/
├── Policies/
├── Http/Requests/
└── Http/Resources/
```

### قاعدة Controller وService الإلزامية

يجب أن تكون Controllers رفيعة جدًا، ومسؤوليتها محصورة في استقبال الـ Request، استدعاء Service أو Use Case مناسب، وإرجاع API Resource أو Redirect/Response مناسب. لا يجوز وضع Business Logic أو Database Queries المعقدة أو قواعد الصلاحيات أو التكامل مع WhatsApp داخل Controller.

القاعدة التنفيذية هي:

```text
Controller
  → Form Request / DTO
  → Service أو Action
  → Domain Rules / Repository / External Adapter
  → Resource / Response
```

استخدم Services لحالات الاستخدام التي تنسق أكثر من عملية أو تحتوي Business Workflow، مثل `OrderService` و`LeadService` و`ContactService` و`WhatsAppService` و`BillingService`. استخدم Actions للعمليات المحددة ذات الغرض الواحد، مثل `CreateOrderAction` و`AssignLeadAction` و`SendWhatsAppMessageAction` و`ProcessIncomingMessageAction`. لا تضع كل وظائف النظام في Service واحد عام أو `God Class`.

مثال Controller صحيح:

```php
final class OrderController
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function store(CreateOrderRequest $request): OrderResource
    {
        $order = $this->orderService->create(
            CreateOrderData::fromRequest($request)
        );

        return new OrderResource($order);
    }
}
```

ومثال غير مسموح به:

```php
public function store(Request $request)
{
    // حساب الأسعار والضرائب، حجز المخزون، إنشاء البنود،
    // إرسال الإشعارات، واستدعاء WhatsApp داخل Controller.
}
```

يجب أن تعتمد Services على Interfaces عند التعامل مع Providers خارجية، وأن تُحقن عبر Constructor Dependency Injection. يجب اختبار Services وActions بشكل مستقل، مع اختبار Controller للتأكد من صحة الـ Request واستدعاء الخدمة والاستجابة فقط.



---

## 6. Multi-Tenancy وعزل البيانات

كل شركة هي Tenant مستقل. في MVP استخدم Shared Database مع `tenant_id` في كل جدول يحتوي بيانات خاصة بالشركة.

### قواعد إلزامية

1. يجب Resolve الـ Tenant من سياق المستخدم الموثّق أو من Channel في Webhook.
2. لا تعتمد على Frontend لحماية Tenant Isolation.
3. كل Query لمورد tenant-owned يجب أن تكون Tenant-aware، أو تستخدم Global Scope موثوقًا مع إمكانية تعطيله فقط في سياقات إدارية واضحة.
4. يجب إضافة اختبارات تمنع IDOR وتسريب البيانات عبر القوائم، التفاصيل، البحث، التصدير، والـ APIs.
5. استخدم `404` أو `403` بشكل متسق دون كشف ما إذا كان المورد موجودًا في Tenant آخر.
6. لا تضع بيانات سرية أو Access Tokens في Logs أو Activity Logs.

مثال آمن:

```php
Order::where('tenant_id', tenantId())->findOrFail($id);
```

---

## 7. رحلة التسجيل وتهيئة الشركة

عند التسجيل، ينشئ النظام User وTenant وOwner Role واشتراكًا أوليًا أو Trial وفق إعدادات المنصة.

```text
Register User
  → Create Tenant
  → Assign Owner Role
  → Create Subscription/Trial
  → Onboarding Wizard
  → Connect WhatsApp
  → Invite Employees
  → Create Pipeline
  → Add Products
  → Start Receiving Messages
```

تشمل Authentication: Register، Login، Logout، Forgot Password، Reset Password، Email Verification، Change Password، Profile، وإدارة الجلسات. يجب إضافة Rate Limiting لمحاولات الدخول واستعادة كلمة المرور.

---

## 8. WhatsApp Integration

استخدم WhatsApp Business Platform / Cloud API أو Provider رسمي فقط. لا تعتمد على WhatsApp Web automation في المنتج التجاري.

### Channel

كل Tenant يستطيع امتلاك Channel واحد أو أكثر بحسب الخطة. يجب حفظ بيانات الاتصال الحساسة مشفرة.

```text
channels
- id
- tenant_id
- provider
- phone_number_id
- business_account_id
- status
- connected_at
- created_at
- updated_at

channel_credentials
- id
- channel_id
- encrypted_access_token
- credential_metadata
```

يجب ألا تُعاد credentials في أي API Resource، كما يجب تدويرها وإبطالها عند فصل القناة.

### Webhook

```text
GET  /api/v1/webhooks/whatsapp/{channel}
POST /api/v1/webhooks/whatsapp/{channel}
```

يتحقق GET من webhook verification. أما POST فيجب أن يتحقق من التوقيع عند توفره، ويحدد Channel وTenant، ويمنع الأحداث المكررة، ويحفظ الحدث الخام بشكل آمن، ثم يرسل المعالجة إلى Queue ويعيد استجابة سريعة.

### معالجة الرسالة الواردة

```text
Provider Webhook
  → Validate Signature/Payload
  → Resolve Channel
  → Resolve Tenant
  → Idempotency Check
  → Persist Webhook Event
  → Queue Processing Job
  → Find/Create Contact by normalized phone
  → Find/Create Conversation
  → Create Message
  → Update unread/timestamps
  → Notify Assigned Agent
```

### Idempotency

استخدم `provider_message_id` أو `event_id` مع Unique Constraint مناسب. إعادة إرسال نفس الحدث يجب ألا تنشئ Message أو Conversation مكررة.

### الرسائل

الحقول الأساسية:

```text
id, tenant_id, conversation_id, provider_message_id,
direction, type, body, status,
sent_at, delivered_at, read_at, failed_at,
error_code, created_at, updated_at
```

الأنواع: `text`, `image`, `video`, `audio`, `document`, `location`, `interactive`, `template`.

الحالات: `pending`, `sent`, `delivered`, `read`, `failed`. قبول API للرسالة لا يعني تسليمها؛ يجب تحديث حالات التسليم والقراءة من Provider Webhooks.

### الإرسال والـ Retry

```text
Create Pending Message
  → Validate Permission
  → Dispatch SendWhatsAppMessageJob
  → Provider API
  → Save Provider Message ID
  → Update Sent/Failed
  → Process Delivery/Read Webhook
```

يجب استخدام Backoff وحد أقصى للمحاولات، وعدم تنفيذ Infinite Retry. ميّز بين الأخطاء القابلة لإعادة المحاولة والأخطاء النهائية.

---

## 9. Inbox وConversations

تتكون واجهة Inbox من ثلاثة أجزاء: قائمة المحادثات، المحادثة الحالية، ولوحة CRM الجانبية.

| الجزء | المحتوى |
|---|---|
| Conversation List | الاسم، آخر رسالة، الوقت، unread count، الموظف المسؤول، الحالة |
| Conversation View | الرسائل، إرسال نص/مرفق، حالة الرسالة، البحث داخل المحادثة |
| CRM Sidebar | Contact، Lead، Tags، Notes، Tasks، Orders |

حقول Conversation:

```text
id, tenant_id, channel_id, contact_id, assigned_to,
status, last_message_at, unread_count, created_at, updated_at
```

الحالات في MVP: `open`, `pending`, `closed`. يجب توفير Assign وClose، وتحديث unread count بطريقة متسقة، ومنع ظهور محادثات Tenant آخر.

---

## 10. Contacts وCRM

### Contacts

يمثل Contact الشخص أو الجهة المتواصلة مع الشركة. الحقول:

```text
id, tenant_id, name, phone, normalized_phone, email,
country, company_name, source, owner_id, status,
last_contact_at, created_at, updated_at, deleted_at
```

يجب توحيد الهاتف إلى E.164 قدر الإمكان، مثل تحويل الرقم المصري المحلي إلى صيغة دولية. قبل إنشاء Contact جديد، ابحث باستخدام `tenant_id + normalized_phone`. يجب أن يكون هذا التركيب Unique لكل Tenant.

### Leads

Lead هو فرصة بيع مرتبطة بـ Contact:

```text
id, tenant_id, contact_id, pipeline_id, stage_id,
owner_id, source, value, probability,
expected_close_date, status, lost_reason,
created_at, updated_at
```

مصادر البداية: WhatsApp، Facebook، Instagram، Website، Referral، Google، Walk-in، Manual.

### Pipelines وStage History

يجب دعم Pipeline قابل للتخصيص، مع Stages مرتبة، لون، Probability، و`is_won` و`is_lost`.

```text
pipeline_stages
- id, pipeline_id, name, sort_order, color,
  probability, is_won, is_lost
```

كل تغيير Stage ينشئ سجلًا في `lead_stage_histories` مع الوقت والمستخدم والمرحلة القديمة والجديدة، حتى يمكن حساب Time in Stage.

### Assignment

الـ MVP يدعم Manual Assignment. صمّم الواجهة والـ Domain بحيث يمكن إضافة Round Robin وSource Based وTeam Based لاحقًا.

### Tags وNotes وTasks

Tags يمكن ربطها بـ Contacts وLeads وConversations وOrders عبر polymorphic relation. الـ Notes داخلية ولا تظهر للعميل. الـ Tasks مرتبطة بكيان، ولها assigned user وdue date وpriority وحالات `pending`, `completed`, `cancelled`, `overdue`.

عند إنشاء Follow-up، يجب إنشاء Task وربطها بالـ Contact أو Lead أو Conversation وإرسال Notification عند الاستحقاق أو التأخر.

### Customer Timeline

اعرض Timeline موحدة للأحداث: إنشاء Contact، الرسائل، إنشاء Lead، Assignment، تغيير Stage، Note، Task، Order، Payment، Delivery. لا تكرر Contact عند تحوله إلى Customer؛ استخدم Customer State أو سجلًا دلاليًا على Contact.

---

## 11. Products وCategories وInventory

### Product

```text
id, tenant_id, category_id, name, sku, barcode,
description, cost_price, sale_price, stock_quantity,
reorder_level, stock_enabled, status, image,
created_at, updated_at, deleted_at
```

### Category

تدعم Category الأبناء عبر `parent_id`، مع منع الحلقات في الشجرة.

### المخزون

إذا كان `stock_enabled=true`:

- عند تأكيد الطلب: احجز الكمية.
- عند الإلغاء: حرر الحجز.
- عند تنفيذ البيع وفق سياسة النشاط: أنقص المخزون.
- نفّذ كل تعديل عبر Database Transaction وRow Locking لمنع البيع المزدوج.
- امنع الكميات السالبة إلا إذا كان إعداد Tenant يسمح بذلك صراحة.

---

## 12. Orders وPayments وInvoices

### Order

```text
id, tenant_id, number, contact_id, status, currency,
subtotal, discount_total, shipping_total, tax_total,
grand_total, created_by, assigned_to,
created_at, updated_at, deleted_at
```

### Order Item

```text
id, order_id, product_id, product_name, sku,
unit_price, quantity, discount, tax, total
```

يجب حفظ `product_name` و`sku` و`unit_price` كـ Snapshot داخل Order Item حتى لا تتغير الطلبات القديمة عند تعديل المنتج أو السعر.

### الحسابات المالية

```text
Subtotal = SUM(unit_price × quantity)
Total Before Tax = Subtotal - Discount + Shipping
Grand Total = Total Before Tax + Tax
```

اجعل ترتيب الحساب Configurable حسب إعدادات النشاط، واعتمد Decimal دقيقًا وليس Floating Point، مع تحديد العملة وعدد الخانات العشرية.

### حالات الطلب والانتقالات

الحالات:

```text
Draft → Pending → Confirmed → Processing → Ready
→ Out For Delivery → Delivered
```

الحالات النهائية أو البديلة: `cancelled`, `returned`. لا تسمح بالانتقالات العشوائية مثل `delivered → draft`. كل تغيير يسجل في `order_status_histories` مع `old_status`, `new_status`, `changed_by`, `reason`, `created_at`.

### Payments

```text
id, tenant_id, order_id, amount, method, status,
transaction_reference, paid_at, created_at
```

طرق الدفع: Cash، Card، Bank Transfer، Wallet، Online Payment، COD. لا تعتبر عملية الدفع ناجحة قبل وصول الحالة النهائية من مزود الدفع عند استخدام Online Payment.

### Invoices

يمكن دعم Invoice مرتبطة بـ Order، مع رقم Unique داخل Tenant على الأقل:

```text
id, tenant_id, order_id, number, subtotal,
discount, tax, total, status, issued_at
```

---

## 13. Dashboards والتقارير

النظام يحتوي **لوحتين Dashboard منفصلتين تمامًا** — لا يشاركان Layout ولا Routes ولا Middleware ولا Livewire Components.

```text
/{locale}/platform/*   → Platform Admin Dashboard (إدارة المنصة)
/{locale}/app/*        → Tenant Dashboard (مساحة عمل الشركة)
```

| | Platform Admin | Tenant (Company) |
|---|---|---|
| **المستخدم** | مدير المنصة (Super Admin) | Owner, Admin, Sales, Order Agent, Viewer |
| **النطاق** | كل Tenants والاشتراكات والتشغيل | Tenant واحد فقط |
| **Layout** | `layouts/platform.blade.php` | `layouts/app.blade.php` |
| **Livewire** | `app/Livewire/Platform/` | `app/Livewire/App/` |
| **Middleware** | `platform.auth` | `tenant.auth` + `tenant.scoped` |
| **Guard** | `platform` (منفصل) | `web` + Tenant Context |

---

### 13.1 Platform Admin Dashboard

**الغرض:** مراقبة وإدارة المنصة SaaS ككل — ليس CRM شركة معينة.

#### المسارات (Web)

```text
GET  /{locale}/platform/dashboard
GET  /{locale}/platform/tenants
GET  /{locale}/platform/tenants/{tenant}
PATCH /{locale}/platform/tenants/{tenant}/status
GET  /{locale}/platform/plans
GET  /{locale}/platform/subscriptions
GET  /{locale}/platform/subscriptions/{subscription}
GET  /{locale}/platform/invoices
GET  /{locale}/platform/usage
GET  /{locale}/platform/system-logs
GET  /{locale}/platform/failed-jobs
GET  /{locale}/platform/whatsapp-channels
GET  /{locale}/platform/platform-users
```

#### KPIs — الصفحة الرئيسية

| المؤشر | الوصف |
|---|---|
| Total Tenants | إجمالي الشركات المسجلة |
| Active Tenants | اشتراكات `active` |
| Trialing Tenants | اشتراكات `trialing` |
| Past Due / Cancelled | اشتراكات متأخرة أو ملغاة |
| New Signups | تسجيلات جديدة (Today / 7d / 30d) |
| MRR / ARR | الإيراد الشهري/السنوي المتكرر |
| Plan Distribution | توزيع الشركات على الباقات |
| Total Platform Messages | إجمالي رسائل WhatsApp (كل Tenants) |
| Failed Jobs | عدد Jobs الفاشلة (Horizon) |
| Webhook Errors | أخطاء Webhook (24h / 7d) |
| Top Tenants by Usage | أعلى Tenants استخدامًا (Users, Messages, Contacts) |

#### صفحات الإدارة

| الصفحة | المحتوى |
|---|---|
| Tenants | قائمة، بحث، فلترة بالحالة/الخطة، عرض تفاصيل، تعليق/تفعيل |
| Plans | CRUD للباقات وحدودها (`users_limit`, `contacts_limit`, ...) |
| Subscriptions | حالات الاشتراك، تجديد، ترقية، إلغاء |
| Invoices | فواتير المنصة على Tenants |
| Usage | استهلاك كل Tenant مقابل Limits |
| System Logs | Activity Logs على مستوى المنصة |
| Failed Jobs | مراقبة وإعادة تشغيل Jobs |
| WhatsApp Channels | نظرة عامة على القنوات المتصلة (بدون credentials) |
| Platform Users | إدارة حسابات Platform Admin |

#### Livewire Components (Platform)

```text
app/Livewire/Platform/
├── Dashboard/Overview.php
├── Tenants/Index.php
├── Tenants/Show.php
├── Plans/Index.php
├── Subscriptions/Index.php
├── System/FailedJobs.php
└── System/Logs.php
```

#### قواعد أمان

1. Platform Admin **لا يستخدم** Tenant Context — يقرأ بيانات كل Tenants من Backend مع Policies مخصصة.
2. لا يعرض Platform Admin **credentials** أو Access Tokens — فقط metadata.
3. Tenant User **لا يصل** لأي Route تحت `/platform/*` — 403 أو 404.
4. Platform Admin **لا يدخل** Inbox أو Leads شركة إلا في وضع Support موثّق (Phase 2 — خارج MVP).

---

### 13.2 Tenant Dashboard

**الغرض:** مساحة عمل الشركة — CRM، WhatsApp، مبيعات، طلبات، فريق.

#### المسارات (Web)

```text
GET  /{locale}/app/dashboard
GET  /{locale}/app/inbox
GET  /{locale}/app/contacts
GET  /{locale}/app/leads
GET  /{locale}/app/orders
GET  /{locale}/app/products
GET  /{locale}/app/reports
GET  /{locale}/app/team
GET  /{locale}/app/settings
GET  /{locale}/app/billing
```

#### KPIs — الصفحة الرئيسية

اعرض مؤشرات **Tenant-aware** قابلة للتصفية بالتاريخ والمستخدم والقناة:

| المجال | المؤشرات |
|---|---|
| Leads | Total / New / Qualified / Won، Conversion Rate |
| WhatsApp | Open / Unanswered Conversations، Average Response Time |
| Orders | Total / Delivered / Cancelled، Revenue، Average Order Value |
| Products | Top Products |
| Team | Sales by Agent |

#### Livewire Components (Tenant)

```text
app/Livewire/App/
├── Dashboard/Overview.php
├── Inbox/ConversationList.php
├── Inbox/ConversationView.php
├── Contacts/Index.php
├── Leads/Index.php
├── Leads/PipelineBoard.php
├── Orders/Index.php
├── Products/Index.php
├── Reports/SalesReport.php
├── Team/Index.php
└── Settings/General.php
```

#### Sidebar — Tenant App

```text
Dashboard
Inbox
Contacts
Leads
Orders
Products
Reports
Team
Settings
Billing          ← Owner/Admin فقط
```

#### صلاحيات الوصول حسب الدور

| الصفحة | Owner | Admin | Sales Mgr | Sales Agent | Order Agent | Viewer |
|---|---|---|---|---|---|---|
| Dashboard | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Inbox | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ |
| Contacts/Leads | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ |
| Orders | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Products | ✅ | ✅ | ✅ | 👁 | ✅ | 👁 |
| Reports | ✅ | ✅ | ✅ | 🔒 | 🔒 | ✅ |
| Team/Settings | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Billing | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |

> 🔒 = حسب الصلاحيات الممنوحة | 👁 = قراءة فقط

---

### 13.3 التقارير الأساسية (Tenant)

| التقرير | المؤشرات |
|---|---|
| Sales Report | Revenue، Orders، Average Order Value، Top Products |
| Lead Report | Leads by Source/Agent، Conversion، Lost Leads |
| Agent Report | Conversations، Response Time، Leads، Won Leads، Orders |
| WhatsApp Report | Incoming، Outgoing، Delivered، Failed، Response Time |

### 13.4 تعريف المؤشرات

```text
Conversion Rate = Won Leads / Qualified Leads × 100
Average Order Value = Revenue / Completed Orders
First Response Time = Agent First Response - Customer First Message
Lead Response Rate = Responded Leads / Received Leads
MRR = SUM(active subscription monthly amounts)
```

### 13.5 معايير قبول Dashboards

| المعيار | Platform Admin | Tenant |
|---|---|---|
| العزل | يرى كل Tenants — بدون Tenant Context | يرى Tenant واحد فقط |
| Routes | `/platform/*` فقط | `/app/*` فقط |
| Layout | `layouts/platform` | `layouts/app` |
| Cross-access | Tenant User → `/platform/*` = 403 | Platform Admin → `/app/*` = Redirect لـ `/platform/dashboard` |
| i18n | mcamara + RTL/LTR | mcamara + RTL/LTR |
| UI | Livewire + Toastr | Livewire + Toastr |

احمِ التقارير من N+1، واستخدم Aggregation Queries وCaching للبيانات المناسبة، دون اعتبار Cache مصدر الحقيقة للطلبات أو المدفوعات.

---

## 14. Notifications وAutomation

الإشعارات الأساسية: New Message، New Lead، Lead Assigned، Conversation Assigned، Task Due، Task Overdue، Mention، New Order، Order Status Changed، Payment Failed، WhatsApp Failed، Subscription Expiring.

Automation في MVP:

```text
New Lead → Assign Agent
New Lead → Create Follow-up
Order Created → Notify Order Team
Task Due → Notify User
```

صمّم Domain Events مثل `LeadCreated`, `LeadAssigned`, `LeadStageChanged`, `MessageReceived`, `MessageDelivered`, `OrderCreated`, و`OrderStatusChanged` حتى يمكن إضافة Trigger/Conditions/Actions لاحقًا.

---

## 15. Billing وPlans

الباقات قابلة للتعديل من Platform Admin. القيم التالية أمثلة اختبارية وليست أسعارًا نهائية.

| الخطة | حدود/خصائص مبدئية |
|---|---|
| Starter | 3 Users، قناة WhatsApp واحدة، 1,000 Contact، تقارير أساسية |
| Growth | 10 Users، قناتان، 10,000 Contact، Automation، تقارير متقدمة |
| Pro | مستخدمون وقنوات أكثر، Automation متقدم، API، دعم أولوية |

يجب دعم `users_limit`, `contacts_limit`, `messages_limit`, `storage_limit`, `channels_limit`, و`automation_limit`. حالات الاشتراك: `trialing`, `active`, `past_due`, `paused`, `cancelled`, `expired`.

عند تجاوز Limit، أعد خطأ Business واضحًا ووجّه المستخدم للترقية، ولا تمنع قراءة البيانات الأساسية بشكل مفاجئ دون سياسة Grace Period موثقة.

---

## 16. Platform Admin وTenant Admin

### الفصل الإلزامي

```text
Platform Admin  →  /{locale}/platform/*  →  إدارة المنصة SaaS
Tenant Users    →  /{locale}/app/*       →  مساحة عمل الشركة
```

هذا الفصل **معماري وليس تجميليًا**:

| الطبقة | Platform | Tenant |
|---|---|---|
| Guard | `platform` | `web` |
| Middleware | `platform.auth` | `tenant.auth`, `tenant.scoped` |
| Layout | `layouts/platform.blade.php` | `layouts/app.blade.php` |
| Livewire Namespace | `App\Livewire\Platform\*` | `App\Livewire\App\*` |
| Policies | `Platform*Policy` | `*Policy` + `tenant_id` |
| Database Queries | Cross-tenant (إداري) | Tenant-scoped دائمًا |

### Platform Admin

**الدور:** مدير المنصة (Super Admin) — خارج Tenant Roles.

**يدير:**
- Dashboard المنصة (KPIs — انظر §13.1)
- Tenants (إنشاء، تعليق، تفعيل، عرض Usage)
- Plans وSubscriptions وInvoices
- Platform Users (حسابات الإدارة)
- System Logs وFailed Jobs
- WhatsApp Channels (metadata فقط)

**Sidebar — Platform**

```text
Dashboard
Tenants
Plans
Subscriptions
Invoices
Usage
System Logs
Failed Jobs
WhatsApp Channels
Platform Users
```

**لا يدير (في MVP):** Inbox، Leads، Orders لشركة معينة — إلا بسياسة Support موثقة لاحقًا.

### Tenant Admin

**الدور:** Owner أو Admin داخل شركة — ليس Platform Admin.

**يدير (وفق الصلاحيات — انظر §13.2):**
- Dashboard الشركة
- Inbox وContacts وLeads وPipeline
- Tasks وOrders وProducts
- Reports وTeam وSettings وBilling

### قواعد الدخول بعد Login

```text
User is Platform Admin?
  → YES → Redirect to /{locale}/platform/dashboard
  → NO  → Resolve Tenant Context → Redirect to /{locale}/app/dashboard
```

### Tenant Switching

- Platform Admin **لا يحتاج** Tenant Switcher.
- Tenant User ينتمي لـ Tenant واحد في MVP — Multi-Tenant User (مستخدم في أكثر من شركة) **مؤجل بعد MVP**.

### اختبارات إلزامية

1. Tenant User يحاول `/platform/dashboard` → 403
2. Platform Admin يحاول `/app/dashboard` بدون Tenant → Redirect لـ `/platform/dashboard`
3. Tenant A User يحاول بيانات Tenant B → 404/403
4. Platform Admin API لا يكشف credentials
5. Layout Platform لا يُستخدم داخل Tenant Routes والعكس

---

## 17. نموذج البيانات والعلاقات

الجداول الرئيسية:

```text
platform_users                    ← Platform Admin (منفصل عن users)
tenants
users, roles, permissions, role_user, permission_role
plans, subscriptions, payments, invoices
channels, channel_credentials
contacts
pipelines, pipeline_stages, leads, lead_stage_histories
tags, taggables
conversations, messages, message_attachments
notes, tasks
products, categories
orders, order_items, order_status_histories
notifications, activity_logs
webhook_events
```

العلاقات الرئيسية:

```text
Tenant → Users, Contacts, Leads, Conversations, Products, Orders, Channels
Contact → Conversations, Leads, Orders
Conversation → Messages, Contact
Lead → Contact, Pipeline, Stage, Owner
Order → Contact, Order Items → Product
```

أضف Foreign Keys مناسبة، Soft Deletes للكيانات التي تحتاجها، Unique Constraints، وفهارس على الأقل على `tenant_id`, `normalized_phone`, `status`, `assigned_to`, `created_at`, `updated_at`, `conversation_id`, `order number`, و`provider_message_id`. صمّم Composite Indexes بناءً على Queries الحقيقية مثل `tenant_id + status + created_at`.

---

## 18. API Contract

كل API يبدأ بـ `/api/v1` ويستخدم استجابة موحدة:

```json
{
  "success": true,
  "message": "Order created successfully",
  "data": {}
}
```

الأخطاء:

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {}
}
```

استخدم HTTP Status Codes المناسبة: 200، 201، 204، 400، 401، 403، 404، 409، 422، 429، و500.

### الحد الأدنى من المسارات

```text
POST   /api/v1/auth/register
POST   /api/v1/auth/login
POST   /api/v1/auth/logout
POST   /api/v1/auth/forgot-password
POST   /api/v1/auth/reset-password

GET    /api/v1/contacts
POST   /api/v1/contacts
GET    /api/v1/contacts/{contact}
PATCH  /api/v1/contacts/{contact}
DELETE /api/v1/contacts/{contact}

GET    /api/v1/leads
POST   /api/v1/leads
GET    /api/v1/leads/{lead}
PATCH  /api/v1/leads/{lead}
POST   /api/v1/leads/{lead}/assign
POST   /api/v1/leads/{lead}/convert
POST   /api/v1/leads/{lead}/stage

GET    /api/v1/conversations
GET    /api/v1/conversations/{conversation}
GET    /api/v1/conversations/{conversation}/messages
POST   /api/v1/conversations/{conversation}/messages
POST   /api/v1/conversations/{conversation}/assign
POST   /api/v1/conversations/{conversation}/close

GET    /api/v1/orders
POST   /api/v1/orders
GET    /api/v1/orders/{order}
PATCH  /api/v1/orders/{order}
POST   /api/v1/orders/{order}/status
POST   /api/v1/orders/{order}/cancel

GET    /api/v1/webhooks/whatsapp/{channel}
POST   /api/v1/webhooks/whatsapp/{channel}
```

أضف Pagination وFiltering وSorting وSearch بشكل Tenant-aware، واستخدم API Resources لمنع تسريب الحقول الداخلية.

---

## 19. الأمان والخصوصية

طبّق HTTPS، Authentication، Authorization، RBAC، Tenant Isolation، Rate Limiting، Validation، CSRF حيث ينطبق، XSS Protection، SQL Injection Protection عبر ORM، Secure File Upload، Encrypted Secrets، وAudit Logs.

### File Upload

تحقق من الحجم، MIME Type، الامتداد، اسم الملف، مسار التخزين، والصلاحيات. استخدم Private Storage للملفات الحساسة، وروابط مؤقتة عند العرض. لا تثق في اسم الملف أو MIME المرسل من العميل وحده.

### Audit Logs

سجّل Login، Logout، Create، Update، Delete، Assignment، Status Changes، Order Cancellation، Permission Changes، Billing Actions، وWhatsApp Connection. لا تسجل Passwords أو Access Tokens أو Secrets أو محتوى حساس غير ضروري.

### Logging Context

يفضل أن يحتوي كل Log مهم على `request_id`, `tenant_id`, `user_id`, `action`, `duration`, و`result`، دون أسرار.

---

## 20. Queues وScheduler وOperational Jobs

استخدم Redis وLaravel Queue/Horizon للعمليات غير المتزامنة:

```text
SendWhatsAppMessage
ProcessWhatsAppWebhook
SendNotification
ProcessAttachment
GenerateReport
SyncTemplates
SendReminder
```

شغّل Scheduler كل دقيقة لتشغيل Check Overdue Tasks، Send Reminders، Subscription Checks، Cleanup، Generate Metrics، وتنظيف Webhook Events القديمة وفق Retention Policy.

راقب CPU وRAM وDisk وDatabase وRedis وQueue وFailed Jobs وAPI Errors وWebhook Errors وWhatsApp Errors وResponse Time.

---

## 21. الاختبارات ومعايير القبول

### Unit Tests

اختبر Order Calculation، Discount، Tax، Lead Conversion، Permissions، Order Status Transitions، وPhone Normalization.

### Feature Tests

اختبر Register، Login، Create Lead، Create Order، Send Message، Receive Webhook، وتغيير حالة الطلب.

### Security Tests

اختبر Tenant Isolation، IDOR، Unauthorized Access، Mass Assignment، Rate Limit، Webhook Replay، وMalicious Upload.

### Webhook Tests

يجب تغطية Valid Webhook، Invalid Webhook، Duplicate Webhook، Unknown Channel، Invalid Signature، Malformed Payload، وProvider Timeout.

### معايير قبول MVP

| المعيار | شرط القبول |
|---|---|
| العزل | لا يستطيع مستخدم Tenant A قراءة أو تعديل أي مورد لـ Tenant B عبر أي Endpoint أو Filter |
| الرسائل الواردة | تُحفظ الرسالة مرة واحدة فقط حتى عند تكرار Webhook |
| الرسائل الصادرة | تبدأ Pending، وتنتقل للحالة الصحيحة وفق Provider Events، مع Retry محدود |
| CRM | يمكن إنشاء Contact وLead وربطه بمحادثة وتعيينه لمستخدم ونقله بين Stages |
| المتابعة | يمكن إنشاء Task بتاريخ استحقاق وتصل Notification عند الاستحقاق |
| الطلبات | تُحسب الإجماليات بدقة وتُحفظ بيانات المنتج كـ Snapshot |
| المخزون | لا تحدث مبيعات مزدوجة عند الطلبات المتزامنة |
| الصلاحيات | كل عملية محمية Permission مناسبة، وViewer قراءة فقط |
| التقارير | تعرض مؤشرات أساسية صحيحة ومفلترة حسب Tenant والتاريخ |
| التشغيل | Queue وScheduler وFailed Jobs قابلة للمراقبة وإعادة المعالجة يدويًا |

---

## 22. خطة التنفيذ المقترحة

| Sprint | النطاق |
|---|---|
| 0 | Repository، Laravel Setup، Database، Architecture، Standards، Authentication، `mcamara/laravel-localization`، Livewire + Tailwind + Toastr + Design System |
| 1 | Tenancy، Users، Roles، Permissions، Settings |
| 2 | Contacts، Tags، Notes، Tasks |
| 3 | Leads، Pipeline، Stages، Assignment، History |
| 4 | WhatsApp Channels، Webhook، Incoming Messages، Inbox |
| 5 | Outgoing Messages، Queue، Retry، Templates، Attachments |
| 6 | Products، Categories، Orders، Items، Statuses، Inventory |
| 7 | Platform Admin Dashboard، Tenant Dashboard، Reports، Notifications، Audit Logs |
| 8 | Plans، Subscriptions، Limits، Billing |
| 9 | Testing، Security، Performance، Monitoring، Backup |
| 10 | Beta، Onboarding، Documentation، Support، Production |

نفّذ كل Sprint مع Migration وSeeders وAPI وUI وTests وDocumentation. بعد كل Sprint، شغّل الاختبارات وراجع Tenant Isolation قبل الانتقال إلى التالي.

---

## 23. Deployment وProduction Readiness

الـ Production Stack المقترح: Nginx، PHP-FPM، Laravel، MySQL، Redis، Horizon، Supervisor، Cron، Object Storage، SSL، Monitoring.

### CI/CD

```text
Push
  → Install Dependencies
  → Run Tests
  → Build Frontend (Tailwind theme, Livewire, Toastr, Layouts, UI Components)
  → Deploy
  → Run Migrations
  → Restart Queue
  → Health Check
```

### البيئة

```env
APP_ENV=production
APP_DEBUG=false
```

لا ترفع `.env` إلى Git. خزّن الأسرار في Secret Manager أو متغيرات بيئة آمنة.

### Backup

نفّذ Daily Database Backup مع Retention Policy وOffsite Backup وRestore Testing. وجود Backup غير كافٍ؛ يجب إثبات إمكانية استعادة النظام.

قبل Production يجب التحقق من SSL، Domain، Database، Redis، Queue، Scheduler، Backups، Monitoring، Logging، WhatsApp Webhook، Error Tracking، Rate Limiting، Security، Tenant Isolation، Tests، وRollback Plan.

---

## 24. Demo Flow المطلوب

يجب أن ينجح السيناريو التالي في Demo واحد:

```text
Customer sends WhatsApp message
  → Message appears in Inbox
  → Contact is created automatically
  → Lead is created
  → Lead is assigned to Sales Agent
  → Agent replies
  → Agent creates Follow-up
  → Customer requests product
  → Agent creates Order
  → Order is Confirmed
  → Order is Delivered
  → Dashboard metrics are updated
```

هذا السيناريو هو معيار القيمة الرئيسي للنسخة الأولى، ويجب أن يكون سريعًا وواضحًا وقابلًا للتكرار في بيئة Demo وStaging.

---

## 25. المخاطر والقرارات المفتوحة

| الخطر/القرار | المعالجة المطلوبة |
|---|---|
| سياسات WhatsApp | الالتزام بالـ Official Business Platform ومراجعة حدود القوالب والرسائل قبل الإطلاق |
| عزل المستأجرين | اختبارات أمنية مستمرة على كل Module وEndpoint |
| نمو حجم الرسائل | Queue، Indexes، Pagination، Retention، وأرشفة لاحقة |
| التخزين | Object Storage وLimits وPrivate Files |
| الفوترة | تحديد Grace Period وسلوك النظام عند Past Due قبل Production |
| العملة والضرائب | جعل العملة والضريبة وإجراءات الحساب قابلة للإعداد لكل Tenant |
| Provider | تعريف Contract موحد حتى يمكن استبدال Provider دون إعادة بناء Domain |
| التسعير | الأسعار المبدئية للاختبار فقط، وتحتاج Validation من أول العملاء |

---

## 26. ما بعد MVP

### Phase 2

AI Reply Suggestions، Conversation Summaries، Lead Scoring، Auto Tagging، وAI Classification.

### Phase 3

Instagram، Facebook Messenger، Email، وWeb Chat.

### Phase 4

Mobile Apps، Advanced Automation، Public API، Webhooks، وWhite Label.

### Phase 5

Enterprise، SSO، Dedicated Database، Custom Domain، Advanced Audit، وSLA.

لا تبنِ هذه المراحل قبل إثبات أن Workflow الـ MVP يحقق Activation وRetention واستعدادًا حقيقيًا للدفع.

---

## 27. مؤشرات نجاح المنتج

راقب Product KPIs مثل MRR، ARR، Churn، Retention، ARPA، CAC، LTV، Activation Rate، وConversion Rate. وراقب Technical KPIs مثل API Response Time، 5xx Rate، Webhook Success Rate، Message Delivery Rate، Queue Failure Rate، Database Slow Queries، وUptime.

الأولوية التجارية ليست زيادة عدد العملاء فقط، بل الاحتفاظ بهم، وجعلهم يحققون قيمة ملموسة من أول رسالة حتى إتمام الطلب.

---

## 28. تعليمات الإخراج المطلوبة من AI Agent

عند تنفيذ المشروع، يجب أن تُنتج الملفات التالية على الأقل:

```text
README.md
ARCHITECTURE.md
API.md
DATABASE.md
SECURITY.md
DECISIONS.md
DEPLOYMENT.md
TESTING.md
.env.example
```

ويجب أن يحتوي Pull Request أو تقرير كل Feature على: وصف التغيير، الجداول أو الـ APIs المتأثرة، الصلاحيات المطلوبة، أي Migration، اختبارات تمت إضافتها، مخاطر معروفة، وطريقة التحقق اليدوي.

عند انتهاء MVP، سلّم تقريرًا يوضح ما تم تنفيذه وما تم تأجيله، مع نتائج الاختبارات، حالة Webhook، حالة Queue، نتائج Tenant Isolation Test، خطوات التشغيل المحلي، وخطوات النشر.

---

## 29. الخلاصة التنفيذية

ابدأ بـ Laravel Modular Monolith، Shared Database مع Tenant Isolation صارم، REST API versioned، Redis Queue/Horizon، وتكامل WhatsApp رسمي. الواجهة عبر **Blade + Tailwind + Livewire + Toastr** بـ **Dark Mode Design System** (أخضر WhatsApp + Navy Dark)، مع **ترجمة إلزامية عبر `mcamara/laravel-localization`**. ابنِ أولًا المسار الذي يربط WhatsApp بالـ CRM ثم بالطلب، واجعل كل Feature قابلة للاختبار والتدقيق والتوسع.

المنتج الناجح في نسخته الأولى ليس المنتج الذي يحتوي أكبر عدد من الخصائص، بل المنتج الذي يجعل الشركة تعرف: من تواصل معها، من يتابع العميل، أين وصل في Pipeline، وهل تحوّل إلى طلب أم لا.

**الهدف النهائي للـ MVP:**

> WhatsApp + Contacts + Leads + Pipeline + Follow-ups + Orders + Products + **Platform Admin Dashboard** + **Tenant Dashboard** في نظام SaaS واحد آمن ومتعدد المستأجرين.

---

## المراجع

هذه الوثيقة مبنية بالكامل على متطلبات المشروع المقدمة من المستخدم في الملف المصدر `pasted_content.txt`، مع إعادة تنظيمها وصياغتها لتصبح مواصفة تنفيذية موجهة إلى AI Agent. لم يتم إدخال مصادر خارجية أو ادعاءات بحثية مستقلة.

- [1]: متطلبات المشروع الأصلية المقدمة من المستخدم — `pasted_content.txt`

---

**نهاية الوثيقة**
