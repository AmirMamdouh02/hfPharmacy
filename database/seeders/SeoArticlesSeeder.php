<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

/**
 * 5 مقالات مكتوبة للسيو (كلمات بيدوّر عليها الناس في مصر + لينكات للأقسام والدليل).
 * بيحدّث المقالة لو الـ slug موجود، فينفع يتشغّل أكتر من مرة.
 * معلومات عامة مش بديل عن الدكتور: راجعها مع صيدلي قبل الإطلاق.
 */
class SeoArticlesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->articles() as $i => $a) {
            Post::updateOrCreate(['slug' => $a['slug']], [
                'category' => $a['category'],
                'title_ar' => $a['title_ar'], 'title_en' => $a['title_en'],
                'excerpt_ar' => $a['excerpt_ar'], 'excerpt_en' => $a['excerpt_en'],
                'body_ar' => trim($a['body_ar']), 'body_en' => trim($a['body_en']),
                'is_published' => true,
                'published_at' => Post::where('slug', $a['slug'])->value('published_at') ?? now()->subDays($i)->subHours(2),
            ]);
        }
    }

    private function articles(): array
    {
        return [
            [
                'slug' => 'paracetamol-or-ibuprofen',
                'category' => 'medicines',
                'title_ar' => 'باراسيتامول ولا إيبوبروفين؟ إزاي تختار المسكن المناسب ليك',
                'title_en' => 'Paracetamol or ibuprofen? How to choose the right painkiller',
                'excerpt_ar' => 'الفرق بين الباراسيتامول والإيبوبروفين: إمتى تاخد كل واحد، الجرعة الآمنة للكبار، ومين لازم ياخد باله قبل ما ياخد أي مسكن.',
                'excerpt_en' => 'Paracetamol vs ibuprofen: when to use each one, safe adult doses, and who should be careful before taking a painkiller.',
                'body_ar' => <<<'MD'
الباراسيتامول والإيبوبروفين هما أشهر مسكنين في أي بيت في مصر، وبيتباعوا بأسماء تجارية كتير. الاتنين بيسكّنوا الألم وبينزّلوا الحرارة، بس **طريقة شغلهم مختلفة**، ومش كل واحد فيهم مناسب لكل الناس.

## الباراسيتامول: الاختيار الأول لأغلب الناس

الباراسيتامول (Paracetamol) بيسكّن الألم وبينزّل الحرارة، لكن **ما بيعالجش الالتهاب**.

- مناسب للصداع، ألم الأسنان، آلام البرد، والسخونية.
- خفيف على المعدة، فينفع يتاخد على معدة فاضية.
- غالبًا هو الاختيار الأنسب في الحمل والرضاعة، بأقل جرعة ولأقصر مدة، وبعد سؤال الدكتور.

**الجرعة المعتادة للكبار:** 500 مجم لـ 1000 مجم كل 4 لـ 6 ساعات، و**ما تزيدش عن 4000 مجم (4 جرام) في اليوم**. لو عندك مشكلة في الكبد أو بتشرب كحول، الحد الأقصى أقل، واسأل الدكتور الأول.

> تحذير مهم: الباراسيتامول موجود في أدوية برد كتير. لو بتاخد دوا برد ومسكن في نفس الوقت، بص على **المادة الفعالة** في الاتنين علشان ما تاخدش جرعة زيادة من غير ما تاخد بالك.

## الإيبوبروفين: لما يكون فيه التهاب

الإيبوبروفين (Ibuprofen) من مجموعة مضادات الالتهاب غير الستيرويدية (NSAIDs)، فهو بيسكّن الألم وبينزّل الحرارة **وكمان بيقلل الالتهاب والتورم**.

- مناسب أكتر لآلام الضرس الملتهب، الدورة الشهرية، الشد العضلي، والتواء المفاصل.
- **لازم يتاخد بعد الأكل** علشان ما يتعبش المعدة.
- الجرعة المعتادة للكبار من غير روشتة: 200 لـ 400 مجم كل 6 لـ 8 ساعات، وما تزيدش عن 1200 مجم في اليوم إلا بتعليمات الدكتور.

### مين ما ياخدش إيبوبروفين من غير ما يسأل؟

- اللي عنده قرحة أو نزيف في المعدة، أو حموضة شديدة متكررة.
- مرضى الكلى، والقلب، والضغط العالي اللي مش منتظم.
- اللي بياخد أدوية سيولة زي الوارفارين أو الأسبرين.
- بعض مرضى الربو، لأنه ممكن يزوّد الأزمة عندهم.
- الحوامل، **خصوصًا في النص التاني من الحمل**.

## جدول سريع للمقارنة

| | باراسيتامول | إيبوبروفين |
|---|---|---|
| يسكّن الألم | ✔ | ✔ |
| ينزّل الحرارة | ✔ | ✔ |
| يقلل الالتهاب | ✘ | ✔ |
| على المعدة | خفيف | بعد الأكل |
| في الحمل | غالبًا الأنسب (بعد سؤال الدكتور) | يُتجنّب غالبًا |

## إمتى تروح للدكتور؟

- لو الألم مستمر أكتر من **10 أيام**، أو السخونية أكتر من **3 أيام**.
- لو الألم شديد جدًا أو مفاجئ، أو معاه دوخة أو ضعف أو تنميل.
- لو احتجت مسكن كل يوم لفترة طويلة.

## أسئلة شائعة

### ينفع آخد الباراسيتامول والإيبوبروفين مع بعض؟

ممكن في بعض الحالات وبمسافة بينهم، بس **ده قرار يتاخد مع الدكتور أو الصيدلي** مش لوحدك، علشان الجرعات والمواعيد.

### أيهم أسرع في المفعول؟

الاتنين بيبدأوا يشتغلوا غالبًا خلال 30 لـ 60 دقيقة. الفرق الحقيقي في **نوع الألم** مش السرعة.

### المسكن بيعالج سبب الألم؟

لأ، المسكن بيخفّف العَرَض بس. لو الألم بيرجع على طول، لازم تعرف سببه.

---

تقدر تلاقي المسكنات في قسم [المسكنات](/category/pain-relief)، ولو مش متأكد أنهي مناسب لحالتك [اسأل صيدلي مجانًا](/consultations).

*المعلومات دي عامة وللتوعية، ومش بديل عن استشارة الدكتور أو الصيدلي.*
MD,
                'body_en' => <<<'MD'
Paracetamol and ibuprofen are the two most common painkillers in Egyptian homes, sold under many brand names. Both relieve pain and bring down a fever, but **they work differently**, and neither one suits everyone.

## Paracetamol: the first choice for most people

Paracetamol relieves pain and fever but **does not treat inflammation**.

- Good for headaches, toothache, cold aches and fever.
- Gentle on the stomach, so it can be taken without food.
- Usually the preferred option in pregnancy and breastfeeding, at the lowest dose for the shortest time, after asking your doctor.

**Usual adult dose:** 500–1000 mg every 4–6 hours, and **never more than 4000 mg (4 g) a day**. If you have liver problems or drink alcohol, the limit is lower, so ask your doctor first.

> Important: paracetamol is in many cold and flu remedies. If you take a cold remedy and a painkiller together, check the **active ingredient** in both so you don't overdose by accident.

## Ibuprofen: when there is inflammation

Ibuprofen is a non-steroidal anti-inflammatory drug (NSAID). It relieves pain and fever **and also reduces inflammation and swelling**.

- Better for an inflamed tooth, period pain, muscle strain and sprains.
- **Take it after food** to protect your stomach.
- Usual adult over-the-counter dose: 200–400 mg every 6–8 hours, no more than 1200 mg a day unless your doctor says so.

### Who should ask before taking ibuprofen?

- People with a stomach ulcer, stomach bleeding or severe frequent heartburn.
- People with kidney disease, heart disease or uncontrolled high blood pressure.
- Anyone on blood thinners such as warfarin or aspirin.
- Some people with asthma, as it can trigger attacks.
- Pregnant women, **especially in the second half of pregnancy**.

## Quick comparison

| | Paracetamol | Ibuprofen |
|---|---|---|
| Relieves pain | ✔ | ✔ |
| Lowers fever | ✔ | ✔ |
| Reduces inflammation | ✘ | ✔ |
| Stomach | Gentle | Take after food |
| Pregnancy | Usually preferred (ask your doctor) | Usually avoided |

## When to see a doctor

- Pain lasting more than **10 days**, or fever lasting more than **3 days**.
- Severe or sudden pain, or pain with dizziness, weakness or numbness.
- If you need a painkiller every day for a long time.

## Frequently asked questions

### Can I take paracetamol and ibuprofen together?

Sometimes, spaced apart, but **decide this with your doctor or pharmacist**, not on your own, because of the doses and timing.

### Which one works faster?

Both usually start working within 30–60 minutes. The real difference is the **type of pain**, not the speed.

### Does a painkiller treat the cause?

No, it only eases the symptom. If the pain keeps coming back, find out why.

---

Find painkillers in our [pain relief](/category/pain-relief) section, and if you're not sure which one suits you, [ask a pharmacist for free](/consultations).

*This is general information and not a substitute for advice from your doctor or pharmacist.*
MD,
            ],
            [
                'slug' => 'child-fever-what-to-do',
                'category' => 'mother_baby',
                'title_ar' => 'سخونية الأطفال: تعملي إيه في البيت وإمتى تروحي للدكتور فورًا',
                'title_en' => "Fever in children: what to do at home and when to see a doctor",
                'excerpt_ar' => 'إزاي تقيسي حرارة طفلك صح، تدّيه خافض الحرارة بالجرعة المناسبة لوزنه، والعلامات اللي لازم تروحي فيها للدكتور على طول.',
                'excerpt_en' => "How to take your child's temperature, give a fever reducer at the right dose for their weight, and the signs that need a doctor straight away.",
                'body_ar' => <<<'MD'
السخونية عند الأطفال بتقلق أي أم وأب، بس في أغلب الأحوال هي **رد فعل طبيعي من الجسم** وهو بيحارب عدوى زي البرد. المهم تعرفي تتعاملي معاها صح، وتعرفي العلامات اللي محتاجة دكتور.

## إمتى نقول إن الطفل عنده سخونية؟

لما الحرارة تكون **38 درجة مئوية أو أكتر**.

- **أقل من 3 شهور:** الترمومتر في الشرج هو الأدق، أو تحت الإبط كقياس مبدئي.
- **من 3 شهور لـ 4 سنين:** تحت الإبط أو ترمومتر الودن.
- **أكبر من 4 سنين:** في البُق أو تحت الإبط أو الجبهة.

اللمس باليد مش كفاية، وترمومتر ديجيتال كويس بيفرق جدًا. تلاقي الترمومترات في قسم [الأجهزة الطبية](/category/devices).

## تعملي إيه في البيت؟

- **سوايل كتير:** رضاعة طبيعية أكتر، أو مية وعصاير للأكبر سنًا.
- **هدوم خفيفة** وأوضة جوها معتدل. ما تلفّيش الطفل في بطاطين.
- **ما تستخدميش مية ساقعة أو كحول** على جسمه، لأنها بتعمل رعشة وممكن تأذيه. الكمادات تكون بمية فاترة لو احتجتي.
- راقبي نشاطه: لو بيلعب وبيشرب كويس لما الحرارة تنزل، فده علامة مطمّنة.

## خافض الحرارة: الجرعة حسب الوزن مش السن

الهدف من خافض الحرارة إن الطفل **يرتاح**، مش إن الحرارة توصل لـ 37 بالظبط.

- **باراسيتامول:** الجرعة المعتادة 10 لـ 15 مجم لكل كيلو من وزن الطفل، كل 4 لـ 6 ساعات، وبحد أقصى 4 جرعات في اليوم.
- **إيبوبروفين:** من سن 3 شهور ووزن أكتر من 5 كيلو بس، 5 لـ 10 مجم لكل كيلو كل 6 لـ 8 ساعات، بعد الأكل أو الرضعة.

> تركيز الشراب بيختلف من نوع للتاني، فاقري النشرة كويس واستخدمي **السرنجة أو الكوباية المدرّجة** اللي جاية مع الدوا، مش معلقة البيت. ولو مش متأكدة من الحسبة، الصيدلي يحسبهالك بالظبط حسب وزن طفلك.

- **ما تدّيش أسبرين لأي طفل** أو مراهق تحت 16 سنة.
- ما تبدّليش بين نوعين خافض حرارة من غير تعليمات الدكتور.

## روحي للدكتور أو الطوارئ فورًا لو:

- الطفل **أقل من 3 شهور** وحرارته 38 أو أكتر.
- عنده **تشنجات**، أو نعسان جدًا ومش بيصحى بسهولة.
- بيتنفس بسرعة أو بصعوبة.
- طلع له **طفح جلدي ما بيختفيش** لما تضغطي عليه بكوباية إزاز.
- علامات جفاف: الحفاضة ناشفة لساعات طويلة، أو البُق ناشف، أو بيعيط من غير دموع.
- رقبته متيبسة أو عنده صداع شديد.

## وكلمي الدكتور لو:

- السخونية مستمرة أكتر من **يومين لـ 3 أيام**.
- الحرارة بترجع عالية على طول رغم خافض الحرارة.
- عنده ألم في الودن، أو ترجيع متكرر، أو حرقان في البول.

## أسئلة شائعة

### هل التسنين بيعمل سخونية؟

ممكن يعمل ارتفاع بسيط، بس **ما بيعملش سخونية عالية** (38 وفوق). لو الحرارة عالية دوّري على سبب تاني.

### الحرارة العالية بتأذي مخ الطفل؟

السخونية الناتجة عن العدوى ما بتأذيش المخ في العادة. اللي يهم هو **حالة الطفل العامة** والعلامات اللي فوق.

### أصحّي الطفل علشان أدّيله الدوا؟

لو نايم ومرتاح، غالبًا مش محتاجة تصحّيه.

---

تلاقي خافضات الحرارة ومستلزمات الأطفال في قسم [الأم والطفل](/category/mother-baby)، وفي [دليل العناية بالطفل](/guide/baby-care). ولو محتاجة حد يحسب الجرعة معاكي، [اسألي صيدلي](/consultations).

*المعلومات دي للتوعية ومش بديل عن الكشف عند دكتور الأطفال.*
MD,
                'body_en' => <<<'MD'
A fever in a child worries every parent, but most of the time it is **the body's normal response** to an infection such as a cold. What matters is handling it properly and knowing the signs that need a doctor.

## When does a child have a fever?

When their temperature is **38 °C or higher**.

- **Under 3 months:** a rectal thermometer is the most accurate, or under the arm as a first check.
- **3 months to 4 years:** under the arm or an ear thermometer.
- **Over 4 years:** mouth, under the arm or forehead.

Touching with your hand is not enough, and a good digital thermometer makes a real difference. Find thermometers in our [medical devices](/category/devices) section.

## What to do at home

- **Plenty of fluids:** more breastfeeds, or water and juice for older children.
- **Light clothing** and a comfortably cool room. Don't wrap your child in blankets.
- **Don't use cold water or alcohol** on their skin; it causes shivering and can harm them. Use lukewarm compresses if needed.
- Watch how active they are: if they play and drink well when the fever comes down, that is reassuring.

## Fever medicine: dose by weight, not age

The aim of a fever reducer is to make your child **comfortable**, not to bring the temperature to exactly 37.

- **Paracetamol:** usually 10–15 mg per kg of body weight every 4–6 hours, no more than 4 doses a day.
- **Ibuprofen:** only from 3 months old and over 5 kg, 5–10 mg per kg every 6–8 hours, after food or a feed.

> Syrup strengths differ between products, so read the leaflet and use the **measuring syringe or cup** that comes with the medicine, not a kitchen spoon. If you're unsure of the maths, a pharmacist can work out the exact dose for your child's weight.

- **Never give aspirin** to a child or teenager under 16.
- Don't alternate two fever medicines unless a doctor tells you to.

## Go to a doctor or emergency straight away if:

- Your baby is **under 3 months** with a temperature of 38 or more.
- They have a **seizure**, or are very drowsy and hard to wake.
- They are breathing fast or with difficulty.
- They have a **rash that doesn't fade** when you press a glass on it.
- They show signs of dehydration: a dry nappy for many hours, a dry mouth, or crying without tears.
- They have a stiff neck or a severe headache.

## Call your doctor if:

- The fever lasts more than **2–3 days**.
- The temperature keeps going back up despite fever medicine.
- They have ear pain, repeated vomiting or pain when passing urine.

## Frequently asked questions

### Does teething cause a fever?

It can cause a slight rise, but **not a high fever** (38 and above). If the temperature is high, look for another cause.

### Can a high fever damage my child's brain?

A fever caused by infection does not usually harm the brain. What matters is **how your child is overall** and the warning signs above.

### Should I wake my child to give medicine?

If they are asleep and comfortable, you usually don't need to.

---

Find fever reducers and baby essentials in our [mother & baby](/category/mother-baby) section and the [baby care guide](/guide/baby-care). If you'd like help working out a dose, [ask a pharmacist](/consultations).

*This is general information and not a substitute for seeing a paediatrician.*
MD,
            ],
            [
                'slug' => 'vitamin-d-deficiency',
                'category' => 'nutrition',
                'title_ar' => 'نقص فيتامين د: الأعراض، التحليل، وإزاي تعوّضه صح',
                'title_en' => 'Vitamin D deficiency: symptoms, testing and how to treat it safely',
                'excerpt_ar' => 'ليه نقص فيتامين د منتشر في مصر رغم الشمس؟ أعراضه، تحليله ونتايجه الطبيعية، مصادره في الأكل، وإزاي تاخد المكمّل من غير ما تزوّد الجرعة.',
                'excerpt_en' => 'Why is vitamin D deficiency common in Egypt despite the sun? Symptoms, the blood test, food sources, and how to take supplements safely.',
                'body_ar' => <<<'MD'
ممكن تستغرب إن نقص فيتامين د منتشر جدًا في مصر، مع إن الشمس عندنا طول السنة. السبب إن أغلبنا **قاعد في البيت أو المكتب** معظم اليوم، وبنغطّي أغلب الجسم، وبنتجنّب الشمس وقت الضهر.

## فيتامين د بيعمل إيه؟

- بيساعد الجسم **يمتص الكالسيوم**، فهو أساسي لصحة العضم والسنان.
- مهم لقوة العضلات.
- له دور في المناعة.

## أعراض نقص فيتامين د

الأعراض غالبًا مش واضحة، وكتير من الناس ما بيحسّوش بحاجة. أشهرها:

- **تعب وإرهاق** مستمر من غير سبب واضح.
- ألم في العضم، خصوصًا الضهر والرجلين.
- ضعف أو تقلصات في العضلات.
- عند الأطفال: تأخر في المشي أو التسنين، وفي الحالات الشديدة لين العظام (الكساح).

الأعراض دي ممكن تيجي من أسباب تانية كتير، علشان كده **التحليل هو اللي بيأكد**.

## مين معرّض أكتر؟

- اللي بيقعد في أماكن مقفولة أغلب اليوم.
- الستات اللي بيغطّوا معظم الجسم.
- كبار السن، وأصحاب البشرة السمرا.
- اللي عندهم وزن زيادة، أو أمراض في الكبد أو الكلى أو مشاكل في امتصاص الأكل.
- الحوامل والمرضعات، والرُضّع اللي بيرضعوا رضاعة طبيعية بس.

## تحليل فيتامين د وقراءة النتيجة

التحليل اسمه **25-OH Vitamin D**، وبيتعمل من عينة دم عادية. التقسيم الشائع:

| النتيجة (نانوجرام/مل) | المعنى |
|---|---|
| أقل من 20 | نقص |
| من 20 لـ 29 | غير كافي |
| من 30 لـ 100 | طبيعي |

الحدود ممكن تختلف شوية من معمل للتاني، فارجع للأرقام المكتوبة في نتيجتك.

## إزاي تعوّض فيتامين د؟

### 1. الشمس

تعرّض الدراعات والرجلين للشمس **من 10 لـ 30 دقيقة**، كذا مرة في الأسبوع، بالمدة اللي مناسبة لبشرتك من غير ما تتحرق. الشمس من ورا الإزاز ما بتعملش فيتامين د.

### 2. الأكل

- السمك الدهني زي السلمون والسردين والماكريل والتونة.
- صفار البيض.
- اللبن والزبادي والحبوب المدعّمة بفيتامين د.

الأكل لوحده صعب يعوّض نقص موجود، بس بيساعد تحافظ على المستوى.

### 3. المكمّلات

- فيتامين د3 هو الشكل الأشهر، و**بيتمتص أحسن مع وجبة فيها دهون**.
- الاحتياج اليومي للكبار حوالي **600 لـ 800 وحدة دولية**.
- الجرعات العالية (زي الجرعة الأسبوعية أو الشهرية الكبيرة) **تتاخد بس بتعليمات الدكتور** وبعد التحليل.

> فيتامين د بيتخزن في الجسم، والجرعة الزيادة لفترة طويلة ممكن تعمل **تسمم** (زيادة الكالسيوم في الدم: غثيان، عطش، تعب، ومشاكل في الكلى). ما تاخدش جرعات عالية من نفسك.

## أسئلة شائعة

### أعيد التحليل إمتى؟

غالبًا بعد **حوالي 3 شهور** من بداية العلاج، أو حسب كلام الدكتور.

### أخده الصبح ولا بالليل؟

مش فارق كتير، المهم **مع الأكل** وبانتظام.

### محتاج كالسيوم مع فيتامين د؟

مش دايمًا. ده بيتحدد حسب أكلك وحالتك، واسأل الدكتور.

---

تلاقي مكمّلات فيتامين د والكالسيوم في قسم [الفيتامينات](/category/vitamins)، ولو بتحس بتعب على طول بص على دليل [المناعة والإرهاق](/guide/immunity-fatigue).

*المعلومات دي عامة وللتوعية، والجرعة المناسبة ليك يحددها الدكتور.*
MD,
                'body_en' => <<<'MD'
It may be surprising that vitamin D deficiency is very common in Egypt despite sunshine all year round. The reason is that most of us **spend the day indoors** at home or work, cover most of our skin, and avoid the midday sun.

## What does vitamin D do?

- Helps the body **absorb calcium**, so it is essential for healthy bones and teeth.
- Supports muscle strength.
- Plays a role in immunity.

## Symptoms of vitamin D deficiency

Symptoms are often vague, and many people feel nothing at all. The most common are:

- Ongoing **tiredness and fatigue** without a clear cause.
- Bone pain, especially in the back and legs.
- Muscle weakness or cramps.
- In children: late walking or teething, and in severe cases soft bones (rickets).

These symptoms have many other possible causes, so **a blood test is what confirms it**.

## Who is most at risk?

- People who spend most of the day indoors.
- Women who cover most of their body.
- Older adults and people with darker skin.
- People who are overweight, or have liver, kidney or gut absorption problems.
- Pregnant and breastfeeding women, and exclusively breastfed babies.

## The vitamin D test and what it means

The test is called **25-OH Vitamin D** and needs an ordinary blood sample. A common way to read it:

| Result (ng/mL) | Meaning |
|---|---|
| Below 20 | Deficient |
| 20 to 29 | Insufficient |
| 30 to 100 | Normal |

Ranges can vary slightly between labs, so check the reference values on your report.

## How to raise your vitamin D

### 1. Sunlight

Expose your arms and legs to the sun for **10–30 minutes** a few times a week, as long as suits your skin without burning. Sun through glass does not make vitamin D.

### 2. Food

- Oily fish such as salmon, sardines, mackerel and tuna.
- Egg yolks.
- Milk, yoghurt and cereals fortified with vitamin D.

Food alone rarely corrects an existing deficiency, but it helps maintain your level.

### 3. Supplements

- Vitamin D3 is the most common form and **is absorbed better with a meal that contains fat**.
- The daily need for adults is about **600–800 IU**.
- High doses (such as large weekly or monthly doses) **should only be taken on a doctor's advice** after a test.

> Vitamin D is stored in the body, and too much over a long time can cause **toxicity** (high blood calcium: nausea, thirst, tiredness and kidney problems). Don't take high doses on your own.

## Frequently asked questions

### When should I repeat the test?

Usually **about 3 months** after starting treatment, or as your doctor advises.

### Morning or evening?

It doesn't matter much; what matters is taking it **with food** and regularly.

### Do I need calcium with vitamin D?

Not always. It depends on your diet and health, so ask your doctor.

---

Find vitamin D and calcium supplements in our [vitamins](/category/vitamins) section, and if you often feel tired, see the [immunity & fatigue guide](/guide/immunity-fatigue).

*This is general information; your doctor will decide the right dose for you.*
MD,
            ],
            [
                'slug' => 'how-to-check-blood-sugar-at-home',
                'category' => 'chronic',
                'title_ar' => 'إزاي تقيس السكر في البيت صح: خطوات جهاز السكر والمعدلات الطبيعية',
                'title_en' => 'How to check your blood sugar at home: steps and target ranges',
                'excerpt_ar' => 'خطوات قياس السكر بجهاز القياس من غير أخطاء، المعدلات الطبيعية صايم وبعد الأكل، وتعمل إيه لو السكر وقع تحت 70.',
                'excerpt_en' => 'Step-by-step guide to using a glucose meter correctly, normal fasting and after-meal targets, and what to do if your sugar drops below 70.',
                'body_ar' => <<<'MD'
قياس السكر في البيت من أهم الحاجات اللي بتساعد مريض السكر يظبط علاجه وأكله. بس **غلطة صغيرة في طريقة القياس** ممكن تدّيك رقم غلط، وتخليك تاخد قرار غلط.

## الخطوات الصح لقياس السكر بالجهاز

1. **اغسل إيدك بمية وصابون** ونشّفها كويس. بقايا الأكل أو السكر على صوابعك بتعلّي القراية.
2. لو استخدمت كحول، **استنى لما ينشف** تمامًا.
3. حط الشريط في الجهاز، واتأكد إن الشرايط **مش منتهية** ومن نفس نوع الجهاز.
4. شُك **جنب طرف الصباع** مش في النص، لأنه أقل ألم. وغيّر الصباع كل مرة.
5. ما تعصرش الصباع جامد؛ دلّكه بالراحة من تحت لفوق لحد ما تطلع نقطة كفاية.
6. قرّب طرف الشريط من النقطة، واستنى النتيجة.
7. **سجّل الرقم** مع الوقت، وهل كان صايم ولا بعد الأكل.

## أخطاء بتبوّظ القراية

- شرايط اتحفظت في مكان حر أو رطب، أو العلبة فضلت مفتوحة.
- نقطة دم صغيرة ما غطّتش مكان القياس.
- إبرة الوخز (اللانسيت) بتتعاد كتير، فبتبقى تقيلة وبتوجع.
- الجهاز ما اتعملّوش معايرة أو بطاريته ضعيفة.

## المعدلات الطبيعية لمرضى السكر

دي الأهداف العامة لأغلب الكبار، والدكتور ممكن يحدد لك أرقام مختلفة:

| الوقت | الهدف (مجم/ديسيلتر) |
|---|---|
| صايم أو قبل الأكل | 80 – 130 |
| بعد الأكل بساعتين | أقل من 180 |

ولغير مرضى السكر، السكر الصايم الطبيعي **أقل من 100**.

## إمتى تقيس؟

ده بيختلف حسب نوع العلاج:

- **على الإنسولين:** غالبًا كذا مرة في اليوم، قبل الوجبات وقبل النوم.
- **على أقراص:** ممكن أقل، حسب كلام الدكتور.
- وقيس كمان لو **حاسس بأعراض هبوط**، أو قبل السواقة، أو لو عيّان.

## هبوط السكر: قاعدة الـ 15

لو السكر **أقل من 70**، أو عندك أعراض زي الرعشة، العرق، الجوع الشديد، الدوخة، أو ضربات القلب السريعة:

1. خد **15 جرام سكر سريع**: نص كوباية عصير، أو 3 لـ 4 معالق صغيرة سكر في مية، أو 3 أقراص جلوكوز.
2. استنى **15 دقيقة** وقيس تاني.
3. لو لسه أقل من 70، كرّر.
4. لما يتظبط، كُل وجبة خفيفة لو الوجبة الجاية لسه بعيدة.

> لو الشخص فاقد الوعي أو مش قادر يبلع، **ما تحطّش حاجة في بُقّه**، واطلب الإسعاف فورًا (123).

## تحليل السكر التراكمي

تحليل **HbA1c** بيوريك متوسط السكر في آخر 3 شهور تقريبًا، وغالبًا بيتعمل كل 3 لـ 6 شهور. الهدف لأغلب الكبار **أقل من 7%**، وده برضه بيحدده الدكتور حسب حالتك.

## أسئلة شائعة

### القراية بتختلف بين الجهاز والمعمل، ليه؟

فرق بسيط (حوالي 15%) طبيعي. لو الفرق أكبر، راجع الشرايط والجهاز.

### ينفع أقيس من الدراع؟

بعض الأجهزة بتسمح، بس الصباع **أدق**، خصوصًا وقت الهبوط أو بعد الأكل على طول.

---

تلاقي أجهزة قياس السكر والشرايط والإبر في قسم [الأجهزة الطبية](/category/devices)، ونصايح أكتر في دليل [الضغط والسكر](/guide/blood-pressure-diabetes).

*المعلومات دي للتوعية، وخطة القياس والأرقام المناسبة ليك يحددها الدكتور.*
MD,
                'body_en' => <<<'MD'
Checking your blood sugar at home is one of the most important things a person with diabetes can do to manage their treatment and diet. But **a small mistake in how you test** can give you a wrong number and lead to a wrong decision.

## How to test correctly with a glucose meter

1. **Wash your hands with soap and water** and dry them well. Food or sugar on your fingers raises the reading.
2. If you use alcohol, **wait until it has fully dried**.
3. Insert a strip, and make sure the strips are **not expired** and match your meter.
4. Prick **the side of your fingertip**, not the middle, as it hurts less. Use a different finger each time.
5. Don't squeeze hard; gently massage from the base up until a big enough drop forms.
6. Touch the strip to the drop and wait for the result.
7. **Write down the number** with the time and whether you were fasting or had eaten.

## Mistakes that spoil the reading

- Strips stored somewhere hot or humid, or a pot left open.
- A drop too small to cover the test area.
- Reusing lancets, which makes them blunt and painful.
- A meter that hasn't been checked or has a weak battery.

## Target ranges for people with diabetes

These are general targets for most adults; your doctor may set different ones:

| Time | Target (mg/dL) |
|---|---|
| Fasting or before meals | 80 – 130 |
| 2 hours after eating | Below 180 |

For people without diabetes, a normal fasting level is **below 100**.

## When to test

This depends on your treatment:

- **On insulin:** usually several times a day, before meals and at bedtime.
- **On tablets:** possibly less often, as your doctor advises.
- Also test if you **feel symptoms of a low**, before driving, or when you're ill.

## Low blood sugar: the rule of 15

If your sugar is **below 70**, or you have symptoms such as shaking, sweating, strong hunger, dizziness or a racing heart:

1. Take **15 g of fast sugar**: half a glass of juice, 3–4 teaspoons of sugar in water, or 3 glucose tablets.
2. Wait **15 minutes** and test again.
3. If it's still below 70, repeat.
4. Once it's back up, have a snack if your next meal is a while away.

> If the person is unconscious or can't swallow, **put nothing in their mouth** and call an ambulance immediately (123 in Egypt).

## The HbA1c test

The **HbA1c** test shows your average blood sugar over roughly the last 3 months and is usually done every 3–6 months. The target for most adults is **below 7%**, again set by your doctor.

## Frequently asked questions

### Why does my meter differ from the lab?

A small difference (around 15%) is normal. If it's bigger, check your strips and meter.

### Can I test on my arm?

Some meters allow it, but the fingertip is **more accurate**, especially during a low or right after eating.

---

Find glucose meters, strips and lancets in our [medical devices](/category/devices) section, and more tips in the [blood pressure & diabetes guide](/guide/blood-pressure-diabetes).

*This is general information; your doctor will decide your testing plan and targets.*
MD,
            ],
            [
                'slug' => 'oily-acne-skin-routine',
                'category' => 'skincare',
                'title_ar' => 'روتين البشرة الدهنية وحب الشباب: خطوة بخطوة ومن غير ما تبوّظ بشرتك',
                'title_en' => 'Oily and acne-prone skin routine: a simple step-by-step guide',
                'excerpt_ar' => 'روتين بسيط للبشرة الدهنية وحب الشباب: الغسول المناسب، مرطب خفيف، واقي شمس، والمواد الفعالة زي السالسيليك أسيد والبنزويل بيروكسيد وإزاي تستخدمها.',
                'excerpt_en' => 'A simple routine for oily, acne-prone skin: the right cleanser, a light moisturiser, sunscreen, and how to use salicylic acid and benzoyl peroxide.',
                'body_ar' => <<<'MD'
البشرة الدهنية مش عيب، بس لو الإفرازات زادت ومعاها مسام مقفولة، بيطلع **حب الشباب والرؤوس السودا**. الخبر الحلو إن روتين بسيط ومنتظم بيفرق جدًا، من غير ما تحتاج 10 منتجات.

## ليه البشرة بتبقى دهنية وبيطلع حبوب؟

- الغدد الدهنية بتفرز زيت (سيبوم) زيادة، وده بيتأثر بالهرمونات والوراثة.
- الجلد الميت مع الزيت بيقفلوا المسام.
- بكتيريا طبيعية على الجلد بتزيد جوه المسام المقفولة، فيحصل التهاب.

## الروتين الأساسي (الصبح وبالليل)

### 1. غسول لطيف مرتين في اليوم

اختار غسول **جل أو فوم** للبشرة الدهنية، ويفضّل يكون فيه **سالسيليك أسيد**. اغسل وشك الصبح وبالليل، وبعد العرق. ما تغسلوش أكتر من كده، لأن الغسيل الكتير بينشّف البشرة ويخليها تفرز زيت أكتر.

### 2. مرطب خفيف، أيوه حتى للبشرة الدهنية

دوّر على كلمات زي **Oil-free** و**Non-comedogenic** (ما بيقفلش المسام). المرطب بيقلل الجفاف اللي بتعمله علاجات حب الشباب.

### 3. واقي شمس كل يوم الصبح

اختار واقي شمس **خفيف أو جل** بمعامل حماية **SPF 30 أو أكتر**. الشمس بتخلي آثار الحبوب تغمق وتطوّل.

## المواد الفعالة: تبدأ بإيه؟

| المادة | بتعمل إيه | ملاحظات |
|---|---|---|
| سالسيليك أسيد (BHA) | بيفتح المسام وبيقلل الرؤوس السودا | مناسب للاستخدام اليومي في الغسول |
| بنزويل بيروكسيد 2.5–5% | بيقتل بكتيريا حب الشباب | ابدأ بتركيز قليل، وممكن يبهّت لون الفوط والهدوم |
| نياسيناميد | بيقلل الإفرازات والاحمرار | لطيف ومناسب لأغلب البشرات |
| الريتينويدات (زي الأدابالين) | بتنظّم تجدد الجلد وبتمنع انسداد المسام | بالليل بس، وبعد سؤال دكتور أو صيدلي، و**ممنوعة في الحمل** |

**ابدأ بمادة فعالة واحدة**، وما تخلطش كذا مادة قوية مع بعض من الأول، علشان ما يحصلش تهيج.

## نصايح مهمة

- **ما تفقّعش الحبوب**، لأنه بيزوّد الالتهاب وبيسيب آثار وندبات.
- غيّر كيس المخدة كل كام يوم، ونضّف موبايلك.
- اختار مكياج مكتوب عليه Non-comedogenic، وشيله قبل النوم.
- **اصبر:** أي روتين محتاج من **6 لـ 12 أسبوع** علشان تشوف نتيجة واضحة.

## إمتى تروح لدكتور جلدية؟

- لو الحبوب **كبيرة وموجعة وتحت الجلد** (حبوب كيسية).
- لو بتسيب ندبات أو آثار غامقة.
- لو الروتين ما فرقش بعد 3 شهور.
- لو حب الشباب ظهر فجأة مع شعر زيادة أو اضطراب في الدورة (ممكن يكون سببه هرموني).

بعض العلاجات زي المضادات الحيوية والأيزوتريتينوين **بتتاخد بس تحت إشراف دكتور جلدية**.

## أسئلة شائعة

### معجون السنان بينشّف الحبوب؟

لأ، ممكن يهيّج الجلد ويعمل حرقان. استخدم علاج موضعي مخصوص.

### الأكل بيأثر على حب الشباب؟

عند بعض الناس، الأكل اللي فيه سكريات كتير ومنتجات الألبان ممكن يزوّده. جرّب تلاحظ نفسك.

---

ابدأ روتينك من [الغسولات](/category/cleansers) و[المرطبات](/category/moisturizers) و[واقيات الشمس](/category/sunscreen)، أو شوف دليل [البشرة الدهنية وحب الشباب](/guide/oily-acne-skin) لمنتجات مختارة.

*المعلومات دي عامة، ولو حب الشباب شديد أو بيسيب ندبات استشير دكتور جلدية.*
MD,
                'body_en' => <<<'MD'
Oily skin is nothing to worry about, but when extra oil clogs your pores you get **spots and blackheads**. The good news is that a simple, consistent routine makes a big difference, without needing ten products.

## Why does skin get oily and break out?

- Oil glands produce too much sebum, influenced by hormones and genetics.
- Dead skin cells and oil block the pores.
- Normal skin bacteria multiply inside blocked pores, causing inflammation.

## The basic routine (morning and night)

### 1. A gentle cleanser twice a day

Choose a **gel or foam** cleanser for oily skin, ideally with **salicylic acid**. Wash morning and night, and after sweating. Don't wash more than that: over-washing dries the skin and makes it produce more oil.

### 2. A light moisturiser, yes even for oily skin

Look for **oil-free** and **non-comedogenic** (won't clog pores). Moisturiser eases the dryness that acne treatments cause.

### 3. Sunscreen every morning

Pick a **light or gel** sunscreen with **SPF 30 or higher**. Sun makes acne marks darker and last longer.

## Active ingredients: where to start

| Ingredient | What it does | Notes |
|---|---|---|
| Salicylic acid (BHA) | Unclogs pores and reduces blackheads | Fine for daily use in a cleanser |
| Benzoyl peroxide 2.5–5% | Kills acne bacteria | Start with a low strength; it can bleach towels and clothes |
| Niacinamide | Reduces oiliness and redness | Gentle and suits most skin types |
| Retinoids (such as adapalene) | Regulate skin renewal and prevent clogged pores | Night only, after asking a doctor or pharmacist, and **not in pregnancy** |

**Start with one active ingredient**, and don't combine several strong ones at first, to avoid irritation.

## Important tips

- **Don't squeeze spots**; it increases inflammation and leaves marks and scars.
- Change your pillowcase every few days and clean your phone.
- Choose make-up labelled non-comedogenic and remove it before bed.
- **Be patient:** any routine needs **6–12 weeks** to show clear results.

## When to see a dermatologist

- If spots are **large, painful and deep** (cystic acne).
- If they leave scars or dark marks.
- If your routine hasn't helped after 3 months.
- If acne appears suddenly with extra hair growth or irregular periods (it may be hormonal).

Some treatments, such as antibiotics and isotretinoin, **must only be used under a dermatologist's supervision**.

## Frequently asked questions

### Does toothpaste dry out spots?

No, it can irritate and burn the skin. Use a proper spot treatment.

### Does food affect acne?

For some people, sugary foods and dairy can make it worse. Notice what affects you.

---

Build your routine from our [cleansers](/category/cleansers), [moisturisers](/category/moisturizers) and [sunscreens](/category/sunscreen), or see the [oily & acne-prone skin guide](/guide/oily-acne-skin) for picked products.

*This is general information; if your acne is severe or scarring, see a dermatologist.*
MD,
            ],
        ];
    }
}
