<?php

namespace App\Services\DrugInfo;

use Illuminate\Support\Facades\DB;

/**
 * وصف عربي وإنجليزي لمنتجات دليل الأدوية من البيانات اللي عندنا:
 * الاسم، الشركة، المادة الفعالة، التركيز، الشكل، العبوة، الاستخدامات (عربي من الدليل)
 * وجملة استخدام حسب المجموعة الدوائية (تصنيف الدليل).
 *
 * بيكتب بس في المنتجات اللي وصفها فاضي أو اللي وصفها اتعمل أوتوماتيك قبل كده (description_auto)،
 * فاللي الأدمن كتبه بإيده ما بيتلمسش.
 */
class EgDescriptions
{
    /**
     * المجموعة الدوائية (regex على تصنيف الدليل) → [عربي، إنجليزي، نوع].
     * الترتيب مهم: الأخص الأول. النوع: drug أو care (منتجات عناية/تجميل) أو food.
     */
    private const CLASSES = [
        ['antibiotic with glucocorticoid|antifungal with glucocorticoid',
            'بيجمع بين مادة ضد العدوى وكورتيزون موضعي، وبيُستخدم للالتهابات اللي معاها عدوى في الجلد أو العين أو الودن.',
            'Combines an anti-infective with a topical corticosteroid, used for inflamed infections of the skin, eye or ear.', 'drug'],
        ['antibiotic topical|topical antibiotic',
            'مضاد حيوي موضعي لعلاج العدوى البكتيرية في الجلد، زي الجروح الملتهبة والدمامل.',
            'A topical antibiotic for bacterial skin infections such as infected wounds and boils.', 'drug'],
        ['tubercul',
            'بيُستخدم في علاج الدرن (السل) ضمن خطة علاج كاملة يحددها الدكتور.',
            'Used to treat tuberculosis as part of a full treatment plan set by your doctor.', 'drug'],
        ['antibiotic|penicillin|cephalosporin|quinolone|macrolide|aminoglycoside|carbapenem|anti-?bacterial|tetracycline|glycopeptide|uti infection',
            'مضاد حيوي بيُستخدم لعلاج العدوى البكتيرية، زي التهابات الحلق والصدر والجيوب الأنفية والمسالك البولية والجلد، حسب نوع العدوى ووصف الدكتور.',
            'An antibiotic used to treat bacterial infections such as throat, chest, sinus, urinary and skin infections, depending on the infection and your doctor\'s advice.', 'drug'],
        ['antifung',
            'مضاد للفطريات بيُستخدم لعلاج العدوى الفطرية، زي فطريات الجلد والضوافر والفم والمهبل.',
            'An antifungal used to treat fungal infections of the skin, nails, mouth or vagina.', 'drug'],
        ['anti-?vir',
            'مضاد للفيروسات بيُستخدم لعلاج بعض العدوى الفيروسية، زي الهربس والإنفلونزا والالتهاب الكبدي، حسب نوع الفيروس.',
            'An antiviral used to treat certain viral infections such as herpes, flu or hepatitis, depending on the virus.', 'drug'],
        ['scabicide|anti-lice',
            'بيُستخدم لعلاج الجرب والقمل.',
            'Used to treat scabies and head lice.', 'drug'],
        ['anthelmint|antihelmint',
            'طارد للديدان، بيُستخدم لعلاج الديدان المعوية.',
            'An anthelmintic used to treat intestinal worms.', 'drug'],
        ['antiprotozo|antimalari',
            'بيُستخدم لعلاج العدوى بالطفيليات، زي الأميبا والجيارديا.',
            'Used to treat parasitic infections such as amoeba and giardia.', 'drug'],
        ['antineoplastic|chemotherap',
            'من أدوية علاج الأورام، وبيتاخد تحت إشراف طبيب الأورام.',
            'A cancer treatment medicine, used under the supervision of an oncologist.', 'drug'],
        ['immunosuppress|tnf-inhibitor|multiple sclerosis',
            'بيُستخدم في أمراض المناعة الذاتية وبعد زراعة الأعضاء، وتحت متابعة دكتور متخصص.',
            'Used for autoimmune conditions and after organ transplants, under specialist supervision.', 'drug'],
        ['vaccine',
            'تطعيم بيساعد الجسم يكوّن مناعة ضد مرض معيّن.',
            'A vaccine that helps the body build immunity against a specific disease.', 'drug'],
        ['immunoglobulin',
            'أجسام مضادة بتدّي الجسم حماية أو بتعالج بعض أمراض المناعة، وبتتاخد تحت إشراف طبي.',
            'Antibodies that give protection or treat certain immune conditions, given under medical supervision.', 'drug'],
        ['neuropathic pain',
            'بيُستخدم لعلاج آلام الأعصاب، زي ألم أعصاب السكر والعصب الوركي.',
            'Used to treat nerve pain such as diabetic neuropathy and sciatica.', 'drug'],
        ['antimigraine',
            'بيُستخدم لعلاج نوبات الصداع النصفي (الشقيقة).',
            'Used to treat migraine attacks.', 'drug'],
        ['nsaid|anti-?rheumatic|analgesic anti-inflammatory|anti-inflammatory enzymes|anti[- ]inflammatory',
            'مسكن ومضاد للالتهاب، بيُستخدم لآلام العضلات والمفاصل والضهر والأسنان والدورة الشهرية، وبيقلل التورم.',
            'A painkiller and anti-inflammatory used for muscle, joint, back, dental and period pain, and to reduce swelling.', 'drug'],
        ['antipyretic|analgesic',
            'مسكن وخافض للحرارة، بيُستخدم للصداع وآلام الجسم والأسنان والسخونية.',
            'A painkiller and fever reducer used for headaches, body aches, toothache and fever.', 'drug'],
        ['muscle relaxant',
            'مرخي للعضلات، بيُستخدم لتخفيف الشد والتقلصات العضلية.',
            'A muscle relaxant used to relieve muscle spasms and stiffness.', 'drug'],
        ['antigout',
            'بيُستخدم لعلاج النقرس وتقليل حمض اليوريك.',
            'Used to treat gout and lower uric acid.', 'drug'],
        ['osteoporosis',
            'بيُستخدم لعلاج هشاشة العظام والوقاية منها.',
            'Used to treat and prevent osteoporosis.', 'drug'],
        ['chondroprotect|joints arthritis',
            'بيدعم صحة المفاصل والغضاريف، وبيُستخدم في خشونة المفاصل.',
            'Supports joint and cartilage health, used for osteoarthritis.', 'food'],
        ['osmotic diuretic|normal saline|ringer|sterile solution|hypoalbuminemia',
            'محلول طبي بيُستخدم في المستشفيات والعيادات تحت إشراف طبي.',
            'A medical solution used in hospitals and clinics under medical supervision.', 'drug'],
        ['antihypertens|anti-hypertens|beta blocker|alpha1 blocker',
            'بيُستخدم لعلاج ارتفاع ضغط الدم، وبعضه بيُستخدم كمان لأمراض القلب.',
            'Used to treat high blood pressure, and some are also used for heart conditions.', 'drug'],
        ['diuretic',
            'مدر للبول، بيُستخدم لعلاج ارتفاع الضغط وتجمع السوائل والتورم.',
            'A diuretic used for high blood pressure, fluid retention and swelling.', 'drug'],
        ['anti-ischemic|antianginal|antiarrhythm|heart failure',
            'بيُستخدم لعلاج أمراض القلب، زي الذبحة الصدرية وعدم انتظام ضربات القلب وضعف عضلة القلب.',
            'Used to treat heart conditions such as angina, irregular heartbeat and heart failure.', 'drug'],
        ['antihyperlipid|statin',
            'بيُستخدم لتقليل الكوليسترول والدهون الثلاثية في الدم، وبيقلل خطر أمراض القلب.',
            'Used to lower cholesterol and triglycerides and reduce the risk of heart disease.', 'drug'],
        ['anticoagul|antiplat',
            'بيُستخدم لزيادة سيولة الدم ومنع الجلطات.',
            'Used to thin the blood and prevent clots.', 'drug'],
        ['haemostatic|hemostatic|bleed|coagulation factor',
            'بيُستخدم لوقف النزيف أو علاج مشاكل تجلط الدم.',
            'Used to stop bleeding or treat blood clotting disorders.', 'drug'],
        ['cerebral circulat|blood circulation|vascular-protecting',
            'بيُستخدم لتحسين الدورة الدموية وحماية الأوعية الدموية، زي الدوالي ودوران المخ.',
            'Used to improve circulation and protect blood vessels, such as for varicose veins and brain circulation.', 'drug'],
        ['haemorrhoid|hemorrhoid',
            'بيُستخدم لعلاج البواسير وتخفيف الألم والهرش والتورم.',
            'Used to treat haemorrhoids and relieve pain, itching and swelling.', 'drug'],
        ['anti-?diabet|antihypoglycemic|insulin',
            'بيُستخدم لعلاج مرض السكر وضبط مستوى السكر في الدم.',
            'Used to treat diabetes and control blood sugar.', 'drug'],
        ['thyroid',
            'بيُستخدم لعلاج اضطرابات الغدة الدرقية.',
            'Used to treat thyroid disorders.', 'drug'],
        ['contracepti',
            'وسيلة لمنع الحمل، وبعضها بيُستخدم لتنظيم الدورة الشهرية.',
            'A contraceptive, some of which are also used to regulate periods.', 'drug'],
        ['infertility|progesterone|hypothalmic hormone',
            'علاج هرموني بيُستخدم في تأخر الإنجاب وتنظيم الهرمونات ودعم الحمل، تحت متابعة الدكتور.',
            'A hormonal treatment used for fertility, hormone balance and pregnancy support, under medical supervision.', 'drug'],
        ['androgen|growth hormone',
            'علاج هرموني بيُستخدم لتعويض نقص بعض الهرمونات تحت إشراف طبي.',
            'A hormone treatment used to replace certain hormones under medical supervision.', 'drug'],
        ['prolactin|dopamine d2 agonist',
            'بيُستخدم لعلاج ارتفاع هرمون البرولاكتين (هرمون اللبن).',
            'Used to treat high prolactin levels.', 'drug'],
        ['peptic ulcer|proton pump|antacid',
            'بيُستخدم لعلاج الحموضة وارتجاع المريء وقرحة المعدة والاتني عشر.',
            'Used to treat heartburn, acid reflux and stomach or duodenal ulcers.', 'drug'],
        ['antiemetic|5-ht3',
            'بيُستخدم لعلاج الغثيان والترجيع.',
            'Used to treat nausea and vomiting.', 'drug'],
        ['antidiarr|travelers diarrhea',
            'بيُستخدم لعلاج الإسهال.',
            'Used to treat diarrhoea.', 'drug'],
        ['^ors$|oral rehydration',
            'أملاح لتعويض السوائل والأملاح اللي الجسم بيفقدها مع الإسهال والترجيع.',
            'Oral rehydration salts to replace fluids and salts lost with diarrhoea and vomiting.', 'drug'],
        ['laxative',
            'ملين بيُستخدم لعلاج الإمساك.',
            'A laxative used to treat constipation.', 'drug'],
        ['antispasmod',
            'مضاد للتقلصات، بيُستخدم لتقلصات المعدة والقولون والمغص.',
            'An antispasmodic used for stomach cramps, colon spasms and colic.', 'drug'],
        ['antiflatulent|git disturbances|digestive enzyme|motility',
            'بيُستخدم لعلاج الانتفاخ والغازات وعسر الهضم.',
            'Used to relieve bloating, gas and indigestion.', 'drug'],
        ['probiotic',
            'بروبيوتيك (بكتيريا نافعة) بيساعد على توازن البكتيريا في الأمعاء وتحسين الهضم.',
            'A probiotic (good bacteria) that helps balance gut flora and support digestion.', 'food'],
        ['ulcerative colitis',
            'بيُستخدم لعلاج التهاب القولون التقرحي وأمراض الأمعاء الالتهابية.',
            'Used to treat ulcerative colitis and inflammatory bowel disease.', 'drug'],
        ['liver support|jaundice',
            'بيُستخدم لدعم صحة الكبد ووظايفه.',
            'Used to support liver health and function.', 'drug'],
        ['incontinence|incotinence|overactive bladder|antimuscarinic',
            'بيُستخدم لعلاج المثانة العصبية وكثرة التبول وسلس البول.',
            'Used to treat overactive bladder, frequent urination and urinary incontinence.', 'drug'],
        ['urination-difficulty|prostate|urinary',
            'بيُستخدم لعلاج صعوبة التبول ومشاكل البروستاتا والمسالك البولية.',
            'Used for difficulty passing urine, prostate problems and urinary tract issues.', 'drug'],
        ['kidney failure|alkalinizer',
            'بيُستخدم لدعم الكلى وعلاج حموضة البول والمساعدة في منع الحصوات.',
            'Used to support the kidneys, reduce urine acidity and help prevent stones.', 'drug'],
        ['psychiatric|antidepress|antipsychot|anxiolytic',
            'من أدوية الصحة النفسية، بيُستخدم لعلاج الاكتئاب أو القلق أو الاضطرابات النفسية حسب تشخيص الدكتور.',
            'A mental health medicine used for depression, anxiety or other conditions as diagnosed by your doctor.', 'drug'],
        ['anti-?epilep|anticonvuls',
            'بيُستخدم لعلاج الصرع ومنع التشنجات، وبعضه بيُستخدم لآلام الأعصاب.',
            'Used to treat epilepsy and prevent seizures; some are also used for nerve pain.', 'drug'],
        ['parkinson|dopamine agonist',
            'بيُستخدم لعلاج مرض باركنسون (الشلل الرعاش).',
            'Used to treat Parkinson\'s disease.', 'drug'],
        ['acetylcholinesterase|anticholinesterase|nootropic',
            'بيُستخدم لتحسين الذاكرة والتركيز، وفي علاج الزهايمر.',
            'Used to improve memory and focus, and in Alzheimer\'s treatment.', 'drug'],
        ['attention-deficit',
            'بيُستخدم لعلاج اضطراب فرط الحركة وتشتت الانتباه.',
            'Used to treat ADHD.', 'drug'],
        ['sleep aid',
            'بيساعد على النوم وتحسين جودته.',
            'Helps you fall asleep and improves sleep quality.', 'drug'],
        ['smoking cessation',
            'بيساعد على الإقلاع عن التدخين.',
            'Helps you stop smoking.', 'drug'],
        ['ophthalmic antihistamin',
            'قطرة لعلاج حساسية العين والهرش والاحمرار.',
            'Eye drops for eye allergy, itching and redness.', 'drug'],
        ['antihistamin|anti-histamin|antiallergy|diamine oxidase',
            'مضاد للحساسية، بيُستخدم لحساسية الأنف والعطس والهرش والأرتيكاريا.',
            'An antihistamine used for hay fever, sneezing, itching and hives.', 'drug'],
        ['glucocorticoid with keratolytic|psoriasis',
            'بيُستخدم لعلاج الصدفية والقشور السميكة في الجلد.',
            'Used to treat psoriasis and thick, scaly skin.', 'drug'],
        ['glucocorticoid|corticosteroid',
            'كورتيزون بيُستخدم لتقليل الالتهاب والحساسية، في الجلد أو الصدر أو المفاصل حسب نوع المستحضر.',
            'A corticosteroid used to reduce inflammation and allergy in the skin, chest or joints, depending on the product.', 'drug'],
        ['bronchodilat|asthma',
            'بيُستخدم لعلاج الربو وضيق التنفس وتوسيع الشعب الهوائية.',
            'Used to treat asthma and breathlessness by opening the airways.', 'drug'],
        ['mucolytic',
            'مذيب للبلغم، بيُستخدم للكحة اللي معاها بلغم.',
            'A mucolytic used for chesty coughs with phlegm.', 'drug'],
        ['antituss|anti-? ?cough|cough',
            'بيُستخدم لعلاج الكحة وتهدئتها.',
            'Used to relieve and calm coughs.', 'drug'],
        ['cold drug|cold product',
            'بيُستخدم لتخفيف أعراض البرد والإنفلونزا، زي الصداع والسخونية واحتقان الأنف والرشح.',
            'Used to relieve cold and flu symptoms such as headache, fever, blocked and runny nose.', 'drug'],
        ['nasal decongest|nasal congest|decongestant|nasal spray|nasal care',
            'بيُستخدم لتخفيف احتقان الأنف والجيوب الأنفية.',
            'Used to relieve a blocked nose and sinus congestion.', 'drug'],
        ['sore throat|mouth spray',
            'بيُستخدم لتخفيف التهاب وألم الحلق.',
            'Used to soothe a sore throat.', 'drug'],
        ['antiglaucoma',
            'قطرة لعلاج المياه الزرقا (الجلوكوما) وتقليل ضغط العين.',
            'Eye drops to treat glaucoma and lower eye pressure.', 'drug'],
        ['eye lubricant|corneal',
            'بيُستخدم لترطيب العين وعلاج الجفاف والحرقان.',
            'Used to lubricate the eyes and relieve dryness and burning.', 'drug'],
        ['mydriatic',
            'قطرة لتوسيع حدقة العين، بتُستخدم في فحص العين وبعض الالتهابات.',
            'Eye drops that dilate the pupil, used for eye examinations and some inflammations.', 'drug'],
        ['contact lens',
            'محلول لتنظيف وحفظ العدسات اللاصقة.',
            'A solution for cleaning and storing contact lenses.', 'care'],
        ['anaesthe|anesthe',
            'مخدر بيُستخدم في العمليات أو للتخدير الموضعي تحت إشراف طبي.',
            'An anaesthetic used in procedures or for local numbing under medical supervision.', 'drug'],
        ['radiographic',
            'صبغة بتُستخدم في الأشعة والفحوصات التشخيصية.',
            'A contrast agent used in X-rays and diagnostic scans.', 'drug'],
        ['iron|anemia|hematopoietic',
            'بيُستخدم لعلاج الأنيميا ونقص الحديد.',
            'Used to treat anaemia and iron deficiency.', 'food'],
        ['folic',
            'حمض الفوليك، مهم قبل وأثناء الحمل ولعلاج بعض أنواع الأنيميا.',
            'Folic acid, important before and during pregnancy and for certain types of anaemia.', 'food'],
        ['vitamin b',
            'فيتامين ب بيُستخدم لدعم الأعصاب وعلاج التنميل ونقص فيتامين ب.',
            'Vitamin B used to support the nerves and treat numbness and vitamin B deficiency.', 'food'],
        ['vitamin d|calcium',
            'بيُستخدم لتقوية العظام والأسنان وعلاج نقص الكالسيوم وفيتامين د.',
            'Used to strengthen bones and teeth and treat calcium and vitamin D deficiency.', 'food'],
        ['vitamin c|immun',
            'بيُستخدم لدعم المناعة ومقاومة نزلات البرد.',
            'Used to support immunity and help fight colds.', 'food'],
        ['vitamin e',
            'فيتامين هـ، مضاد أكسدة بيدعم صحة البشرة والشعر.',
            'Vitamin E, an antioxidant that supports skin and hair health.', 'food'],
        ['vitamin k',
            'فيتامين ك، مهم لتجلط الدم.',
            'Vitamin K, important for blood clotting.', 'food'],
        ['omega|evening primrose',
            'بيدعم صحة القلب والمخ والمفاصل والبشرة.',
            'Supports heart, brain, joint and skin health.', 'food'],
        ['tonic for men|aphrodisiac',
            'مكمل بيدعم صحة الرجل والطاقة والحيوية.',
            "A supplement that supports men's health, energy and vitality.", 'food'],
        ['weight loss|weight control',
            'بيساعد في إنقاص الوزن والتحكم في الشهية مع نظام أكل صحي.',
            'Helps with weight loss and appetite control alongside a healthy diet.', 'food'],
        ['lactagogue',
            'بيساعد على إدرار لبن الأم أثناء الرضاعة.',
            'Helps increase breast milk supply.', 'food'],
        ['zinc|magnesium|potassium|amino acid',
            'مكمل غذائي لتعويض نقص المعادن والعناصر المهمة للجسم.',
            'A supplement to replace important minerals and nutrients.', 'food'],
        ['hypo-allergenic milk|lactose free milk|extra care milk|milk',
            'لبن أطفال (تغذية) بتركيبة مناسبة لسن الطفل واحتياجه.',
            'Infant formula with a recipe suited to the baby\'s age and needs.', 'food'],
        ['sweetener',
            'محلي صناعي من غير سكر، مناسب لمرضى السكر واللي بيتبعوا رجيم.',
            'A sugar-free sweetener suitable for people with diabetes or on a diet.', 'food'],
        ['multi[- ]?vitamin|vitamins?$|antioxidant|supplement|nutritive|tonic',
            'مكمل غذائي بيدعم الصحة العامة والطاقة ويعوّض نقص الفيتامينات والمعادن.',
            'A food supplement that supports general health and energy and makes up for vitamin and mineral shortfalls.', 'food'],
        ['drinks',
            'مشروب غذائي صحي.',
            'A healthy nutritional drink.', 'food'],
        ['sun ?block|sunscreen',
            'واقي شمس بيحمي البشرة من أشعة الشمس الضارة والتصبغات والحروق.',
            'A sunscreen that protects the skin from harmful UV rays, pigmentation and sunburn.', 'care'],
        ['anti-acne|acne',
            'بيُستخدم لعلاج حب الشباب والرؤوس السودا وتقليل إفرازات البشرة الدهنية.',
            'Used to treat acne and blackheads and reduce oiliness.', 'care'],
        ['whitening',
            'بيساعد على تفتيح البشرة وتوحيد لونها وتقليل التصبغات والبقع الداكنة.',
            'Helps brighten the skin, even out skin tone and reduce dark spots.', 'care'],
        ['scar',
            'بيساعد على تحسين شكل الندبات وآثار الجروح والحبوب.',
            'Helps improve the look of scars and marks from wounds and acne.', 'care'],
        ['eye contour',
            'للعناية بمنطقة حوالين العين وتقليل الهالات السودا والانتفاخ.',
            'Cares for the eye area and reduces dark circles and puffiness.', 'care'],
        ['firming',
            'بيساعد على شد البشرة وتقليل الترهل والتجاعيد.',
            'Helps firm the skin and reduce sagging and wrinkles.', 'care'],
        ['diaper rash',
            'بيُستخدم لعلاج والوقاية من التسلخات عند الأطفال.',
            'Used to treat and prevent nappy rash.', 'care'],
        ['healing topical',
            'بيساعد على التئام الجروح والحروق البسيطة والتشققات.',
            'Helps heal minor wounds, burns and cracked skin.', 'care'],
        ['soothing',
            'بيهدّي البشرة المتهيجة ويقلل الاحمرار والهرش.',
            'Soothes irritated skin and reduces redness and itching.', 'care'],
        ['moistur|emollient',
            'مرطب بيعالج جفاف البشرة ويحافظ على نعومتها.',
            'A moisturiser that treats dry skin and keeps it soft.', 'care'],
        ['facial cleanser|facial wash|soap',
            'بينضّف البشرة ويشيل الزيوت والشوائب من غير ما ينشّفها.',
            'Cleanses the skin and removes oil and impurities without drying it.', 'care'],
        ['anti-dandruff',
            'بيُستخدم لعلاج قشرة الشعر وهرش فروة الراس.',
            'Used to treat dandruff and an itchy scalp.', 'care'],
        ['hirsutism',
            'بيُستخدم لتقليل نمو الشعر الزايد.',
            'Used to reduce unwanted hair growth.', 'drug'],
        ['hair',
            'للعناية بالشعر وفروة الراس، وبيساعد على تقوية الشعر وتقليل تساقطه.',
            'Cares for hair and scalp, helping to strengthen hair and reduce hair fall.', 'care'],
        ['skin care',
            'منتج عناية بالبشرة بيحافظ على صحتها ونضارتها.',
            'A skincare product that keeps the skin healthy and radiant.', 'care'],
        ['vaginal|intimate|feminine',
            'للعناية بالمنطقة الحساسة والحفاظ على توازنها ونظافتها.',
            'For intimate care, keeping the area clean and balanced.', 'care'],
        ['oral care|mouth wash',
            'للعناية بالفم والأسنان واللثة ورائحة الفم.',
            'For mouth, teeth and gum care and fresh breath.', 'care'],
        ['massage',
            'للاستخدام الموضعي لتخفيف آلام العضلات والمفاصل والشد.',
            'Applied to the skin to relieve muscle and joint aches and stiffness.', 'care'],
        ['antiseptic',
            'مطهر بيُستخدم لتنظيف الجروح والجلد والوقاية من العدوى.',
            'An antiseptic used to clean wounds and skin and prevent infection.', 'care'],
        ['keratolytic',
            'بيُستخدم لتقشير الجلد السميك والكالو والسنط.',
            'Used to remove thick skin, corns and warts.', 'drug'],
        ['baby care',
            'منتج عناية بالأطفال لطيف على بشرة الطفل.',
            "A baby care product that is gentle on a baby's skin.", 'care'],
        ['enzyme replacement',
            'علاج تعويضي لبعض أمراض نقص الإنزيمات، تحت إشراف دكتور متخصص.',
            'Replacement therapy for certain enzyme deficiency conditions, under specialist supervision.', 'drug'],
        ['lubricant',
            'مزلق مائي للاستخدام الشخصي.',
            'A water-based personal lubricant.', 'care'],
        ['cns',
            'من أدوية الجهاز العصبي، وبيتاخد حسب تشخيص الدكتور.',
            'A nervous system medicine, taken as diagnosed by your doctor.', 'drug'],
    ];

    private const FORMS = [
        'Tablets' => ['أقراص', 'tablets'], 'Capsules' => ['كبسولات', 'capsules'], 'Cream' => ['كريم', 'cream'],
        'Injection' => ['حقن', 'injection'], 'Syrup' => ['شراب', 'syrup'], 'Powder' => ['بودرة', 'powder'],
        'Gel' => ['جل', 'gel'], 'Drops' => ['نقط', 'drops'], 'Spray' => ['بخاخ', 'spray'],
        'Suspension' => ['معلّق (شراب)', 'suspension'], 'Ointment' => ['مرهم', 'ointment'],
    ];

    private const UNITS = [
        'Tablets' => 'قرص', 'Tablet' => 'قرص', 'Capsules' => 'كبسولة', 'Capsule' => 'كبسولة', 'Sachets' => 'كيس', 'Ampoules' => 'أمبول',
        'Vials' => 'فيال', 'Vial' => 'فيال', 'Suppositories' => 'لبوسة', 'ml' => 'مل', 'gm' => 'جم', 'mg' => 'مجم', 'Pieces' => 'قطعة',
    ];

    /** [ar, en, kind] للمجموعة الدوائية، أو null */
    public static function classOf(?string $egCategory): ?array
    {
        $c = strtolower(trim((string) $egCategory));
        if ($c === '') {
            return null;
        }
        foreach (self::CLASSES as [$re, $ar, $en, $kind]) {
            if (preg_match('~'.$re.'~', $c)) {
                return [$ar, $en, $kind];
            }
        }

        return null;
    }

    /**
     * @param  object|array  $p  صف منتج (name_ar, name_en, active_ingredient, strength, dosage_form, pack_size, requires_prescription, eg_data)
     * @param  array{ar:?string,en:?string}  $brand
     * @param  array{ar:?string,en:?string}  $category  اسم قسم المتجر
     * @return array{ar:string, en:string}
     */
    public static function make(object|array $p, array $brand = [], array $category = []): array
    {
        $p = (object) $p;
        $eg = is_array($p->eg_data ?? null) ? $p->eg_data : (json_decode((string) ($p->eg_data ?? ''), true) ?: []);
        $class = self::classOf($eg['category'] ?? null);
        $uses = self::uses($eg['uses'] ?? null, ($p->name_en ?? '').' '.($p->active_ingredient ?? ''));
        $active = trim((string) ($p->active_ingredient ?? ''));
        $strength = trim((string) ($p->strength ?? ''));
        $form = self::FORMS[$p->dosage_form ?? ''] ?? null;
        $pack = trim((string) ($p->pack_size ?? ''));
        $rx = (bool) ($p->requires_prescription ?? false);
        $kind = $rx ? 'drug' : ($class[2] ?? ($active !== '' ? 'drug' : 'care'));
        $nameAr = trim((string) ($p->name_ar ?: $p->name_en));
        $nameEn = trim((string) ($p->name_en ?: $p->name_ar));

        // ===== عربي =====
        $ar = [];
        $intro = $nameAr.(($brand['ar'] ?? null) ? ' من إنتاج '.$brand['ar'] : '');
        $intro .= $active !== '' ? '، والمادة الفعالة فيه '.$active.($strength !== '' ? ' بتركيز '.$strength : '').'.' : '.';
        $ar[] = $intro;
        if ($class) {
            $ar[] = $class[0];
        } elseif (! $uses && ($category['ar'] ?? null)) {
            $ar[] = 'من منتجات قسم '.$category['ar'].'.';
        }
        if ($uses) {
            $ar[] = "بيُستخدم في:\n".implode("\n", array_map(fn ($u) => '• '.$u.'.', $uses));
        }
        $details = array_filter([
            $form ? 'الشكل: '.$form[0] : null,
            $pack !== '' ? 'العبوة: '.self::packAr($pack) : null,
        ]);
        if ($details) {
            $ar[] = implode(' · ', $details);
        }
        $ar[] = match ($kind) {
            'drug' => $rx
                ? 'دوا بروشتة: بيتصرف بوصفة من الدكتور، وتقدر ترفع صورة الروشتة على الموقع وإحنا نجهّزهولك. التزم بالجرعة والمدة اللي حددها الدكتور.'
                : 'اقرا النشرة الداخلية قبل الاستخدام، واسأل الصيدلي لو بتاخد أدوية تانية أو عندك حمل أو رضاعة أو مرض مزمن.',
            'food' => 'مكمل غذائي مش بديل عن الأكل المتوازن. التزم بالجرعة المكتوبة على العبوة، واسأل الدكتور لو عندك حمل أو مرض مزمن.',
            default => 'استخدمه حسب التعليمات المكتوبة على العبوة، ولو بشرتك حساسة جرّبه الأول على جزء صغير.',
        };
        $ar[] = 'متوفر عندنا بالسعر الرسمي، مع توصيل للبيت أو استلام من أقرب فرع.';

        // ===== English =====
        $en = [];
        $intro = $nameEn.(($brand['en'] ?? null) ? ' by '.$brand['en'] : '');
        $intro .= $active !== '' ? ', containing '.$active.($strength !== '' ? ' '.$strength : '').' as the active ingredient.' : '.';
        $en[] = $intro;
        if ($class) {
            $en[] = $class[1];
        } elseif ($category['en'] ?? null) {
            $en[] = 'Part of our '.$category['en'].' range.';
        }
        $details = array_filter([
            $form ? 'Form: '.ucfirst($form[1]) : null,
            $pack !== '' ? 'Pack: '.$pack : null,
        ]);
        if ($details) {
            $en[] = implode(' · ', $details);
        }
        $en[] = match ($kind) {
            'drug' => $rx
                ? 'Prescription medicine: dispensed with a doctor\'s prescription. You can upload a photo of your prescription on the site and we\'ll prepare it for you. Follow the dose and duration your doctor set.'
                : 'Read the leaflet before use, and ask the pharmacist if you take other medicines, are pregnant or breastfeeding, or have a long-term condition.',
            'food' => 'A food supplement is not a substitute for a balanced diet. Follow the dose on the pack, and ask your doctor if you are pregnant or have a long-term condition.',
            default => 'Use as directed on the pack, and if your skin is sensitive, try it on a small area first.',
        };
        $en[] = 'Available at the official price, with home delivery or pickup from your nearest branch.';

        return ['ar' => implode("\n\n", $ar), 'en' => implode("\n\n", $en)];
    }

    /** جمع الوحدة مع الأعداد من 3 لـ 10 */
    private const PLURALS = ['قرص' => 'أقراص', 'كبسولة' => 'كبسولات', 'كيس' => 'أكياس', 'أمبول' => 'أمبولات', 'فيال' => 'فيالات', 'لبوسة' => 'لبوس', 'قطعة' => 'قطع'];

    /** "30 Tablets" → "30 قرص"، "10 Tablets" → "10 أقراص" */
    private static function packAr(string $pack): string
    {
        $out = preg_replace_callback('/[A-Za-z]+/', fn ($m) => self::UNITS[$m[0]] ?? self::UNITS[ucfirst(strtolower($m[0]))] ?? $m[0], $pack);

        return preg_replace_callback('/(?<![\d.])(\d+)\s+(\S+)/u', function ($m) {
            $n = (int) $m[1];

            return $m[1].' '.($n >= 3 && $n <= 10 ? (self::PLURALS[$m[2]] ?? $m[2]) : $m[2]);
        }, $out);
    }

    /**
     * الاستخدامات كنقط قصيرة (6 بالكتير). الفقرة الطويلة بتتقسم جمل،
     * والجملة اللي فيها اسم تجاري لاتيني مش اسم المنتج ولا مادته الفعالة بتتشال (الدليل أحيانًا بيشرح باسم دوا تاني).
     */
    public static function uses(?string $raw, string $own = ''): array
    {
        $own = strtolower($own);
        $items = [];
        $foreign = []; // أسامي أدوية تانية الدليل بيشرح بيها
        foreach (EgDrugs::usesList($raw) as $u) {
            foreach (preg_split('/(?<=[.!؟?])\s+/u', $u) as $sentence) {
                $sentence = preg_replace('/^[\s.،:]+|[\s.،:]+$/u', '', $sentence);
                if (mb_strlen($sentence) < 8) {
                    continue;
                }
                preg_match_all('/(\p{Arabic}+)?\s*\(([A-Za-z][A-Za-z \-]{2,})\)/u', $sentence, $m, PREG_SET_ORDER);
                foreach ($m as $hit) {
                    if (! str_contains($own, strtolower(trim($hit[2])))) {
                        if (($hit[1] ?? '') !== '') {
                            $foreign[] = $hit[1];
                        }

                        continue 2;
                    }
                }
                if ($foreign) {
                    $sentence = preg_replace('/(?<!\p{Arabic})('.implode('|', array_map(fn ($w) => preg_quote($w, '/'), $foreign)).')(?!\p{Arabic})/u', 'الدوا ده', $sentence);
                }
                $items[] = \Illuminate\Support\Str::limit($sentence, 180);
                if (count($items) === 6) {
                    return $items;
                }
            }
        }

        return $items;
    }

    /**
     * يكتب الوصف لمنتجات الدليل اللي وصفها فاضي أو أوتوماتيك.
     *
     * @return int عدد المنتجات اللي اتكتبلها وصف
     */
    public static function fill(?array $ids = null): int
    {
        $brands = DB::table('brands')->get(['id', 'name_ar', 'name_en'])->keyBy('id');
        $cats = DB::table('categories')->get(['id', 'name_ar', 'name_en'])->keyBy('id');
        $count = 0;

        DB::table('products')->whereNotNull('eg_data')->whereNull('deleted_at')
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->where(fn ($q) => $q->where('description_auto', true)
                ->orWhere(fn ($w) => $w->where(fn ($x) => $x->whereNull('description_ar')->orWhere('description_ar', ''))
                    ->where(fn ($x) => $x->whereNull('description_en')->orWhere('description_en', ''))))
            ->select(['id', 'name_ar', 'name_en', 'active_ingredient', 'strength', 'dosage_form', 'pack_size', 'requires_prescription', 'eg_data', 'brand_id', 'category_id', 'description_ar', 'description_en'])
            ->orderBy('id')
            ->chunkById(1000, function ($rows) use ($brands, $cats, &$count) {
                DB::transaction(function () use ($rows, $brands, $cats, &$count) {
                    foreach ($rows as $r) {
                        $b = $brands[$r->brand_id] ?? null;
                        $c = $cats[$r->category_id] ?? null;
                        $d = self::make($r, ['ar' => $b?->name_ar, 'en' => $b?->name_en], ['ar' => $c?->name_ar, 'en' => $c?->name_en]);
                        if ($d['ar'] !== $r->description_ar || $d['en'] !== $r->description_en) {
                            DB::table('products')->where('id', $r->id)
                                ->update(['description_ar' => $d['ar'], 'description_en' => $d['en'], 'description_auto' => true]);
                            $count++;
                        }
                    }
                });
            });

        return $count;
    }
}
