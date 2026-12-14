<?php

/*
 * Gym-owner FAQs (2026-12-12), written from the gym owner's point of view and checked
 * against the code, the live plans and the legal texts (resources/legal/*.md).
 *
 * Used by the migration 2026_12_12_100000_refresh_gym_owner_faqs (updates live rows,
 * matched by question_en) and by FaqSeeder (fresh installs). After go-live, edit FAQs
 * in Filament; this file is the starting content, not the source of truth.
 *
 * Kinds "free_trial" and "pricing" have no stored answer: the page builds it from the
 * live products (resources/views/components/faq-accordion.blade.php).
 *
 * The home page shows the first three static/pricing FAQs plus the free-trial one,
 * so sort_order 1–3 are the questions a new gym owner asks first.
 *
 * "match": earlier question_en values of the same FAQ, so the migration updates the row.
 *
 * 2026-12-14: registration is 3 steps (Owner, Gym, More details) and the logo is optional;
 * "pricing page" instead of "pricing section on the homepage"; Arabic without tashkeel.
 * Applied to live rows by 2026_12_14_100000_registration_faq_three_steps.
 */

return [
    [
        'match' => ['What is Gymivida?'],
        'kind' => 'static',
        'sort_order' => 1,
        'question_en' => 'What is Gymivida?',
        'question_ar' => 'إيه هو جيميفيدا؟',
        'answer_en' => <<<'EN'
Gymivida is a gym management platform built for gyms in Egypt. From one dashboard you run your members, memberships, classes, staff, trainers, branches, check-in and payments.

Your gym also gets a public page on gymivida.com, where people can find your gym, see your classes and offers, and book or buy a membership online.

Gymivida is operated by Pyraven Software Solutions, Cairo, Egypt.
EN,
        'answer_ar' => <<<'AR'
جيميفيدا منصة لإدارة الجيمات معمولة للجيمات في مصر. من لوحة تحكم واحدة بتدير المشتركين، الاشتراكات، الكلاسات، الموظفين، المدربين، الفروع، تسجيل الحضور، والمدفوعات.

وكمان الجيم بتاعك بيبقى ليه صفحة على gymivida.com، الناس تقدر تلاقيك منها، تشوف الكلاسات والعروض، وتحجز أو تشتري اشتراك أونلاين.

جيميفيدا بتديرها شركة بيرافين للحلول البرمجية (Pyraven Software Solutions)، القاهرة، مصر.
AR,
    ],
    [
        'match' => ['How do I list my gym on Gymivida?'],
        'kind' => 'static',
        'sort_order' => 2,
        'documentation_type' => 'registration',
        'question_en' => 'How do I register my gym on Gymivida?',
        'question_ar' => 'إزاي أسجل الجيم بتاعي على جيميفيدا؟',
        'answer_en' => <<<'EN'
You register online yourself. There's no need to contact us first. Click "Register Your Gym" and fill in a short form in 3 steps:

1. Owner: your name, email, phone, gender and a password. You can also continue with Google or Facebook instead of a password, and tell us how you heard about Gymivida (optional).
2. Gym: gym name, address, city, contact phone, and the plan you want, billed monthly or yearly. On the same step you can add your logo, other images and your Facebook, Instagram and X links. The logo is optional: if you don't upload one, we create a logo from your gym's initials, and you can change it anytime from your dashboard. Email logo, footer logo and favicon are optional too. JPG, PNG, WEBP or GIF, up to 20 MB each.
3. More details: gym type (mixed, ladies only or men only), target audience, amenities and notes (all optional). Then confirm your details and accept the Terms of Service.

No payment or card is needed to register. After you submit, our team reviews your application, usually within 24–48 hours. Once it's approved, you sign in to your dashboard on gymivida.com and your free trial starts.

Tip: "Save draft" keeps your progress in the same browser session, so it's easiest to finish in one sitting.
EN,
        'answer_ar' => <<<'AR'
التسجيل أونلاين بنفسك، ومش محتاج تتواصل معانا الأول. اضغط "سجل جيمك" واملا نموذج قصير من 3 خطوات:

1. المالك: اسمك، الإيميل، رقم الموبايل، النوع، وكلمة سر. وتقدر تكمل بحساب Google أو Facebook بدل كلمة السر، وتقولنا عرفت جيميفيدا منين (اختياري).
2. الجيم: اسم الجيم، العنوان، المدينة، رقم التواصل، والباقة اللي تناسبك، بدفع شهري أو سنوي. وفي نفس الخطوة تقدر تضيف اللوجو وصور تانية ولينكات Facebook وInstagram وX. اللوجو اختياري: لو مرفعتش لوجو، بنعملك لوجو من الحروف الأولى لاسم الجيم، وتقدر تغيره في أي وقت من لوحة التحكم. لوجو الإيميل، لوجو الفوتر، والأيقونة اختياري كمان. الصيغ JPG أو PNG أو WEBP أو GIF، لحد 20 ميجا للصورة.
3. تفاصيل إضافية: نوع الجيم (مختلط، سيدات فقط، أو رجال فقط)، الفئة المستهدفة، المرافق، وملاحظات (كله اختياري). وبعدين تأكد بياناتك وتوافق على شروط الخدمة.

التسجيل مش محتاج أي دفع أو كارت. بعد ما تبعت الطلب، فريقنا بيراجعه عادة خلال 24–48 ساعة. أول ما يتوافق عليه، تقدر تدخل لوحة التحكم بتاعتك على gymivida.com وتبدأ الفترة التجريبية المجانية.

نصيحة: "حفظ المسودة" بيحفظ تقدمك في نفس جلسة المتصفح، فالأسهل إنك تخلص التسجيل مرة واحدة.
AR,
    ],
    [
        'match' => ['How much does it cost?'],
        'kind' => 'pricing',
        'sort_order' => 3,
        'question_en' => 'How much does Gymivida cost?',
        'question_ar' => 'تكلفة جيميفيدا كام؟',
        'answer_en' => null,
        'answer_ar' => null,
    ],
    [
        'match' => ['Do you offer a free trial?'],
        'kind' => 'free_trial',
        'sort_order' => 4,
        'question_en' => 'Do you offer a free trial?',
        'question_ar' => 'هل في فترة تجريبية مجانية؟',
        'answer_en' => null,
        'answer_ar' => null,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 5,
        'question_en' => 'Do I have to pay or add a card to sign up? What happens when the trial ends?',
        'question_ar' => 'هل لازم أدفع أو أضيف كارت عشان أسجل؟ وإيه اللي بيحصل لما التجربة تخلص؟',
        'answer_en' => <<<'EN'
No. Registering and using your free trial cost nothing, and we don't ask for a card.

When the trial ends, you pay for the billing period you chose (monthly or yearly) to keep using Gymivida. Payment is made in advance, online, through our payment provider. We never store your full card details.

If no payment is made when the trial ends, access to your dashboard may be suspended until you pay.
EN,
        'answer_ar' => <<<'AR'
لا. التسجيل والفترة التجريبية مجانا، ومش بنطلب منك كارت.

لما التجربة تخلص، بتدفع حسب مدة الاشتراك اللي اخترتها (شهري أو سنوي) عشان تكمل استخدام جيميفيدا. الدفع بيكون مقدما وأونلاين عن طريق مزود الدفع بتاعنا، وإحنا مش بنحتفظ ببيانات الكارت كاملة.

لو مفيش دفع لما التجربة تخلص، ممكن الوصول للوحة التحكم يتوقف لحد ما تدفع.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 6,
        'question_en' => 'Can I try Gymivida before I register?',
        'question_ar' => 'هل أقدر أجرب جيميفيدا قبل ما أسجل؟',
        'answer_en' => <<<'EN'
Yes. Click "Try Interactive Demo" on the homepage and enter a gym name, your name and your country. No email, phone or password needed.

You get the real Gymivida dashboard under your gym's name, filled with sample members, memberships, classes, attendance, revenue and two branches. The demo uses fictional data, runs for a limited time, and nothing you do in it is saved.

When you're ready, the demo takes you back to registration with your details already filled in.
EN,
        'answer_ar' => <<<'AR'
أيوه. اضغط "جرب العرض التفاعلي" في الصفحة الرئيسية، واكتب اسم الجيم واسمك وبلدك. مش محتاج إيميل أو موبايل أو كلمة سر.

هتدخل لوحة تحكم جيميفيدا الحقيقية باسم الجيم بتاعك، وفيها بيانات تجريبية: مشتركين، اشتراكات، كلاسات، حضور، إيرادات، وفرعين. البيانات وهمية، والعرض لفترة محدودة، ومفيش حاجة بتتحفظ.

لما تكون جاهز، العرض بيرجعك لصفحة التسجيل وبياناتك مكتوبة جاهزة.
AR,
    ],
    [
        'match' => ['How does Gymivida help my gym?'],
        'kind' => 'static',
        'sort_order' => 7,
        'question_en' => 'What can I manage with Gymivida?',
        'question_ar' => 'إيه اللي أقدر أديره بجيميفيدا؟',
        'answer_en' => <<<'EN'
Every plan includes:

• Members and memberships, including freezes and membership transfers (you can charge a transfer fee)
• Classes and gym services
• Check-in by QR code (hardware check-in is supported too; confirm your device with our team)
• Staff, trainers, admins and their permissions
• Branches (how many depends on your plan)
• Payments, online and at the desk, tracked in one place
• Offers, sales and leads
• Reports and analytics
• Your gym policies (refunds, cancellations, freezes, transfers), which members accept before they pay or book
• Your own branding

Professional adds: data import, notifications and announcements, a mobile app for your members, a weekly performance report, gallery, blog, machine management and Google Analytics.

Enterprise adds: an AI assistant, expense management, corporate memberships, custom Excel reports, member groups, advanced promotions, referrals and rewards, priority phone and chat support, a dedicated account manager and on-site training.

The pricing page shows the full list for each plan.
EN,
        'answer_ar' => <<<'AR'
كل الباقات فيها:

• المشتركين والاشتراكات، ومعاها تجميد الاشتراك ونقل الاشتراك (وتقدر تاخد رسوم نقل)
• الكلاسات وخدمات الجيم
• تسجيل الحضور بكود QR (وفي دعم لأجهزة الحضور كمان، أكد نوع الجهاز مع فريقنا)
• الموظفين، المدربين، المديرين، وصلاحياتهم
• الفروع (العدد حسب الباقة)
• المدفوعات، أونلاين وفي الاستقبال، في مكان واحد
• العروض، المبيعات، والعملاء المحتملين
• التقارير والتحليلات
• سياسات الجيم بتاعك (الاسترداد، الإلغاء، التجميد، النقل)، والمشترك بيوافق عليها قبل ما يدفع أو يحجز
• هوية الجيم بتاعك (اللوجو والألوان)

باقة المحترف بتضيف: استيراد البيانات، الإشعارات والإعلانات، تطبيق موبايل لمشتركينك، تقرير أداء أسبوعي، معرض صور، مدونة، إدارة الأجهزة، وGoogle Analytics.

باقة النخبة بتضيف: مساعد ذكاء اصطناعي، إدارة المصروفات، اشتراكات الشركات، تقارير Excel مخصصة، مجموعات المشتركين، عروض ترويجية متقدمة، نظام الإحالة والمكافآت، دعم أولوية بالتليفون والشات، مدير حساب مخصص، وتدريب في مقر الجيم.

صفحة الأسعار فيها القايمة الكاملة لكل باقة.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 8,
        'question_en' => 'Monthly or yearly: how does billing work, and can I change plans?',
        'question_ar' => 'شهري ولا سنوي: الدفع بيمشي إزاي، وهل أقدر أغير الباقة؟',
        'answer_en' => <<<'EN'
You choose monthly or yearly billing when you register. Yearly costs less than 12 monthly payments; the pricing question above shows both prices for each plan.

• You're charged in advance for each period.
• Your subscription renews automatically for the same period until you cancel. We email you a reminder before it renews.
• You can upgrade at any time from your dashboard (Update Plan).
• If you move to a smaller plan, there's no refund or credit for the time left in your current period.
• If we change our prices, we tell you by email at least 14 days before, and the new price applies from your next billing period.
EN,
        'answer_ar' => <<<'AR'
بتختار الدفع الشهري أو السنوي وإنت بتسجل. السنوي أرخص من 12 دفعة شهرية، وسؤال الأسعار اللي فوق فيه السعرين لكل باقة.

• الدفع بيكون مقدما عن كل فترة.
• الاشتراك بيتجدد تلقائيا لنفس المدة لحد ما تلغيه، وبنبعتلك إيميل تذكير قبل التجديد.
• تقدر ترقي باقتك في أي وقت من لوحة التحكم (تحديث الباقة).
• لو نزلت لباقة أصغر، مفيش استرداد أو رصيد عن باقي المدة الحالية.
• لو غيرنا الأسعار، بنبلغك بالإيميل قبلها بـ 14 يوم على الأقل، والسعر الجديد بيبدأ من فترة الدفع اللي بعدها.
AR,
    ],
    [
        'match' => ['Can I manage multiple branches?'],
        'kind' => 'static',
        'sort_order' => 9,
        'question_en' => 'Can I manage multiple branches?',
        'question_ar' => 'هل أقدر أدير أكتر من فرع؟',
        'answer_en' => <<<'EN'
Yes. You manage all your branches from one dashboard.

How many branches you can add depends on your plan. The pricing question above shows the current branch limit for each plan.
EN,
        'answer_ar' => <<<'AR'
أيوه، بتدير كل الفروع من لوحة تحكم واحدة.

عدد الفروع اللي تقدر تضيفها حسب باقتك، وسؤال الأسعار اللي فوق فيه الحد الحالي لكل باقة.
AR,
    ],
    [
        'match' => ['Can users book classes online?'],
        'kind' => 'static',
        'sort_order' => 10,
        'question_en' => 'Can members find my gym and book online?',
        'question_ar' => 'هل الناس تقدر تلاقي الجيم بتاعي وتحجز أونلاين؟',
        'answer_en' => <<<'EN'
Yes. Once your gym is live, it has its own page on gymivida.com. People can find it by area, see your classes, services and offers, and book without calling or messaging you.

You stay in control:

• Turn online payments on or off for your gym.
• For each class, choose whether non-members can book it or only your members.

The gymivida.com directory is growing across Egypt, so how many new people find you there depends on your city.
EN,
        'answer_ar' => <<<'AR'
أيوه. أول ما الجيم بتاعك يشتغل، بيبقى ليه صفحة على gymivida.com. الناس تقدر تلاقيه حسب المنطقة، تشوف الكلاسات والخدمات والعروض، وتحجز من غير ما تتصل أو تبعت رسالة.

والتحكم في إيدك:

• تفعل أو تقفل الدفع الأونلاين للجيم.
• لكل كلاس، تحدد هل غير المشتركين يقدروا يحجزوه ولا مشتركينك بس.

دليل الجيمات على gymivida.com بيكبر في كل مصر، فعدد الناس الجديدة اللي هتوصلك منه بيعتمد على مدينتك.
AR,
    ],
    [
        'match' => ['How do I receive bookings?'],
        'kind' => 'static',
        'sort_order' => 11,
        'question_en' => 'Where do I see bookings and payments?',
        'question_ar' => 'بشوف الحجوزات والمدفوعات فين؟',
        'answer_en' => <<<'EN'
In your dashboard. Bookings, membership sales and payments, online or at the desk, all appear there, and your reports bring them together.

On Professional and Enterprise you can also send notifications and announcements to your members and staff.
EN,
        'answer_ar' => <<<'AR'
في لوحة التحكم. الحجوزات، مبيعات الاشتراكات، والمدفوعات، أونلاين أو في الاستقبال، كلها بتظهر هناك، والتقارير بتجمعها لك.

وفي باقتي المحترف والنخبة تقدر كمان تبعت إشعارات وإعلانات لمشتركينك وموظفينك.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 12,
        'question_en' => 'How do member payments work? Does Gymivida take a commission?',
        'question_ar' => 'مدفوعات المشتركين بتمشي إزاي؟ وهل جيميفيدا بتاخد عمولة؟',
        'answer_en' => <<<'EN'
When online payments are on, members pay through Paymob, our payment provider (cards and wallets). You can also record payments taken at the desk, so everything is tracked in one place.

For memberships and bookings sold through gymivida.com, any commission and the payout arrangements are agreed with you in writing. Payout timing depends on Paymob's settlement.

The membership is between you and your member. You set your own refund, cancellation, freeze and transfer rules in the dashboard, and members accept them before they pay or book.
EN,
        'answer_ar' => <<<'AR'
لما الدفع الأونلاين يكون مفعل، المشتركين بيدفعوا عن طريق Paymob، مزود الدفع بتاعنا (كروت ومحافظ إلكترونية). وتقدر كمان تسجل المدفوعات اللي بتتدفع في الاستقبال، فكله بيتتابع في مكان واحد.

بالنسبة للاشتراكات والحجوزات اللي بتتباع من خلال gymivida.com، أي عمولة وطريقة تحويل الفلوس بيتفق عليها معاك كتابة. ومواعيد التحويل بتعتمد على تسوية Paymob.

الاشتراك اتفاق بينك وبين المشترك. إنت بتحدد قواعد الاسترداد والإلغاء والتجميد والنقل من لوحة التحكم، والمشترك بيوافق عليها قبل ما يدفع أو يحجز.
AR,
    ],
    [
        'match' => ['Is there a mobile app?'],
        'kind' => 'static',
        'sort_order' => 13,
        'question_en' => 'Is there a mobile app?',
        'question_ar' => 'هل في تطبيق موبايل؟',
        'answer_en' => <<<'EN'
For your members: a mobile app is included on the Professional and Enterprise plans, so members can book from their phone. On any plan, members can also use gymivida.com in their phone's browser.

For you and your staff: the dashboard runs in the browser, so you can use it on a computer, tablet or phone without installing anything.
EN,
        'answer_ar' => <<<'AR'
لمشتركينك: تطبيق الموبايل موجود في باقتي المحترف والنخبة، والمشتركين يقدروا يحجزوا من موبايلهم. وفي أي باقة، المشتركين يقدروا يستخدموا gymivida.com من متصفح الموبايل.

ليك ولموظفينك: لوحة التحكم بتشتغل من المتصفح، فتقدر تستخدمها من الكمبيوتر أو التابلت أو الموبايل من غير ما تنزل أي حاجة.
AR,
    ],
    [
        'match' => ['Do I need technical experience to use Gymivida?'],
        'kind' => 'static',
        'sort_order' => 14,
        'documentation_type' => 'documentation',
        'question_en' => 'Do I need technical experience? What support do I get?',
        'question_ar' => 'هل لازم يكون عندي خبرة تقنية؟ وإيه الدعم اللي هاخده؟',
        'answer_en' => <<<'EN'
No technical experience is needed. Gymivida runs in the browser, in Arabic or English, and updates are included.

• Every plan: free onboarding to help you set up, and email support at info@gymivida.com.
• Enterprise: priority phone and chat support, a dedicated account manager, and on-site training for your team.
EN,
        'answer_ar' => <<<'AR'
مش محتاج أي خبرة تقنية. جيميفيدا بتشتغل من المتصفح، بالعربي أو الإنجليزي، والتحديثات مشمولة.

• كل الباقات: مساعدة مجانية في البداية عشان تجهز الجيم على النظام، ودعم بالإيميل على info@gymivida.com.
• باقة النخبة: دعم أولوية بالتليفون والشات، مدير حساب مخصص، وتدريب لفريقك في مقر الجيم.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 15,
        'question_en' => 'Can I bring my existing members and data?',
        'question_ar' => 'هل أقدر أنقل المشتركين والبيانات اللي عندي؟',
        'answer_en' => <<<'EN'
Yes. On Professional and Enterprise, the data import tool brings in your existing members and data, so you don't have to type them in again. On every plan, our free onboarding helps you get set up.
EN,
        'answer_ar' => <<<'AR'
أيوه. في باقتي المحترف والنخبة، أداة استيراد البيانات بتنقل المشتركين والبيانات اللي عندك، فمش هتحتاج تكتبهم تاني. وفي كل الباقات، المساعدة المجانية في البداية بتساعدك تجهز كل حاجة.
AR,
    ],
    [
        'match' => ['Is Gymivida available in my city?'],
        'kind' => 'static',
        'sort_order' => 16,
        'question_en' => 'Is Gymivida available in my city or country?',
        'question_ar' => 'هل جيميفيدا متاح في مدينتي أو بلدي؟',
        'answer_en' => <<<'EN'
Gymivida is built for gyms in Egypt, and the dashboard works anywhere in Egypt. Plans are priced and billed in Egyptian pounds (EGP).

The gymivida.com directory is growing across Egypt, so how many members find you there depends on your area. Joining early puts your gym among the first in your city.

If your gym is outside Egypt, contact us before you register. Multi-currency support is on our roadmap.
EN,
        'answer_ar' => <<<'AR'
جيميفيدا معمولة للجيمات في مصر، ولوحة التحكم بتشتغل في أي مكان في مصر. الأسعار والدفع بالجنيه المصري.

دليل الجيمات على gymivida.com بيكبر في كل مصر، فعدد المشتركين اللي هيوصلوك منه بيعتمد على منطقتك. ولو انضميت بدري، الجيم بتاعك هيبقى من أوائل الجيمات في مدينتك.

لو الجيم بتاعك برا مصر، تواصل معانا قبل ما تسجل. ودعم أكتر من عملة موجود في خطتنا الجاية.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 17,
        'question_en' => 'Does Gymivida work in Arabic and English?',
        'question_ar' => 'هل جيميفيدا بتشتغل بالعربي والإنجليزي؟',
        'answer_en' => <<<'EN'
Yes. The dashboard and your gym's pages on gymivida.com work in Arabic (right to left) and English. You can enter your gym's name, address and policies in both languages.
EN,
        'answer_ar' => <<<'AR'
أيوه. لوحة التحكم وصفحات الجيم بتاعك على gymivida.com بتشتغل بالعربي (من اليمين للشمال) والإنجليزي. وتقدر تكتب اسم الجيم والعنوان والسياسات باللغتين.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 18,
        'question_en' => "Who owns my gym's data, and is it safe?",
        'question_ar' => 'مين يملك بيانات الجيم بتاعي، وهل هي في أمان؟',
        'answer_en' => <<<'EN'
Your gym owns the data you and your staff enter. We process it only to run the service for you, and we don't sell it or use it for advertising.

We protect it with encrypted connections (HTTPS), role-based permissions for your staff, limited access on our side, and regular backups.

Full details are in our Privacy Policy and Data Processing Agreement.
EN,
        'answer_ar' => <<<'AR'
الجيم بتاعك هو اللي يملك البيانات اللي إنت وموظفينك بتدخلوها. إحنا بنستخدمها بس عشان نشغل الخدمة ليك، ومش بنبيعها ولا بنستخدمها في الإعلانات.

وبنحميها باتصال مشفر (HTTPS)، وصلاحيات لموظفينك حسب دور كل واحد، ووصول محدود من ناحيتنا، ونسخ احتياطية منتظمة.

التفاصيل كاملة في سياسة الخصوصية واتفاقية معالجة البيانات.
AR,
    ],
    [
        'match' => ['Can I cancel my subscription at any time?'],
        'kind' => 'static',
        'sort_order' => 19,
        'question_en' => 'Can I cancel at any time?',
        'question_ar' => 'هل أقدر ألغي الاشتراك في أي وقت؟',
        'answer_en' => <<<'EN'
Yes. The gym owner can cancel from the dashboard at any time; only the owner account has this option. You can also email info@gymivida.com from the owner's email address.

• You keep full access until the end of the period you've paid for, and you won't be charged again.
• Before cancellation, we send you a complete export of all your gym's data in Excel.
• After your subscription ends, your gym data is deleted or anonymised. Invoices are kept as Egyptian tax law requires.
EN,
        'answer_ar' => <<<'AR'
أيوه. مالك الجيم يقدر يلغي من لوحة التحكم في أي وقت، والاختيار ده متاح لحساب المالك بس. وتقدر كمان تبعت إيميل على info@gymivida.com من إيميل المالك.

• بتفضل تستخدم النظام بالكامل لحد نهاية الفترة اللي دفعتها، ومش هيتسحب منك فلوس تاني.
• قبل الإلغاء، بنبعتلك نسخة كاملة من كل بيانات الجيم في ملف Excel.
• بعد ما الاشتراك ينتهي، بيانات الجيم بتتمسح أو بتتشال منها أي معلومة تعرف الأشخاص. والفواتير بتتحفظ حسب قانون الضرائب المصري.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 20,
        'question_en' => 'Can I get a refund?',
        'question_ar' => 'هل أقدر أسترد فلوسي؟',
        'answer_en' => <<<'EN'
Subscription payments are non-refundable once processed, and we don't refund unused time, partial periods or downgrades.

We do refund duplicate charges, confirmed billing errors, and anything the law requires. Email info@gymivida.com with your gym name and the payment details. Approved refunds go back to the original payment method, normally within 7–14 business days.

Refunds to your own members follow the policies you set for your gym.
EN,
        'answer_ar' => <<<'AR'
مدفوعات الاشتراك مش بتترد بعد ما تتم، ومفيش استرداد عن مدة مستخدمتهاش أو جزء من فترة أو لو نزلت لباقة أصغر.

لكن بنرد الفلوس في حالة الدفع المكرر، أو خطأ في الفاتورة اتأكدنا منه، أو لو القانون بيطلب كده. ابعت إيميل على info@gymivida.com فيه اسم الجيم وتفاصيل الدفع. الاسترداد اللي بيتوافق عليه بيرجع لنفس وسيلة الدفع، عادة خلال 7–14 يوم عمل.

استرداد فلوس مشتركينك بيمشي حسب السياسات اللي إنت بتحددها للجيم.
AR,
    ],
    [
        'match' => [],
        'kind' => 'static',
        'sort_order' => 21,
        'question_en' => 'How do I contact the Gymivida team?',
        'question_ar' => 'إزاي أتواصل مع فريق جيميفيدا؟',
        'answer_en' => <<<'EN'
Email info@gymivida.com, call +20 102 788 5933, or use the contact form on this site. Our office is in Nasr City, Cairo, Egypt.
EN,
        'answer_ar' => <<<'AR'
ابعت إيميل على info@gymivida.com، أو اتصل على ⁦+20 102 788 5933⁩، أو استخدم نموذج التواصل في الموقع. مكتبنا في مدينة نصر، القاهرة، مصر.
AR,
    ],
];
