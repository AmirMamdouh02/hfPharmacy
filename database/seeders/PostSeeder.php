<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

/**
 * مقالات تجريبية للمدونة (نصايح عامة). راجعها أو عدّلها من لوحة التحكم قبل الإطلاق.
 */
class PostSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'slug' => 'store-medicines-at-home',
                'category' => 'medicines',
                'days' => 2,
                'title_ar' => 'إزاي تحفظ أدويتك صح في البيت',
                'title_en' => 'How to store your medicines properly at home',
                'excerpt_ar' => 'الحرارة والرطوبة بيأثروا على فعالية الدوا. اعرف المكان الصح وإمتى ترمي الدوا القديم.',
                'excerpt_en' => 'Heat and humidity affect how well medicines work. Learn where to keep them and when to throw them away.',
                'body_ar' => "طريقة حفظ الدوا بتفرق في فعاليته وأمانه. أغلب الأدوية محتاجة مكان **ناشف وبارد بعيد عن الشمس**.\n\n## فين تحط الأدوية؟\n\n- دولاب في أوضة النوم أو الصالة أحسن من الحمام والمطبخ، لأن البخار والحرارة بيبوّظوا الدوا أسرع.\n- خلي الدوا في **علبته الأصلية** ومعاه النشرة، علشان تعرف تاريخ الصلاحية والجرعة.\n- التلاجة بس للأدوية اللي مكتوب على علبتها إنها تتحفظ في التلاجة، زي بعض أنواع الإنسولين والقطرات.\n\n## خلي بالك من الأطفال\n\nحط الأدوية في مكان عالي أو مقفول بعيد عن إيد الأطفال، حتى الفيتامينات والمسكنات.\n\n## إمتى ترمي الدوا؟\n\n- لو تاريخ الصلاحية خلص.\n- لو الشكل أو اللون أو الريحة اتغيروا.\n- الشراب والقطرات بعد فتحها ليها مدة محددة مكتوبة في النشرة.\n\n> لو مش متأكد إن دوا عندك لسه صالح، اسأل الصيدلي قبل ما تستخدمه.",
                'body_en' => "How you store a medicine affects how well and how safely it works. Most medicines need a **cool, dry place away from sunlight**.\n\n## Where to keep them\n\n- A cupboard in the bedroom or living room is better than the bathroom or kitchen, where steam and heat spoil medicines faster.\n- Keep medicines in their **original packaging** with the leaflet, so you always know the expiry date and dose.\n- Use the fridge only for medicines whose label says so, such as some insulins and eye drops.\n\n## Keep them away from children\n\nStore all medicines, including vitamins and painkillers, up high or locked away.\n\n## When to throw a medicine away\n\n- When it has expired.\n- If its look, colour or smell has changed.\n- Syrups and drops have a limited life after opening, stated in the leaflet.\n\n> Not sure a medicine is still good? Ask your pharmacist before using it.",
            ],
            [
                'slug' => 'read-medicine-box-and-leaflet',
                'category' => 'tips',
                'days' => 5,
                'title_ar' => 'إزاي تقرا علبة الدوا والنشرة الداخلية',
                'title_en' => 'How to read a medicine box and leaflet',
                'excerpt_ar' => 'المادة الفعالة، التركيز، تاريخ الصلاحية والتحذيرات: كل اللي محتاج تبص عليه قبل ما تاخد أي دوا.',
                'excerpt_en' => 'Active ingredient, strength, expiry and warnings: what to check before taking any medicine.',
                'body_ar' => "قبل ما تاخد أي دوا، دقيقتين قراية ممكن يوفروا عليك مشاكل كتير.\n\n## المادة الفعالة\n\nده اسم المادة اللي بتعالج، وممكن تلاقيها في أكتر من دوا باسم تجاري مختلف. **ما تاخدش دوايين فيهم نفس المادة الفعالة** في نفس الوقت من غير ما تسأل.\n\n## التركيز والشكل\n\nزي 500 مجم أو 1000 مجم، وأقراص أو شراب أو كبسولات. اتأكد إنه نفس اللي الدكتور كتبه.\n\n## الجرعة والمواعيد\n\nالنشرة بتوضح الجرعة المعتادة، بس **جرعة الدكتور أو الصيدلي ليك هي اللي تمشي عليها**.\n\n## التحذيرات\n\nدوّر على: الحمل والرضاعة، السواقة، الكحول، وأمراض زي الكبد والكلى.\n\n## تاريخ الصلاحية وطريقة الحفظ\n\nمكتوبين على العلبة. الدوا المنتهي ما تستخدمهوش.\n\n> لو فيه حاجة مش واضحة، ابعت سؤالك لصيدلي من صفحة الاستشارات.",
                'body_en' => "Before taking any medicine, two minutes of reading can save you a lot of trouble.\n\n## Active ingredient\n\nThis is the substance that does the work, and it can appear in several brands. **Don't take two medicines with the same active ingredient** at the same time without asking.\n\n## Strength and form\n\nFor example 500 mg or 1000 mg, tablets, syrup or capsules. Make sure it matches what your doctor prescribed.\n\n## Dose and timing\n\nThe leaflet shows the usual dose, but **follow the dose your doctor or pharmacist gave you**.\n\n## Warnings\n\nLook for: pregnancy and breastfeeding, driving, alcohol, and conditions such as liver or kidney disease.\n\n## Expiry and storage\n\nBoth are printed on the box. Never use an expired medicine.\n\n> If anything is unclear, send your question to a pharmacist from the consultations page.",
            ],
            [
                'slug' => 'cold-season-tips',
                'category' => 'medicines',
                'days' => 9,
                'title_ar' => 'دور البرد: تعمل إيه، وإمتى تروح للدكتور',
                'title_en' => 'Catching a cold: what to do and when to see a doctor',
                'excerpt_ar' => 'أغلب نزلات البرد بتخف لوحدها خلال أيام. اعرف إزاي ترتاح، وليه المضاد الحيوي مش الحل.',
                'excerpt_en' => 'Most colds clear up on their own within days. Learn how to feel better and why antibiotics are not the answer.',
                'body_ar' => "نزلات البرد سببها فيروسات، وأغلبها بيخف لوحده خلال أسبوع تقريبًا.\n\n## يساعدك ترتاح\n\n- راحة كفاية وسوايل كتير (مية، شوربة، مشروبات دافية).\n- الغرغرة بمية دافية وملح ممكن تريّح الزور.\n- أدوية البرد بتخفف الأعراض بس، فاسأل الصيدلي يختارلك المناسب، خصوصًا لو عندك ضغط أو سكر أو بتاخد أدوية تانية.\n\n## المضاد الحيوي؟\n\n**المضاد الحيوي ما بيعالجش الفيروسات**، واستخدامه من غير داعي بيعمل مقاومة ويعرّضك لأعراض جانبية. ما تاخدوش غير بروشتة.\n\n## إمتى تروح للدكتور؟\n\n- صعوبة في التنفس أو ألم في الصدر.\n- حرارة عالية مستمرة أكتر من 3 أيام.\n- الأعراض بتتحسن وبعدين ترجع أسوأ.\n- الأطفال الرضع، وكبار السن، والحوامل، واللي عندهم أمراض مزمنة: استشيروا بدري.\n\n> في الحالات الطارئة كلم الإسعاف 123.",
                'body_en' => "Colds are caused by viruses, and most clear up on their own in about a week.\n\n## What helps\n\n- Plenty of rest and fluids (water, soup, warm drinks).\n- Gargling with warm salt water can soothe a sore throat.\n- Cold remedies only ease symptoms, so ask your pharmacist to pick one for you, especially if you have high blood pressure or diabetes or take other medicines.\n\n## Antibiotics?\n\n**Antibiotics do not treat viruses**, and taking them unnecessarily builds resistance and causes side effects. Take them only with a prescription.\n\n## When to see a doctor\n\n- Difficulty breathing or chest pain.\n- A high fever lasting more than 3 days.\n- Symptoms improve and then get worse again.\n- Infants, older adults, pregnant women and people with chronic conditions should seek advice early.\n\n> In an emergency, call the ambulance on 123.",
            ],
            [
                'slug' => 'choosing-and-using-sunscreen',
                'category' => 'skincare',
                'days' => 14,
                'title_ar' => 'واقي الشمس: تختاره إزاي وتستخدمه صح',
                'title_en' => 'Sunscreen: how to choose and use it right',
                'excerpt_ar' => 'SPF كام؟ وقد إيه؟ وكل قد إيه تجدده؟ إجابات بسيطة علشان تحمي بشرتك.',
                'excerpt_en' => 'Which SPF, how much, and how often to reapply? Simple answers to protect your skin.',
                'body_ar' => "شمس مصر قوية معظم السنة، وواقي الشمس بيحمي من الحروق والتصبغات وعلامات التقدم في السن.\n\n## تختار إيه؟\n\n- **SPF 30 أو أكتر** للاستخدام اليومي.\n- مكتوب عليه **Broad spectrum** يعني بيحمي من UVA و UVB.\n- للبشرة الدهنية جرّب الجل أو الفلويد، وللحساسة الأنواع المعدنية (Zinc oxide / Titanium dioxide).\n\n## تستخدمه إزاي؟\n\n- حطه قبل الخروج بربع ساعة.\n- كمية كفاية: حوالي ملعقة صغيرة للوش والرقبة.\n- **جدده كل ساعتين** وبعد العوم أو العرق الكتير.\n\n## خلي بالك\n\nالواقي جزء من الحماية بس: النضارة، والبرنيطة، والضل وقت الضهر مهمين برضه.\n\n> مش عارف تختار المناسب لبشرتك؟ صيادلتنا يقدروا يساعدوك.",
                'body_en' => "Egypt's sun is strong most of the year, and sunscreen protects against burns, dark spots and signs of ageing.\n\n## What to choose\n\n- **SPF 30 or higher** for daily use.\n- Labelled **broad spectrum**, meaning it protects against UVA and UVB.\n- Oily skin: try gels or fluids. Sensitive skin: mineral types (zinc oxide / titanium dioxide).\n\n## How to use it\n\n- Apply 15 minutes before going out.\n- Use enough: about a teaspoon for face and neck.\n- **Reapply every two hours** and after swimming or heavy sweating.\n\n## Remember\n\nSunscreen is only part of protection: sunglasses, a hat and shade at midday matter too.\n\n> Not sure which suits your skin? Our pharmacists can help.",
            ],
        ];

        foreach ($posts as $p) {
            $days = $p['days'];
            unset($p['days']);
            Post::updateOrCreate(['slug' => $p['slug']], $p + [
                'is_published' => true,
                'published_at' => now()->subDays($days)->setTime(10, 0),
            ]);
        }
    }
}
