<?php

namespace Database\Seeders;

use App\Models\HealthConcern;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * الدليل حسب المشكلة: محتوى مبدئي عام (مش بديل عن الدكتور).
 * لازم صيدلي يراجعه ويعدّله من لوحة التحكم قبل الإطلاق.
 * ينفع يتشغل أكتر من مرة (بيحدّث بالـ slug).
 */
class HealthConcernSeeder extends Seeder
{
    public function run(): void
    {
        $concerns = [
            [
                'slug' => 'cold-flu', 'icon' => 'bi-thermometer-half', 'post_category' => 'medicines',
                'products' => ['congestal', 'mucosolvan-syrup', 'otrivin-spray', 'panadol-extra', 'omron-digital-thermometer'],
                'name_ar' => 'البرد والإنفلونزا', 'name_en' => 'Cold & flu',
                'summary_ar' => 'رشح وزور وكحة وسخونية؟ اعرف تريّح نفسك إزاي، والمنتجات اللي بتخفف الأعراض، وإمتى لازم تروح للدكتور.',
                'summary_en' => 'Runny nose, sore throat, cough or fever? How to feel better, products that ease symptoms, and when to see a doctor.',
                'body_ar' => "البرد والإنفلونزا سببهم فيروسات، وأغلب الحالات بتخف لوحدها خلال أسبوع لعشر أيام.\n\n## أعراض شائعة\n\n- رشح أو انسداد في الأنف وعطس.\n- التهاب في الزور وكحة.\n- سخونية وتكسير في الجسم (أكتر في الإنفلونزا).\n\n## يساعدك إيه؟\n\n- راحة كفاية وسوايل دافية كتير.\n- خافض حرارة ومسكن زي الباراسيتامول بالجرعة المكتوبة.\n- بخاخ الأنف المزيل للاحتقان **ما يتستخدمش أكتر من 3 إلى 5 أيام** علشان الاحتقان ما يرجعش أسوأ.\n- شراب الكحة حسب نوعها (ناشفة ولا ببلغم)، واسأل الصيدلي يختارلك.\n\n> **المضاد الحيوي ما بيعالجش الفيروسات**، ما تاخدوش غير بروشتة.\n\n## إمتى تروح للدكتور؟\n\n- ضيق في النفس أو ألم في الصدر.\n- سخونية عالية أكتر من 3 أيام.\n- الأعراض بتتحسن وبعدين ترجع أسوأ.\n- الأطفال الصغيرين، وكبار السن، والحوامل، ومرضى الضغط والسكر: استشيروا قبل أي دوا برد.",
                'body_en' => "Colds and flu are caused by viruses, and most cases clear up on their own within 7 to 10 days.\n\n## Common symptoms\n\n- Runny or blocked nose and sneezing.\n- Sore throat and cough.\n- Fever and body aches (more typical of flu).\n\n## What helps\n\n- Plenty of rest and warm fluids.\n- A fever reducer and painkiller such as paracetamol at the labelled dose.\n- Decongestant nasal sprays **should not be used for more than 3 to 5 days**, or congestion can come back worse.\n- Cough syrup depends on the type of cough (dry or chesty), so ask the pharmacist to pick one.\n\n> **Antibiotics do not treat viruses.** Take them only with a prescription.\n\n## When to see a doctor\n\n- Shortness of breath or chest pain.\n- High fever lasting more than 3 days.\n- Symptoms improve, then get worse again.\n- Young children, older adults, pregnant women and people with high blood pressure or diabetes: ask before taking any cold remedy.",
            ],
            [
                'slug' => 'headache-fever', 'icon' => 'bi-emoji-dizzy', 'post_category' => 'medicines',
                'products' => ['panadol-advance', 'panadol-extra', 'ketofan', 'omron-digital-thermometer'],
                'name_ar' => 'الصداع والسخونية', 'name_en' => 'Headache & fever',
                'summary_ar' => 'صداع عادي ولا سخونية؟ الفرق بين المسكنات، والجرعة الآمنة، والعلامات اللي محتاجة دكتور فورًا.',
                'summary_en' => 'Everyday headache or fever? The difference between painkillers, safe doses, and the signs that need a doctor right away.',
                'body_ar' => "أغلب الصداع سببه إرهاق أو قلة نوم أو قلة شرب مية أو توتر، والسخونية غالبًا علامة إن الجسم بيقاوم عدوى.\n\n## يساعدك إيه؟\n\n- اشرب مية كفاية وارتاح في مكان هادي.\n- **الباراسيتامول** اختيار آمن لأغلب الناس، بشرط ما تزودش عن الجرعة اليومية المكتوبة.\n- المسكنات المضادة للالتهاب (زي الإيبوبروفين والكيتوبروفين) تتاخد بعد الأكل، ومش مناسبة لمرضى المعدة أو الكلى أو الحوامل من غير استشارة.\n- قيس الحرارة بترمومتر علشان تعرف الأرقام بدل التخمين.\n\n> خلي بالك إن أدوية برد كتير فيها باراسيتامول، فما تجمعش بينهم وبين بنادول من غير ما تسأل.\n\n## إمتى تروح للدكتور فورًا؟\n\n- صداع مفاجئ وشديد جدًا، أو مع تيبس في الرقبة أو ترجيع أو زغللة.\n- سخونية فوق 39.5 أو مستمرة أكتر من 3 أيام.\n- طفل أقل من 3 شهور حرارته 38 أو أكتر.",
                'body_en' => "Most headaches come from tiredness, lack of sleep, not drinking enough water or stress, and fever is usually a sign the body is fighting an infection.\n\n## What helps\n\n- Drink enough water and rest somewhere quiet.\n- **Paracetamol** is a safe choice for most people, as long as you stay within the daily dose on the label.\n- Anti-inflammatory painkillers (such as ibuprofen and ketoprofen) are taken after food and are not suitable for people with stomach or kidney problems, or in pregnancy, without advice.\n- Measure your temperature with a thermometer rather than guessing.\n\n> Many cold remedies already contain paracetamol, so don't combine them with Panadol without asking.\n\n## See a doctor right away if\n\n- A sudden, very severe headache, or one with a stiff neck, vomiting or blurred vision.\n- Fever above 39.5°C or lasting more than 3 days.\n- A baby under 3 months with a temperature of 38°C or more.",
            ],
            [
                'slug' => 'heartburn-digestion', 'icon' => 'bi-egg-fried', 'post_category' => 'medicines',
                'products' => ['gaviscon', 'antinal'],
                'name_ar' => 'الحموضة ومشاكل الهضم', 'name_en' => 'Heartburn & digestion',
                'summary_ar' => 'حرقان في المعدة أو انتفاخ أو إسهال؟ نصايح بسيطة في الأكل، ومنتجات بتريّح بسرعة، وإمتى الموضوع محتاج كشف.',
                'summary_en' => 'Heartburn, bloating or diarrhoea? Simple eating tips, products that bring quick relief, and when it needs a check-up.',
                'body_ar' => "الحموضة وعسر الهضم بيزيدوا مع الأكل التقيل والحار والسهر والتوتر.\n\n## نصايح تفرق\n\n- قسّم الأكل لوجبات صغيرة، وما تنامش قبل ما يعدي ساعتين على آخر أكلة.\n- قلل المقلي والحار والقهوة والمشروبات الغازية.\n- ارفع راسك شوية وإنت نايم لو الحموضة بتيجي بالليل.\n\n## منتجات بتساعد\n\n- **مضادات الحموضة** (زي الألجينات) بتعمل طبقة بتمنع الحمض يطلع للمريء وبتريّح بسرعة.\n- في الإسهال أهم حاجة **تعويض السوايل والأملاح**، ومطهر معوي لو الصيدلي شايفه مناسب.\n\n## إمتى تروح للدكتور؟\n\n- ألم شديد في البطن، أو ترجيع دم، أو براز أسود.\n- صعوبة في البلع أو نزول في الوزن من غير سبب.\n- إسهال مع جفاف (عطش شديد، بول قليل) خصوصًا عند الأطفال وكبار السن.\n- حموضة بتتكرر أكتر من مرتين في الأسبوع لأسابيع.",
                'body_en' => "Heartburn and indigestion get worse with heavy or spicy food, late nights and stress.\n\n## Tips that make a difference\n\n- Eat smaller meals, and wait two hours after eating before lying down.\n- Cut down on fried and spicy food, coffee and fizzy drinks.\n- Raise your head a little in bed if heartburn comes at night.\n\n## Products that help\n\n- **Antacids** (such as alginates) form a layer that stops acid rising and bring quick relief.\n- With diarrhoea, the most important thing is **replacing fluids and salts**, plus an intestinal antiseptic if the pharmacist thinks it fits.\n\n## When to see a doctor\n\n- Severe stomach pain, vomiting blood, or black stools.\n- Difficulty swallowing or unexplained weight loss.\n- Diarrhoea with dehydration (strong thirst, little urine), especially in children and older adults.\n- Heartburn more than twice a week for several weeks.",
            ],
            [
                'slug' => 'oily-acne-skin', 'icon' => 'bi-droplet-half', 'post_category' => 'skincare',
                'products' => ['la-roche-posay-effaclar-gel', 'vichy-mineral-89', 'anthelios-spf50'],
                'name_ar' => 'البشرة الدهنية وحب الشباب', 'name_en' => 'Oily & acne-prone skin',
                'summary_ar' => 'لمعة وحبوب ومسام واسعة؟ روتين بسيط من 3 خطوات، والغلطات اللي بتزوّد الحبوب.',
                'summary_en' => 'Shine, spots and enlarged pores? A simple 3-step routine, and the mistakes that make breakouts worse.',
                'body_ar' => "البشرة الدهنية بتفرز زيوت أكتر، وده ممكن يسد المسام ويطلّع حبوب.\n\n## روتين بسيط\n\n1. **غسول مخصص للبشرة الدهنية** مرتين في اليوم، مش أكتر.\n2. **مرطب خفيف** (جل أو سيرم) حتى لو بشرتك دهنية، علشان الجفاف بيخليها تفرز زيوت أكتر.\n3. **واقي شمس** خفيف مكتوب عليه Non-comedogenic.\n\n## غلطات بتزوّد الحبوب\n\n- عصر الحبوب: بيسيب آثار وبيزوّد الالتهاب.\n- الفرك الجامد والتقشير كل يوم.\n- تغيير المنتجات كل أسبوع: أي روتين محتاج 6 إلى 8 أسابيع علشان يبان مفعوله.\n\n## إمتى تروح لدكتور جلدية؟\n\n- حبوب كبيرة ومؤلمة تحت الجلد.\n- حبوب بتسيب ندبات أو تصبغات.\n- مفيش تحسن بعد شهرين من روتين منتظم.",
                'body_en' => "Oily skin produces more sebum, which can clog pores and cause spots.\n\n## A simple routine\n\n1. **A cleanser made for oily skin**, twice a day, no more.\n2. **A light moisturiser** (gel or serum) even if your skin is oily, because dryness makes it produce more oil.\n3. **A light sunscreen** labelled non-comedogenic.\n\n## Mistakes that make breakouts worse\n\n- Squeezing spots: it leaves marks and increases inflammation.\n- Hard scrubbing and exfoliating every day.\n- Changing products every week: any routine needs 6 to 8 weeks to show results.\n\n## When to see a dermatologist\n\n- Large, painful spots under the skin.\n- Spots that leave scars or dark marks.\n- No improvement after two months of a regular routine.",
            ],
            [
                'slug' => 'dry-skin', 'icon' => 'bi-droplet', 'post_category' => 'skincare',
                'products' => ['cerave-hydrating-cleanser', 'cerave-moisturizing-cream', 'vichy-mineral-89'],
                'name_ar' => 'البشرة الجافة والحساسة', 'name_en' => 'Dry & sensitive skin',
                'summary_ar' => 'شد وتقشير وهرش؟ إزاي ترجّع الترطيب لبشرتك وتختار منتجات لطيفة عليها.',
                'summary_en' => 'Tightness, flaking or itching? How to bring moisture back and choose products that are gentle on your skin.',
                'body_ar' => "البشرة الجافة بتفقد المية بسرعة لأن الطبقة الحامية بتاعتها ضعيفة، وده بيزيد في الشتا ومع المية السخنة.\n\n## يساعدك إيه؟\n\n- **غسول كريمي من غير صابون** ومية فاترة مش سخنة.\n- مرطب فيه **سيراميد أو هيالورونيك أسيد أو جلسرين**، يتحط والبشرة لسه رطبة بعد الغسيل.\n- قلل المنتجات اللي فيها كحول أو عطور قوية.\n- اشرب مية كفاية، وجرب جهاز ترطيب في الأوضة لو الجو ناشف.\n\n## إمتى تروح لدكتور جلدية؟\n\n- هرش شديد بيمنعك من النوم.\n- احمرار أو تشققات بتنزل دم أو التهاب.\n- بقع جافة متقشرة ما بتتحسنش مع الترطيب (ممكن تكون إكزيما أو صدفية).",
                'body_en' => "Dry skin loses water quickly because its protective barrier is weak, and this gets worse in winter and with hot water.\n\n## What helps\n\n- **A soap-free cream cleanser** and lukewarm, not hot, water.\n- A moisturiser with **ceramides, hyaluronic acid or glycerin**, applied while skin is still damp after washing.\n- Cut down on products with alcohol or strong fragrance.\n- Drink enough water, and try a room humidifier if the air is dry.\n\n## When to see a dermatologist\n\n- Itching bad enough to stop you sleeping.\n- Redness, or cracks that bleed or get infected.\n- Dry, scaly patches that don't improve with moisturising (it may be eczema or psoriasis).",
            ],
            [
                'slug' => 'sun-protection', 'icon' => 'bi-sun', 'post_category' => 'skincare',
                'products' => ['anthelios-spf50', 'vichy-capital-soleil-spf50'],
                'name_ar' => 'الحماية من الشمس', 'name_en' => 'Sun protection',
                'summary_ar' => 'شمس مصر قوية طول السنة. تختار واقي الشمس إزاي، وتحطه قد إيه، وتعمل إيه لو اتحرقت.',
                'summary_en' => "Egypt's sun is strong all year. How to choose sunscreen, how much to apply, and what to do if you get burnt.",
                'body_ar' => "الشمس بتسبب حروق وتصبغات وتجاعيد بدري، والحماية اليومية بتفرق جدًا على المدى الطويل.\n\n## تختار إيه؟\n\n- **SPF 30 أو أكتر** ومكتوب عليه Broad spectrum.\n- البشرة الدهنية: فلويد أو جل. الحساسة: واقي معدني (Zinc oxide).\n\n## تحطه إزاي؟\n\n- ربع ساعة قبل الخروج، وكمية حوالي ملعقة صغيرة للوش والرقبة.\n- **جدده كل ساعتين** وبعد العوم أو العرق.\n\n## لو اتحرقت\n\n- كمادات مية باردة (مش تلج) وجل ألوفيرا أو كريم مهدئ.\n- اشرب مية كتير وابعد عن الشمس لحد ما الجلد يهدى.\n\n## إمتى تروح للدكتور؟\n\n- فقاقيع كبيرة أو حرق في مساحة كبيرة.\n- سخونية أو قشعريرة أو دوخة بعد التعرض للشمس.\n- شامة بتكبر أو بيتغير لونها أو شكلها.",
                'body_en' => "The sun causes burns, dark spots and early wrinkles, and daily protection makes a big difference over time.\n\n## What to choose\n\n- **SPF 30 or higher**, labelled broad spectrum.\n- Oily skin: a fluid or gel. Sensitive skin: a mineral sunscreen (zinc oxide).\n\n## How to apply it\n\n- 15 minutes before going out, about a teaspoon for face and neck.\n- **Reapply every two hours** and after swimming or sweating.\n\n## If you get burnt\n\n- Cool (not ice-cold) compresses, and aloe vera gel or a soothing cream.\n- Drink plenty of water and stay out of the sun until the skin settles.\n\n## When to see a doctor\n\n- Large blisters, or a burn over a large area.\n- Fever, chills or dizziness after sun exposure.\n- A mole that grows or changes colour or shape.",
            ],
            [
                'slug' => 'baby-care', 'icon' => 'bi-balloon-heart', 'post_category' => 'mother_baby',
                'products' => ['pampers-premium-care-size-4', 'pampers-baby-dry-size-3', 'nan-optipro-1', 'nan-optipro-2', 'omron-digital-thermometer'],
                'name_ar' => 'رعاية البيبي', 'name_en' => 'Baby care',
                'summary_ar' => 'التسلخات، اختيار اللبن والحفاضة، وقياس حرارة البيبي صح. وإمتى تكلمي دكتور الأطفال.',
                'summary_en' => "Nappy rash, choosing formula and nappies, and taking baby's temperature properly. Plus when to call the paediatrician.",
                'body_ar' => "السنة الأولى مليانة أسئلة، ودي أهم الحاجات اليومية.\n\n## التسلخات\n\n- غيّري الحفاضة أول ما تتبل، وسيبي الجلد ينشف كويس قبل الجديدة.\n- كريم حماية فيه **زنك** في كل تغيير.\n- اختاري **المقاس المناسب للوزن**، لأن الحفاضة الضيقة بتحتك والواسعة بتسرّب.\n\n## الرضاعة\n\n- الرضاعة الطبيعية هي الأفضل لو متاحة.\n- لو هتستخدمي لبن صناعي: اختاري **المرحلة المناسبة للسن** (1 من الولادة لـ 6 شهور، 2 من 6 لـ 12 شهر) والتزمي بالمقادير المكتوبة بالظبط.\n\n## الحرارة\n\nاستخدمي ترمومتر ديجيتال، والحرارة 38 أو أكتر تعتبر سخونية.\n\n## كلمي دكتور الأطفال فورًا لو\n\n- البيبي أقل من 3 شهور وحرارته 38 أو أكتر.\n- رافض الرضاعة، أو بيرجّع كتير، أو الحفاضات ناشفة أكتر من 6 ساعات.\n- نهجان أو تغيّر في اللون أو نوم زيادة عن العادي ومش عارفة تصحّيه.",
                'body_en' => "The first year is full of questions. Here are the everyday essentials.\n\n## Nappy rash\n\n- Change the nappy as soon as it's wet, and let the skin dry well before the next one.\n- Use a barrier cream with **zinc** at every change.\n- Pick **the right size for baby's weight**: too tight rubs, too loose leaks.\n\n## Feeding\n\n- Breastfeeding is best when possible.\n- If you use formula, choose **the right stage for baby's age** (stage 1 from birth to 6 months, stage 2 from 6 to 12 months) and follow the measurements exactly.\n\n## Temperature\n\nUse a digital thermometer. A temperature of 38°C or more counts as a fever.\n\n## Call the paediatrician right away if\n\n- Baby is under 3 months with a temperature of 38°C or more.\n- Baby refuses feeds, vomits a lot, or nappies stay dry for more than 6 hours.\n- Fast breathing, a change in colour, or unusual sleepiness and you can't wake them easily.",
            ],
            [
                'slug' => 'immunity-fatigue', 'icon' => 'bi-shield-plus', 'post_category' => 'nutrition',
                'products' => ['vitamin-d3-5000-iu', 'centrum-multivitamin', 'omega-3-plus', 'feroglobin'],
                'name_ar' => 'المناعة والإرهاق', 'name_en' => 'Immunity & tiredness',
                'summary_ar' => 'تعبان على طول وبتاخد دور برد ورا التاني؟ أسباب شائعة، وإمتى الفيتامينات تفيد فعلًا.',
                'summary_en' => 'Always tired and catching one cold after another? Common causes, and when vitamins actually help.',
                'body_ar' => "الإرهاق المستمر ليه أسباب كتير، أشهرها قلة النوم والتوتر ونقص الحديد أو فيتامين د.\n\n## الأساسيات الأول\n\n- نوم 7 إلى 8 ساعات.\n- أكل متنوع فيه خضار وفاكهة وبروتين.\n- حركة أو مشي نص ساعة أغلب أيام الأسبوع.\n\n## الفيتامينات تفيد إمتى؟\n\n- **فيتامين د**: نقصه منتشر في مصر رغم الشمس، والأفضل تعمل تحليل قبل الجرعات العالية.\n- **الحديد**: مهم لو عندك أنيميا، خصوصًا الستات والحوامل. يتاخد على معدة فاضية مع عصير برتقال، وبعيد عن الشاي.\n- **أوميجا 3** والملتي فيتامين: مكملات لو أكلك مش متنوع.\n\n> المكملات مش بديل عن الأكل الصحي، والجرعات العالية ممكن تضر. اسأل الصيدلي لو بتاخد أدوية تانية.\n\n## إمتى تعمل تحاليل أو تروح للدكتور؟\n\n- إرهاق أكتر من أسبوعين من غير سبب واضح.\n- نهجان مع أي مجهود، أو دوخة، أو شحوب.\n- عطش وتبول كتير، أو نزول في الوزن.",
                'body_en' => "Ongoing tiredness has many causes, the most common being poor sleep, stress, and low iron or vitamin D.\n\n## Basics first\n\n- 7 to 8 hours of sleep.\n- Varied meals with vegetables, fruit and protein.\n- Half an hour of activity or walking on most days.\n\n## When vitamins help\n\n- **Vitamin D**: deficiency is common in Egypt despite the sun; get tested before taking high doses.\n- **Iron**: important if you are anaemic, especially for women and in pregnancy. Take it on an empty stomach with orange juice, away from tea.\n- **Omega 3** and multivitamins: supplements if your diet isn't varied.\n\n> Supplements don't replace healthy food, and high doses can be harmful. Ask the pharmacist if you take other medicines.\n\n## When to get tests or see a doctor\n\n- Tiredness for more than two weeks without a clear reason.\n- Breathlessness on any effort, dizziness, or paleness.\n- Strong thirst and frequent urination, or weight loss.",
            ],
            [
                'slug' => 'hair-loss', 'icon' => 'bi-scissors', 'post_category' => 'nutrition',
                'products' => ['feroglobin', 'vitamin-d3-5000-iu', 'centrum-multivitamin'],
                'name_ar' => 'تساقط الشعر', 'name_en' => 'Hair loss',
                'summary_ar' => 'شعرك بيقع أكتر من العادي؟ الأسباب الشائعة، وإزاي تعرف إنه طبيعي، وإيه اللي يساعد.',
                'summary_en' => 'Losing more hair than usual? Common causes, how to tell what is normal, and what helps.',
                'body_ar' => "طبيعي يقع من 50 لـ 100 شعرة في اليوم. لو أكتر من كده لفترة، غالبًا فيه سبب.\n\n## أسباب شائعة\n\n- نقص الحديد أو فيتامين د أو الزنك.\n- ضغط نفسي أو مرض أو ولادة من 2 لـ 3 شهور فاتوا (تساقط مؤقت).\n- رجيم قاسي أو أكل فيه بروتين قليل.\n- مشاكل في الغدة الدرقية أو الهرمونات.\n- الوراثة (خصوصًا عند الرجالة).\n\n## يساعدك إيه؟\n\n- **حلل الأول** (صورة دم، مخزون الحديد، فيتامين د، الغدة) قبل ما تجرب مكملات.\n- أكل فيه بروتين كفاية.\n- قلل الحرارة والصبغات والشد الجامد للشعر.\n- أي علاج محتاج من 3 لـ 6 شهور علشان يبان.\n\n## إمتى تروح لدكتور جلدية؟\n\n- تساقط فجأة في بقع أو صلع في مكان معين.\n- تساقط مع حكة أو قشور أو احمرار في فروة الراس.\n- تساقط مستمر أكتر من 3 شهور.",
                'body_en' => "Losing 50 to 100 hairs a day is normal. More than that over a period usually has a cause.\n\n## Common causes\n\n- Low iron, vitamin D or zinc.\n- Stress, illness or giving birth 2 to 3 months earlier (temporary shedding).\n- Crash diets or too little protein.\n- Thyroid or hormone problems.\n- Genetics (especially in men).\n\n## What helps\n\n- **Get tested first** (blood count, iron stores, vitamin D, thyroid) before trying supplements.\n- Enough protein in your diet.\n- Less heat styling, dyeing and tight hairstyles.\n- Any treatment needs 3 to 6 months to show results.\n\n## When to see a dermatologist\n\n- Sudden loss in patches or bald spots.\n- Hair loss with itching, flaking or redness of the scalp.\n- Shedding that lasts more than 3 months.",
            ],
            [
                'slug' => 'blood-pressure-diabetes', 'icon' => 'bi-activity', 'post_category' => 'chronic',
                'products' => ['omron-m2-bp-monitor', 'contour-plus-glucometer'],
                'name_ar' => 'متابعة الضغط والسكر في البيت', 'name_en' => 'Monitoring blood pressure & sugar at home',
                'summary_ar' => 'القياس المنتظم في البيت بيساعد دكتورك يظبط علاجك. تقيس إزاي صح، والأرقام تعني إيه.',
                'summary_en' => 'Regular home readings help your doctor adjust your treatment. How to measure correctly and what the numbers mean.',
                'body_ar' => "لو عندك ضغط أو سكر، القياس في البيت بيدّي لدكتورك صورة أوضح من قياس العيادة لوحده.\n\n## قياس الضغط صح\n\n- اقعد مرتاح 5 دقايق، ضهرك مسنود ورجلك على الأرض.\n- الكُم على الدراع العريان في مستوى القلب.\n- ما تقيسش بعد قهوة أو سجاير أو مجهود على طول.\n- قيس مرتين بينهم دقيقة، وسجّل الأرقام.\n\n## قياس السكر\n\n- اغسل إيدك ونشفها كويس قبل الشكة.\n- سجّل القراية ومعاها الوقت (صايم ولا بعد الأكل بساعتين).\n- اتأكد إن الشرايط مش منتهية ومتخزنة صح.\n\n> ما تغيرش جرعة أي دوا لوحدك بناءً على قراية واحدة. ودّي السجل لدكتورك.\n\n## إمتى تكلم الدكتور أو الإسعاف فورًا؟\n\n- ضغط 180/120 أو أكتر مع صداع شديد أو ألم في الصدر أو ضعف في ناحية من الجسم.\n- سكر أقل من 70 مع رعشة وعرق ودوخة (كُل حاجة مسكرة فورًا).\n- سكر عالي جدًا مع عطش شديد وترجيع ونهجان.",
                'body_en' => "If you have high blood pressure or diabetes, home readings give your doctor a clearer picture than clinic readings alone.\n\n## Measuring blood pressure correctly\n\n- Sit comfortably for 5 minutes, back supported and feet on the floor.\n- Cuff on the bare upper arm, at heart level.\n- Don't measure straight after coffee, smoking or exercise.\n- Take two readings a minute apart and record them.\n\n## Measuring blood sugar\n\n- Wash and dry your hands well before pricking.\n- Record each reading with the time (fasting, or two hours after a meal).\n- Make sure test strips are in date and stored properly.\n\n> Never change a medicine dose on your own based on a single reading. Take your log to your doctor.\n\n## Call your doctor or an ambulance right away if\n\n- Blood pressure is 180/120 or higher with a severe headache, chest pain or weakness on one side.\n- Blood sugar is below 70 mg/dL with shaking, sweating and dizziness (eat something sugary at once).\n- Very high blood sugar with strong thirst, vomiting and rapid breathing.",
            ],
        ];

        foreach ($concerns as $i => $c) {
            $slugs = $c['products'];
            unset($c['products']);

            $concern = HealthConcern::updateOrCreate(['slug' => $c['slug']], $c + ['sort_order' => $i + 1, 'is_active' => true]);

            $ids = Product::whereIn('slug', $slugs)->pluck('id', 'slug');
            $concern->products()->sync(
                collect($slugs)->filter(fn ($s) => isset($ids[$s]))->values()
                    ->mapWithKeys(fn ($s, $k) => [$ids[$s] => ['sort' => $k]])->all()
            );
        }
    }
}
