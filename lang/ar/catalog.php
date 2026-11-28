<?php

return [
    'products_count' => 'المنتجات',
    'confirm_delete' => 'متأكد إنك عايز تحذف ":name"؟',
    'activated' => 'تم تفعيل ":name".',
    'deactivated' => 'تم إيقاف ":name".',

    'fields' => [
        'name_ar' => 'الاسم بالعربي',
        'name_en' => 'الاسم بالإنجليزي',
        'parent_id' => 'القسم الرئيسي',
        'icon' => 'الأيقونة',
        'sort_order' => 'الترتيب',
        'image' => 'صورة القسم',
        'logo' => 'اللوجو',
        'is_active' => 'ظاهر في المتجر',
        'remove_image' => 'حذف الصورة',
        'remove_logo' => 'حذف اللوجو',
    ],

    'categories' => [
        'title' => 'الأقسام',
        'category' => 'القسم',
        'add' => 'إضافة قسم',
        'edit' => 'تعديل قسم',
        'no_parent' => '— قسم رئيسي —',
        'parent_locked' => 'القسم ده تحته أقسام فرعية، فلازم يفضل قسم رئيسي.',
        'created' => 'تم إضافة القسم ":name".',
        'updated' => 'تم حفظ القسم ":name".',
        'deleted' => 'تم حذف القسم ":name".',
        'err_self_parent' => 'القسم ما ينفعش يبقى تابع لنفسه.',
        'err_has_children' => 'القسم ده تحته أقسام فرعية، فما ينفعش يبقى قسم فرعي.',
        'err_delete_products' => 'ما ينفعش تحذف ":name" لأن فيه :count منتج. انقل المنتجات لقسم تاني أو أوقف القسم بدل حذفه.',
        'err_delete_children' => 'ما ينفعش تحذف ":name" لأن تحته أقسام فرعية. احذفها أو انقلها الأول.',
    ],

    'brands' => [
        'title' => 'الماركات',
        'brand' => 'الماركة',
        'add' => 'إضافة ماركة',
        'edit' => 'تعديل ماركة',
        'search' => 'ابحث باسم الماركة',
        'products_link' => ':count منتج',
        'created' => 'تم إضافة الماركة ":name".',
        'updated' => 'تم حفظ الماركة ":name".',
        'deleted' => 'تم حذف الماركة ":name".',
        'err_delete_products' => 'ما ينفعش تحذف ":name" لأن عليها :count منتج. أوقف الماركة بدل حذفها.',
    ],
];
