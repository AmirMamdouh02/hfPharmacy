<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

/**
 * الدفعة التانية من مقالات السيو (6 مقالات عربي وإنجليزي، بلينكات للأقسام والاستشارة).
 * بيحدّث المقالة لو الـ slug موجود، فينفع يتشغّل أكتر من مرة.
 * معلومات عامة مش بديل عن الدكتور: راجعها مع صيدلي قبل الإطلاق.
 */
class SeoArticles2Seeder extends Seeder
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
                'published_at' => Post::where('slug', $a['slug'])->value('published_at') ?? now()->subHours(3 + $i * 9),
            ]);
        }
    }

    private function articles(): array
    {
        return [
            [
                'slug' => 'antibiotics-when-to-use',
                'category' => 'medicines',
                'title_ar' => 'المضاد الحيوي: إمتى تاخده وإمتى ما ينفعكش؟',
                'title_en' => 'Antibiotics: when you need them and when they won\'t help',
                'excerpt_ar' => 'المضاد الحيوي بيعالج البكتيريا مش الفيروسات. اعرف إمتى تحتاجه، ليه لازم تكمّل الكورس، وإيه هي مقاومة المضادات الحيوية.',
                'excerpt_en' => 'Antibiotics treat bacteria, not viruses. Learn when you really need one, why you must finish the course, and what antibiotic resistance means.',
                'body_ar' => <<<'MD'
ناس كتير في مصر بتاخد **مضاد حيوي** أول ما تحس بزور أو برد، وده من أكتر الأخطاء الشائعة. المضاد الحيوي دوا مهم جدًا، بس لو اتاخد في غير وقته **مش هيفيد، وممكن يضر**.

## المضاد الحيوي بيعالج إيه بالظبط؟

المضاد الحيوي (Antibiotic) بيقتل **البكتيريا** أو بيوقف تكاثرها. لكنه **ما بيأثرش خالص على الفيروسات**.

- أغلب نزلات البرد والإنفلونزا والكحة العادية سببها **فيروسات**، فالمضاد الحيوي مش هيقصّر مدتها.
- التهاب الحلق في أغلب الحالات فيروسي برضه، وبيخف لوحده خلال أسبوع تقريبًا.
- الدكتور بيكتب مضاد حيوي لما يشك في عدوى **بكتيرية**، زي التهاب اللوز الصديدي البكتيري، أو التهاب المسالك البولية، أو بعض حالات التهاب الجيوب الأنفية والأذن.

## ليه ما تاخدش مضاد حيوي من غير دكتور؟

1. **مش هيعالج** لو السبب فيروس، وهتتعرض لآثاره الجانبية على الفاضي.
2. **آثار جانبية** زي الإسهال، ألم المعدة، الفطريات، وأحيانًا حساسية شديدة.
3. **مقاومة المضادات الحيوية**: كل ما تاخده من غير داعي، البكتيريا بتتعلم تقاومه، ولما تحتاجه بجد ممكن ما يشتغلش.
4. النوع والجرعة والمدة بيختلفوا حسب العدوى، وده تشخيص محتاج دكتور.

## لو الدكتور كتبهولك: إزاي تاخده صح؟

- **كمّل الكورس للآخر** بالمدة اللي الدكتور قالها، حتى لو حسيت إنك خفيت بعد يومين.
- التزم **بالمواعيد**: "كل 12 ساعة" يعني كل 12 ساعة فعلًا، مش مرتين في اليوم بأي شكل.
- اسأل الصيدلي: **قبل الأكل ولا بعده؟** بعض الأنواع بيتأثر امتصاصها باللبن أو مضادات الحموضة أو الحديد.
- ما تديش المضاد بتاعك لحد تاني، وما تستعملش **باقي علبة قديمة**.
- لو ظهر طفح جلدي، تورم في الوش، أو صعوبة في التنفس: **وقّف الدوا وروح طوارئ فورًا**.

> لو عندك حساسية من البنسلين أو أي مضاد حيوي قبل كده، **قول للدكتور والصيدلي دايمًا**.

## نصايح تخفف الآثار الجانبية

- البروبيوتيك ممكن يساعد يقلل الإسهال المصاحب للمضاد عند بعض الناس، اسأل الصيدلي عن المناسب وميعاده.
- اشرب مية كويس، وكُل أكل خفيف لو معدتك متضايقة.

## أسئلة شائعة

### ينفع أوقف المضاد الحيوي لما أتحسن؟

لأ. لو وقفته بدري، البكتيريا اللي فضلت ممكن ترجع أقوى. **كمّل المدة** إلا لو الدكتور قالك توقف.

### نسيت جرعة، أعمل إيه؟

خدها أول ما تفتكر، إلا لو قرّب ميعاد الجرعة الجاية، ساعتها كمّل عادي **وما تاخدش جرعتين مع بعض**.

### المضاد الحيوي بيقلل مفعول حبوب منع الحمل؟

أغلب المضادات الحيوية ما بتأثرش، لكن فيه أنواع معينة بتأثر. **اسألي الدكتور أو الصيدلي** عن النوع اللي بتاخديه.

---

تقدر تلاقي المضادات الحيوية بالروشتة في قسم [المضادات الحيوية](/category/antibiotics)، ولو عندك سؤال عن دوا معين [اسأل صيدلي مجانًا](/consultations).

*المعلومات دي عامة وللتوعية، ومش بديل عن استشارة الدكتور أو الصيدلي.*
MD,
                'body_en' => <<<'MD'
Many people in Egypt reach for an **antibiotic** at the first sign of a sore throat or a cold, and it's one of the most common medicine mistakes. Antibiotics are important medicines, but taken at the wrong time **they don't help, and they can do harm**.

## What exactly do antibiotics treat?

Antibiotics kill **bacteria** or stop them from multiplying. They have **no effect at all on viruses**.

- Most colds, flu and ordinary coughs are caused by **viruses**, so an antibiotic won't make them shorter.
- Most sore throats are viral too and clear up on their own in about a week.
- Doctors prescribe antibiotics when they suspect a **bacterial** infection, such as bacterial tonsillitis, a urinary tract infection, or some sinus and ear infections.

## Why not take an antibiotic without a doctor?

1. **It won't work** if the cause is a virus, and you get the side effects for nothing.
2. **Side effects** such as diarrhoea, stomach pain, thrush, and sometimes serious allergic reactions.
3. **Antibiotic resistance**: every unnecessary course teaches bacteria to resist the drug, so when you really need it, it may not work.
4. The right type, dose and length depend on the infection, and that takes a diagnosis.

## If your doctor prescribes one: how to take it properly

- **Finish the course** for as long as your doctor said, even if you feel better after two days.
- Keep to the **timing**: "every 12 hours" really means every 12 hours.
- Ask your pharmacist: **before or after food?** Some antibiotics are absorbed less with milk, antacids or iron.
- Never share your antibiotic or use **leftovers from an old pack**.
- If you get a rash, facial swelling or difficulty breathing, **stop the medicine and go to the emergency room at once**.

> If you have ever been allergic to penicillin or another antibiotic, **always tell your doctor and pharmacist**.

## Tips to ease side effects

- A probiotic may help reduce antibiotic-related diarrhoea for some people; ask your pharmacist which one and when to take it.
- Drink plenty of water and eat light meals if your stomach is upset.

## Frequently asked questions

### Can I stop the antibiotic once I feel better?

No. Stopping early can let the surviving bacteria come back stronger. **Finish the course** unless your doctor tells you to stop.

### I missed a dose. What should I do?

Take it as soon as you remember, unless the next dose is nearly due; then carry on as normal and **never take two doses together**.

### Do antibiotics stop the pill from working?

Most don't, but a few specific ones do. **Ask your doctor or pharmacist** about the one you're taking.

---

Find prescription antibiotics in our [antibiotics](/category/antibiotics) section, and if you have a question about a specific medicine, [ask a pharmacist for free](/consultations).

*This is general information and not a substitute for advice from your doctor or pharmacist.*
MD,
            ],
            [
                'slug' => 'heartburn-acid-reflux',
                'category' => 'medicines',
                'title_ar' => 'الحموضة وحرقان المعدة: الأسباب والعلاج ونصايح تمنع رجوعها',
                'title_en' => 'Heartburn and acid reflux: causes, treatment and how to prevent it',
                'excerpt_ar' => 'ليه بتحس بحرقان في صدرك بعد الأكل؟ الفرق بين مضادات الحموضة وأدوية تقليل الحمض، ونصايح في الأكل والنوم تخلّص من الحموضة.',
                'excerpt_en' => 'Why do you get a burning chest after meals? The difference between antacids and acid reducers, plus diet and sleep tips to stop heartburn.',
                'body_ar' => <<<'MD'
الحموضة من أكتر المشاكل اللي بتقابلنا في الصيدلية، خصوصًا بعد الأكلات التقيلة. هي **حرقان في أعلى البطن أو ورا عضمة الصدر**، وأحيانًا طعم حامض في البق.

## إيه اللي بيسبب الحموضة؟

بين المريء والمعدة فيه "صمام" عضلي بيقفل بعد ما الأكل ينزل. لما الصمام ده يرتخي، **حمض المعدة بيرجع لفوق** فتحس بالحرقان. أشهر الأسباب:

- الأكلات **الدسمة والمقلية والحريفة**، والوجبات الكبيرة.
- القهوة والشاي الكتير، المشروبات الغازية، والشوكولاتة.
- النوم أو الاستلقاء **بعد الأكل على طول**.
- التدخين، وزيادة الوزن، والحمل.
- بعض الأدوية زي المسكنات من نوع NSAIDs (الإيبوبروفين والديكلوفيناك).

## أنواع أدوية الحموضة

### 1. مضادات الحموضة (Antacids)

أقراص مضغ أو شراب فيه مواد زي الكالسيوم أو الماغنسيوم أو الألومنيوم. **بتعادل الحمض بسرعة**، ومفعولها قصير. مناسبة للحموضة الخفيفة اللي بتيجي أحيانًا.

### 2. الألجينات

بتعمل طبقة فوق محتوى المعدة تمنع الحمض يطلع لفوق، ومفيدة **بعد الأكل وقبل النوم**.

### 3. أدوية تقليل إفراز الحمض

زي **مثبطات مضخة البروتون** (أوميبرازول، إيزوميبرازول، بانتوبرازول) أو مضادات مستقبلات H2 (فاموتيدين).

- مفعولها أبطأ لكن **أطول**، ومناسبة للحموضة المتكررة.
- مثبطات مضخة البروتون بتتاخد غالبًا **قبل الفطار بنص ساعة**.
- **ما تستمرش عليها أكتر من أسبوعين** من غير ما تراجع دكتور.

> مضادات الحموضة ممكن تقلل امتصاص أدوية تانية زي بعض المضادات الحيوية والحديد. **خليها بفاصل ساعتين** عن أي دوا تاني، واسأل الصيدلي.

## نصايح تمنع الحموضة من غير دوا

- قسّم أكلك على **وجبات صغيرة**.
- **ما تنامش قبل 3 ساعات** من آخر وجبة.
- ارفع راس السرير 15–20 سم لو الحموضة بتيجي بالليل.
- قلل القهوة والحاجات الساقعة الغازية والأكل الحراق.
- خس شوية لو وزنك زيادة، والبس هدوم مش ضيقة على البطن.
- بطّل تدخين.

## إمتى لازم تروح للدكتور؟

- لو الحموضة **أكتر من مرتين في الأسبوع** لعدة أسابيع.
- صعوبة أو ألم في البلع، أو إحساس إن الأكل واقف.
- **نزول وزن** من غير سبب، أو قيء متكرر.
- **قيء دم** أو براز أسود: ده طوارئ.
- ألم في الصدر مع عرق أو ضيق نفس أو ألم في الدراع: **ممكن يكون قلب مش حموضة، روح طوارئ فورًا**.

## أسئلة شائعة

### اللبن بيعالج الحموضة؟

ممكن يريّح شوية في الأول، لكن الدهون والكالسيوم اللي فيه ممكن **يزوّدوا الحمض بعد شوية**. مش علاج.

### الحموضة في الحمل أعمل فيها إيه؟

شائعة جدًا، والوجبات الصغيرة والنوم على مخدة عالية بيساعدوا. **اسألي الدكتور** قبل أي دوا، فيه مضادات حموضة آمنة غالبًا في الحمل.

---

تلاقي أدوية الحموضة والهضم في قسم [صحة الجهاز الهضمي](/category/digestive)، ولو الحموضة بتتكرر معاك [اسأل صيدلي مجانًا](/consultations).

*المعلومات دي عامة وللتوعية، ومش بديل عن استشارة الدكتور أو الصيدلي.*
MD,
                'body_en' => <<<'MD'
Heartburn is one of the most common complaints we see at the pharmacy, especially after heavy meals. It's a **burning feeling in the upper stomach or behind the breastbone**, sometimes with a sour taste in the mouth.

## What causes heartburn?

A muscular "valve" between the food pipe and the stomach closes after food passes. When it relaxes, **stomach acid flows back up** and you feel the burn. Common triggers:

- **Fatty, fried and spicy** food, and large meals.
- Lots of coffee or tea, fizzy drinks and chocolate.
- Lying down **right after eating**.
- Smoking, being overweight and pregnancy.
- Some medicines, such as NSAID painkillers (ibuprofen, diclofenac).

## Types of heartburn medicine

### 1. Antacids

Chewable tablets or liquids containing calcium, magnesium or aluminium. They **neutralise acid quickly**, but the effect is short. Good for mild, occasional heartburn.

### 2. Alginates

They form a layer on top of the stomach contents that stops acid rising, useful **after meals and at bedtime**.

### 3. Acid reducers

Such as **proton pump inhibitors** (omeprazole, esomeprazole, pantoprazole) or H2 blockers (famotidine).

- Slower to start but **longer lasting**, suited to frequent heartburn.
- Proton pump inhibitors are usually taken **30 minutes before breakfast**.
- **Don't use them for more than two weeks** without seeing a doctor.

> Antacids can reduce the absorption of other medicines, such as some antibiotics and iron. **Keep a two-hour gap** and ask your pharmacist.

## Tips to prevent heartburn without medicine

- Eat **smaller meals**.
- **Don't lie down within 3 hours** of your last meal.
- Raise the head of your bed by 15–20 cm if heartburn comes at night.
- Cut down on coffee, fizzy drinks and spicy food.
- Lose some weight if you're overweight, and avoid tight waistbands.
- Stop smoking.

## When to see a doctor

- Heartburn **more than twice a week** for several weeks.
- Difficulty or pain swallowing, or food feeling stuck.
- **Unexplained weight loss** or repeated vomiting.
- **Vomiting blood** or black stools: this is an emergency.
- Chest pain with sweating, breathlessness or arm pain: **it may be your heart, not heartburn. Go to the emergency room now.**

## Frequently asked questions

### Does milk treat heartburn?

It may soothe at first, but its fat and calcium can **raise acid later**. It's not a treatment.

### What can I do about heartburn in pregnancy?

It's very common. Small meals and sleeping propped up help. **Ask your doctor** before any medicine; some antacids are generally considered safe in pregnancy.

---

Find heartburn and digestion products in our [digestive health](/category/digestive) section, and if heartburn keeps coming back, [ask a pharmacist for free](/consultations).

*This is general information and not a substitute for advice from your doctor or pharmacist.*
MD,
            ],
            [
                'slug' => 'measure-blood-pressure-at-home',
                'category' => 'chronic',
                'title_ar' => 'إزاي تقيس الضغط في البيت صح؟ خطوات وأرقام لازم تعرفها',
                'title_en' => 'How to measure your blood pressure at home correctly',
                'excerpt_ar' => 'خطوات قياس الضغط بجهاز ديجيتال في البيت، الأخطاء اللي بتبوّظ القراية، ومعنى أرقام الضغط الطبيعي والعالي.',
                'excerpt_en' => 'Step-by-step guide to measuring blood pressure with a digital monitor at home, mistakes that skew the reading, and what the numbers mean.',
                'body_ar' => <<<'MD'
قياس الضغط في البيت بيساعدك أنت ودكتورك تعرفوا **الضغط الحقيقي** بعيد عن توتر العيادة، وبيبيّن إذا كان العلاج شغال ولا لأ. بس القياس الغلط ممكن يديك أرقام بعيدة جدًا عن الحقيقة.

## اختار الجهاز المناسب

- **جهاز الدراع الديجيتال** هو الأدق والأسهل لأغلب الناس.
- أجهزة الرسغ ممكن تكون أقل دقة لو الإيد مش في مستوى القلب.
- **مقاس الكُم مهم جدًا**: كُم صغير على دراع تخين بيدي قراية عالية غلط، والعكس.

## خطوات القياس الصح

1. **ما تشربش قهوة أو شاي، وما تدخنش، وما تتمرنش** قبل القياس بنص ساعة.
2. ادخل الحمام قبلها، المثانة المليانة بترفع الضغط.
3. **اقعد مرتاح 5 دقايق** في هدوء قبل القياس.
4. اقعد على كرسي **وضهرك مسنود ورجليك على الأرض** من غير ما تحط رجل على رجل.
5. حط دراعك على ترابيزة بحيث **الكُم يكون في مستوى القلب**.
6. لف الكُم على **جلد الدراع مباشرة**، مش فوق الهدوم، وأسفله فوق ثنية الكوع بـ 2–3 سم.
7. **ما تتكلمش** أثناء القياس.
8. خد **قرايتين** بينهم دقيقة، وسجّل المتوسط.

> قيس **الصبح قبل الأدوية والفطار، وبالليل**، في نفس المواعيد كل يوم، لمدة أسبوع قبل زيارة الدكتور.

## الأرقام معناها إيه؟

الرقم الأول هو **الانقباضي** (الكبير)، والتاني **الانبساطي** (الصغير).

| القراية (مم زئبق) | المعنى التقريبي |
|---|---|
| أقل من 120/80 | طبيعي |
| 120–129 / أقل من 80 | مرتفع قليلًا |
| 130–139 أو 80–89 | ضغط عالي درجة أولى |
| 140/90 أو أكتر | ضغط عالي درجة تانية |
| 180/120 أو أكتر | خطر: كرر القياس، ولو مستمر أو معاه أعراض روح طوارئ |

قراءات البيت غالبًا بتكون **أقل شوية** من العيادة، والدكتور هو اللي يحدد الهدف المناسب ليك.

## أخطاء شائعة

- القياس وأنت **متوتر أو مستعجل**.
- الدراع **متدلي** أو مرفوع زيادة عن مستوى القلب.
- القياس **مرة واحدة** والحكم عليها.
- تغيير جرعة الدوا لوحدك بسبب قراية واحدة: **ده غلط**، ارجع للدكتور.

## إمتى تروح طوارئ فورًا؟

لو الضغط **180/120 أو أكتر** ومعاه: صداع شديد، ألم في الصدر، ضيق نفس، زغللة، تنميل أو ضعف في نص الجسم، أو صعوبة في الكلام.

## أسئلة شائعة

### الجهاز بيطلع أرقام مختلفة كل مرة، ليه؟

الضغط بيتغير طبيعي من دقيقة للتانية. علشان كده خُد **قرايتين أو تلاتة** واحسب المتوسط.

### أقيس على أنهي دراع؟

أول مرة قيس على الاتنين، وبعد كده استخدم **الدراع اللي قرايته أعلى**.

---

تلاقي أجهزة الضغط في قسم [الأجهزة الطبية](/category/devices)، وأدوية الأمراض المزمنة في قسم [الأمراض المزمنة](/category/chronic). ولو محتاج مساعدة في اختيار جهاز [اسأل صيدلي مجانًا](/consultations).

*المعلومات دي عامة وللتوعية، ومش بديل عن استشارة الدكتور أو الصيدلي.*
MD,
                'body_en' => <<<'MD'
Measuring your blood pressure at home helps you and your doctor see your **real blood pressure** away from the stress of the clinic, and shows whether treatment is working. But a poor technique can give numbers far from the truth.

## Choose the right monitor

- A **digital upper-arm monitor** is the most accurate and easiest for most people.
- Wrist monitors can be less accurate if the wrist isn't at heart level.
- **Cuff size matters**: a small cuff on a large arm reads falsely high, and vice versa.

## How to measure correctly

1. **No coffee, tea, smoking or exercise** for 30 minutes before.
2. Empty your bladder first; a full bladder raises the reading.
3. **Sit quietly for 5 minutes** before measuring.
4. Sit on a chair **with your back supported and feet flat**, legs uncrossed.
5. Rest your arm on a table so **the cuff is at heart level**.
6. Put the cuff on **bare skin**, not over clothes, 2–3 cm above the elbow crease.
7. **Don't talk** during the measurement.
8. Take **two readings** a minute apart and record the average.

> Measure **in the morning before medicines and breakfast, and in the evening**, at the same times every day, for a week before seeing your doctor.

## What do the numbers mean?

The first number is **systolic** (the top), the second is **diastolic** (the bottom).

| Reading (mmHg) | Rough meaning |
|---|---|
| Below 120/80 | Normal |
| 120–129 / below 80 | Elevated |
| 130–139 or 80–89 | Stage 1 high blood pressure |
| 140/90 or higher | Stage 2 high blood pressure |
| 180/120 or higher | Danger: repeat it; if it stays high or you have symptoms, go to the emergency room |

Home readings are usually **slightly lower** than clinic readings, and your doctor will set the right target for you.

## Common mistakes

- Measuring when you're **stressed or rushed**.
- Arm **hanging down** or raised above heart level.
- Judging from **a single reading**.
- Changing your medicine dose on your own after one reading: **don't**; talk to your doctor.

## When to go to the emergency room

If your blood pressure is **180/120 or higher** with a severe headache, chest pain, breathlessness, blurred vision, numbness or weakness on one side, or trouble speaking.

## Frequently asked questions

### Why does my monitor give different numbers each time?

Blood pressure naturally changes minute to minute. That's why you take **two or three readings** and average them.

### Which arm should I use?

Measure both the first time, then use **the arm with the higher reading**.

---

Find blood pressure monitors in our [medical devices](/category/devices) section and long-term medicines in [chronic conditions](/category/chronic). Need help choosing a monitor? [Ask a pharmacist for free](/consultations).

*This is general information and not a substitute for advice from your doctor or pharmacist.*
MD,
            ],
            [
                'slug' => 'iron-deficiency-anemia',
                'category' => 'nutrition',
                'title_ar' => 'الأنيميا ونقص الحديد: الأعراض والأكل المفيد وإزاي تاخد أقراص الحديد صح',
                'title_en' => 'Iron deficiency anaemia: symptoms, iron-rich foods and how to take iron tablets',
                'excerpt_ar' => 'تعب، دوخة، ووش شاحب؟ ممكن تكون أنيميا نقص الحديد. اعرف الأعراض، الأكلات الغنية بالحديد، والطريقة الصح لأخذ مكملات الحديد.',
                'excerpt_en' => 'Tired, dizzy and pale? It could be iron deficiency anaemia. Learn the symptoms, iron-rich foods and the right way to take iron supplements.',
                'body_ar' => <<<'MD'
**أنيميا نقص الحديد** من أكتر المشاكل الصحية انتشارًا في مصر، خصوصًا عند الستات والأطفال والحوامل. الحديد مهم علشان الجسم يعمل **الهيموجلوبين** اللي بيشيل الأكسجين للأعضاء.

## أعراض نقص الحديد

- **تعب وإرهاق** من أقل مجهود.
- شحوب الوش وجوه الجفن.
- دوخة وصداع، ونهجان مع طلوع السلم.
- برودة الإيدين والرجلين.
- تساقط الشعر وضعف الضوافر.
- رغبة غريبة في أكل التلج أو الطين أو النشا.

> الأعراض دي ممكن تيجي من أسباب تانية، **والتشخيص بيكون بتحليل دم** (صورة دم كاملة ومخزون الحديد Ferritin).

## مين أكتر ناس معرضين؟

- الستات اللي عندهم **دورة غزيرة**.
- الحوامل والمرضعات.
- الأطفال في فترة النمو، والمراهقين.
- النباتيين، واللي عندهم مشاكل في امتصاص المعدة أو نزيف.

## أكلات غنية بالحديد

| المصدر | أمثلة |
|---|---|
| حيواني (امتصاصه أعلى) | الكبدة، اللحمة الحمرا، الفراخ، السمك، صفار البيض |
| نباتي | العدس، الفول، الحمص، السبانخ، الملوخية، البقدونس، الجرجير، التمر، الفول السوداني |

**افتكر:** فيتامين C بيزوّد امتصاص الحديد النباتي. اعصر **ليمون** على العدس أو السلطة، أو كُل برتقانة بعد الأكل.

**قلل الشاي والقهوة مع الأكل**، لأنهم بيقللوا امتصاص الحديد جدًا. اشربهم بعد الأكل بساعة على الأقل.

## إزاي تاخد أقراص الحديد صح؟

- خدها بالجرعة اللي الدكتور قالها، **ما تاخدش حديد لوحدك لفترات طويلة** من غير تحليل.
- الأفضل على **معدة فاضية** مع عصير برتقان أو كوباية مية، ولو تعبت معدتك خدها بعد أكل خفيف.
- **بعيد عن اللبن والشاي والقهوة ومضادات الحموضة والكالسيوم** بساعتين.
- **البراز الغامق** طبيعي مع الحديد، ما تقلقش منه.
- ممكن يعمل إمساك أو تلبك معدة، اشرب مية كتير وكُل ألياف، واسأل الصيدلي عن نوع تاني لو التعب مستمر.
- كمّل العلاج المدة اللي الدكتور يحددها، لأن الجسم محتاج **شهور يملأ مخزون الحديد** حتى بعد ما التحليل يتحسن.

> **خلي أقراص الحديد بعيد عن الأطفال**: جرعة زيادة من الحديد ممكن تكون خطيرة جدًا على الطفل.

## إمتى تروح للدكتور؟

- لو الأعراض مستمرة أو بتزيد.
- لو في نزيف واضح، أو براز أسود من غير ما تكون بتاخد حديد.
- لو ما فيش تحسن بعد شهر من العلاج.

---

تلاقي مكملات الحديد والفيتامينات في قسم [الفيتامينات والمكملات](/category/vitamins)، ولو محتار في اختيار النوع المناسب [اسأل صيدلي مجانًا](/consultations).

*المعلومات دي عامة وللتوعية، ومش بديل عن استشارة الدكتور أو الصيدلي.*
MD,
                'body_en' => <<<'MD'
**Iron deficiency anaemia** is one of the most common health problems in Egypt, especially among women, children and pregnant women. Iron is needed to make **haemoglobin**, which carries oxygen around the body.

## Symptoms of iron deficiency

- **Tiredness and fatigue** after little effort.
- Pale skin and pale inner eyelids.
- Dizziness, headaches and breathlessness on stairs.
- Cold hands and feet.
- Hair loss and brittle nails.
- Unusual cravings for ice, clay or starch.

> These symptoms can have other causes. **Diagnosis needs a blood test** (complete blood count and ferritin).

## Who is most at risk?

- Women with **heavy periods**.
- Pregnant and breastfeeding women.
- Growing children and teenagers.
- Vegetarians, and people with absorption problems or bleeding.

## Iron-rich foods

| Source | Examples |
|---|---|
| Animal (better absorbed) | Liver, red meat, chicken, fish, egg yolk |
| Plant | Lentils, fava beans, chickpeas, spinach, molokhia, parsley, rocket, dates, peanuts |

**Remember:** vitamin C boosts absorption of plant iron. Squeeze **lemon** on lentils or salad, or have an orange after your meal.

**Avoid tea and coffee with meals**, as they sharply reduce iron absorption. Have them at least an hour after eating.

## How to take iron tablets properly

- Take the dose your doctor prescribed; **don't take iron long-term without a blood test**.
- Best on an **empty stomach** with orange juice or water; if it upsets your stomach, take it after a light snack.
- Keep it **two hours away from milk, tea, coffee, antacids and calcium**.
- **Dark stools** are normal with iron; don't worry.
- It can cause constipation or an upset stomach. Drink plenty of water, eat fibre, and ask your pharmacist about another form if it continues.
- Finish the course your doctor sets: the body needs **months to refill its iron stores**, even after your blood count improves.

> **Keep iron tablets away from children.** An iron overdose can be very dangerous for a child.

## When to see a doctor

- Symptoms that continue or get worse.
- Obvious bleeding, or black stools when you're not taking iron.
- No improvement after a month of treatment.

---

Find iron supplements and vitamins in our [vitamins & supplements](/category/vitamins) section, and if you're not sure which one suits you, [ask a pharmacist for free](/consultations).

*This is general information and not a substitute for advice from your doctor or pharmacist.*
MD,
            ],
            [
                'slug' => 'diaper-rash-baby',
                'category' => 'mother_baby',
                'title_ar' => 'التسلخات عند الأطفال: أسبابها وعلاجها وإزاي تمنعيها',
                'title_en' => 'Diaper rash in babies: causes, treatment and prevention',
                'excerpt_ar' => 'احمرار منطقة الحفاض عند البيبي مشكلة شائعة. اعرفي أسباب التسلخات، الكريمات المناسبة، وإمتى تكون محتاجة دكتور.',
                'excerpt_en' => 'A red diaper area is very common in babies. Learn what causes diaper rash, which creams help, and when it needs a doctor.',
                'body_ar' => <<<'MD'
**تسلخات الحفاض** من أكتر الحاجات اللي بتقلق الأمهات، وهي احمرار وتهيج في الجلد في منطقة الحفاض. الخبر الحلو إنها **غالبًا بسيطة وبتخف في أيام** بالعناية الصح.

## ليه البيبي بيتسلخ؟

- **الرطوبة**: البول والبراز لما يفضلوا على الجلد فترة طويلة.
- **الاحتكاك** بين الحفاض والجلد، خصوصًا لو الحفاض ضيق.
- **الإسهال**: البراز السايل بيهيّج الجلد بسرعة.
- إدخال **أكلات جديدة**، أو لما البيبي أو الأم المرضعة تاخد **مضاد حيوي**.
- حساسية من نوع معين من الحفاضات أو المناديل المبلولة أو الصابون.

## العلاج في البيت

1. **غيري الحفاض كتير**، أول ما يتبل، ومتسيبيهوش لحد ما يتملي.
2. **نضفي بمية فاترة** وقطنة أو قماشة ناعمة، والمناديل المبلولة تكون من غير كحول وريحة.
3. **نشفي الجلد كويس بالطبطبة** مش بالفرك.
4. **سيبي البيبي من غير حفاض** شوية كل يوم علشان الجلد يتنفس.
5. حطي **طبقة تخينة من كريم حاجز** فيه أكسيد الزنك أو البانثينول أو الفازلين في كل تغيير. مش لازم تشيلي الكريم القديم كله، شيلي اللي متوسخ بس.
6. اختاري **مقاس حفاض مناسب** ومش ضيق.

> **ما تستخدميش بودرة التلك**، لأن البيبي ممكن يستنشقها، و**ما تحطيش كريمات كورتيزون أو مضادات فطريات** من غير ما الدكتور يقول.

## التسلخات الفطرية: إزاي تفرّقي؟

لو التسلخ **ما اتحسنش بعد 2–3 أيام** من العناية، أو الاحمرار **أحمر غامق ولامع**، ومعاه **حبوب صغيرة حمرا حوالين الحتة الأساسية**، وموجود جوه ثنيات الجلد، ممكن تكون **عدوى فطرية (كانديدا)**. دي محتاجة كريم مضاد للفطريات **بتعليمات الدكتور**.

## إمتى تروحي للدكتور؟

- لو التسلخ ما اتحسنش بعد **3 أيام**.
- لو فيه **فقاقيع، صديد، قشور صفرا، أو جروح** مفتوحة.
- لو البيبي عنده **سخونية** أو مش مرتاح بشكل غير عادي.
- لو التسلخ انتشر برا منطقة الحفاض.
- لو البيبي **أقل من 6 أسابيع**.

## أسئلة شائعة

### نوع الحفاض بيفرق؟

أيوه. الحفاضات **عالية الامتصاص** بتقلل الرطوبة على الجلد. لو لاحظتي إن نوع معين بيعمل تسلخات، جربي نوع تاني.

### ينفع أستعمل زيت أو نشا؟

النشا ممكن يساعد الفطريات تكبر، والزيوت مش بتعمل حاجز كويس زي كريمات الزنك. **الكريم الحاجز هو الأفضل**.

---

تلاقي الحفاضات وكريمات التسلخات في قسم [الأم والطفل](/category/mother-baby) و[الحفاضات](/category/diapers)، ولو قلقانة على البيبي [اسألي صيدلي مجانًا](/consultations).

*المعلومات دي عامة وللتوعية، ومش بديل عن استشارة الدكتور أو الصيدلي.*
MD,
                'body_en' => <<<'MD'
**Diaper rash** is one of the things that worries parents most: red, irritated skin in the diaper area. The good news is that it's **usually mild and clears in a few days** with the right care.

## Why do babies get diaper rash?

- **Moisture**: urine and stool left on the skin for too long.
- **Friction** between the diaper and the skin, especially if it's tight.
- **Diarrhoea**: loose stools irritate the skin quickly.
- Starting **new foods**, or when the baby or breastfeeding mother takes **antibiotics**.
- Sensitivity to a particular diaper, wet wipe or soap.

## Treatment at home

1. **Change diapers often**, as soon as they're wet, not when they're full.
2. **Clean with lukewarm water** and cotton or a soft cloth; use alcohol-free, fragrance-free wipes.
3. **Pat the skin dry**, don't rub.
4. **Give diaper-free time** every day so the skin can breathe.
5. Apply **a thick layer of barrier cream** with zinc oxide, panthenol or petroleum jelly at every change. You don't need to remove all the old cream, just the soiled part.
6. Choose **the right diaper size**, not too tight.

> **Don't use talcum powder**, as babies can breathe it in, and **don't use steroid or antifungal creams** unless a doctor tells you to.

## Fungal diaper rash: how to tell

If the rash **hasn't improved after 2–3 days** of care, is **deep red and shiny**, has **small red spots around the main patch**, and goes into the skin folds, it may be a **yeast (candida) infection**. That needs an antifungal cream **on a doctor's advice**.

## When to see a doctor

- The rash hasn't improved after **3 days**.
- There are **blisters, pus, yellow crusts or open sores**.
- Your baby has a **fever** or seems unusually unsettled.
- The rash spreads beyond the diaper area.
- Your baby is **under 6 weeks old**.

## Frequently asked questions

### Does the diaper brand matter?

Yes. **Highly absorbent** diapers keep moisture off the skin. If one brand seems to cause rashes, try another.

### Can I use oil or cornstarch?

Cornstarch can help yeast grow, and oils don't form as good a barrier as zinc creams. **A barrier cream is best.**

---

Find diapers and rash creams in our [mother & baby](/category/mother-baby) and [diapers](/category/diapers) sections, and if you're worried about your baby, [ask a pharmacist for free](/consultations).

*This is general information and not a substitute for advice from your doctor or pharmacist.*
MD,
            ],
            [
                'slug' => 'winter-dry-skin-care',
                'category' => 'skincare',
                'title_ar' => 'جفاف البشرة في الشتا: روتين بسيط يرجّع لبشرتك الترطيب',
                'title_en' => 'Dry skin in winter: a simple routine to bring back moisture',
                'excerpt_ar' => 'البشرة بتنشف وتتقشر في الشتا؟ روتين ترطيب سهل للوش والجسم، المكونات اللي تدوري عليها في المرطب، وأخطاء بتزوّد الجفاف.',
                'excerpt_en' => 'Skin getting dry and flaky in winter? An easy moisturising routine for face and body, ingredients to look for, and habits that make dryness worse.',
                'body_ar' => <<<'MD'
مع البرد والهوا الناشف والدُش السخن، البشرة بتفقد مايتها بسرعة، فتلاقيها **مشدودة، متقشرة، وبتهرش**، وأحيانًا بتشقق في الإيدين والشفايف والكعب.

## ليه البشرة بتنشف في الشتا؟

- **الرطوبة في الجو بتقل**، فالمية بتتبخر من الجلد أسرع.
- **المية السخنة جدًا** بتشيل الدهون الطبيعية اللي بتحمي الجلد.
- الصابون القوي والمنظفات اللي فيها كحول أو ريحة نفاذة.
- التدفئة والدفايات بتنشف هوا الأوضة.

## روتين الوش

1. **غسول لطيف** من غير صابون، الصبح وبالليل، بمية فاترة.
2. **مرطب على بشرة لسه رطبة** خلال دقيقتين من الغسيل علشان يحبس المية.
3. **واقي شمس** بالنهار، حتى في الشتا، لأن الأشعة فوق البنفسجية موجودة.
4. بالليل ممكن تستخدمي مرطب **أتقل** شوية من بتاع النهار.

> لو بتستخدمي مقشرات أو منتجات فيها **ريتينول أو أحماض**، قللي عدد المرات في الشتا، لأنها ممكن تزوّد الجفاف والتهيج.

## روتين الجسم والإيدين

- **دُش قصير** (5–10 دقايق) بمية فاترة مش سخنة.
- نشفي بالطبطبة، وحطي **لوشن أو كريم للجسم** على طول.
- **كريم إيدين** بعد كل غسلة إيد، ولبس جوانتي في البرد وفي شغل البيت بالمنظفات.
- للكعب المشقق: كريم فيه **يوريا** بالليل مع شراب قطن.
- للشفايف: **مرطب شفايف** بالفازلين أو زبدة الشيا، وبطّلي تلحسي شفايفك.

## مكونات تدوري عليها في المرطب

| المكوّن | بيعمل إيه |
|---|---|
| الجليسرين وحمض الهيالورونيك | بيشدّوا المية للجلد |
| السيراميد | بيصلّحوا حاجز البشرة |
| اليوريا | بترطّب وبتنعّم القشور |
| الفازلين وزبدة الشيا | بيعملوا طبقة تحبس الرطوبة |

ولو بشرتك حساسة، اختاري منتجات **من غير عطور**.

## نصايح من جوه

- اشربي **مية كفاية** حتى لو مش عطشانة.
- استخدمي **جهاز ترطيب** في الأوضة لو الجو ناشف جدًا.
- البسي هدوم قطن جنب الجلد بدل الصوف المباشر.

## إمتى تروحي لدكتور جلدية؟

لو الجفاف معاه **هرش شديد بيمنع النوم**، احمرار وبقع، تشققات بتنزل دم أو ملتهبة، أو لو ما اتحسنش بعد أسبوعين من الترطيب المنتظم. ممكن يكون **إكزيما** أو حالة محتاجة علاج.

---

تلاقي المرطبات والغسولات اللطيفة في أقسام [المرطبات](/category/moisturizers) و[الغسول](/category/cleansers) و[العناية بالبشرة](/category/skincare)، ولو مش عارفة تختاري [اسألي صيدلي مجانًا](/consultations).

*المعلومات دي عامة وللتوعية، ومش بديل عن استشارة الدكتور أو الصيدلي.*
MD,
                'body_en' => <<<'MD'
With cold weather, dry air and hot showers, skin loses water quickly. It feels **tight, flaky and itchy**, and sometimes cracks on the hands, lips and heels.

## Why does skin get dry in winter?

- **Lower humidity** means water evaporates from the skin faster.
- **Very hot water** strips away the natural oils that protect the skin.
- Harsh soaps and cleansers with alcohol or strong fragrance.
- Heaters dry out the air indoors.

## Face routine

1. **A gentle, soap-free cleanser** morning and night, with lukewarm water.
2. **Moisturiser on still-damp skin** within two minutes of washing to lock water in.
3. **Sunscreen** during the day, even in winter, because UV is still there.
4. At night you can use a slightly **richer** moisturiser than in the day.

> If you use exfoliants or products with **retinol or acids**, use them less often in winter, as they can increase dryness and irritation.

## Body and hands

- **Short showers** (5–10 minutes) in lukewarm, not hot, water.
- Pat dry and apply **body lotion or cream** straight away.
- **Hand cream** after every wash, and gloves in the cold and for housework with detergents.
- For cracked heels: a cream with **urea** at night, with cotton socks.
- For lips: a **lip balm** with petroleum jelly or shea butter, and stop licking your lips.

## Ingredients to look for

| Ingredient | What it does |
|---|---|
| Glycerin and hyaluronic acid | Draw water into the skin |
| Ceramides | Repair the skin barrier |
| Urea | Moisturises and softens flakes |
| Petroleum jelly and shea butter | Form a layer that locks moisture in |

If your skin is sensitive, choose **fragrance-free** products.

## Tips from the inside

- Drink **enough water**, even if you're not thirsty.
- Use a **humidifier** if the air indoors is very dry.
- Wear cotton next to your skin instead of wool directly.

## When to see a dermatologist

If dryness comes with **itching bad enough to stop you sleeping**, red patches, cracks that bleed or look infected, or it doesn't improve after two weeks of regular moisturising. It may be **eczema** or another condition that needs treatment.

---

Find moisturisers and gentle cleansers in our [moisturizers](/category/moisturizers), [cleansers](/category/cleansers) and [skin care](/category/skincare) sections, and if you're not sure what to choose, [ask a pharmacist for free](/consultations).

*This is general information and not a substitute for advice from your doctor or pharmacist.*
MD,
            ],
        ];
    }
}
