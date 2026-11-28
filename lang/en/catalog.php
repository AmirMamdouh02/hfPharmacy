<?php

return [
    'products_count' => 'Products',
    'confirm_delete' => 'Are you sure you want to delete ":name"?',
    'activated' => '":name" is now active.',
    'deactivated' => '":name" was deactivated.',

    'fields' => [
        'name_ar' => 'Arabic name',
        'name_en' => 'English name',
        'parent_id' => 'Parent category',
        'icon' => 'Icon',
        'sort_order' => 'Order',
        'image' => 'Category image',
        'logo' => 'Logo',
        'is_active' => 'Visible in store',
        'remove_image' => 'Remove image',
        'remove_logo' => 'Remove logo',
    ],

    'categories' => [
        'title' => 'Categories',
        'category' => 'Category',
        'add' => 'Add Category',
        'edit' => 'Edit Category',
        'no_parent' => '— Top level —',
        'parent_locked' => 'This category has sub-categories, so it must stay top level.',
        'created' => 'Category ":name" was added.',
        'updated' => 'Category ":name" was saved.',
        'deleted' => 'Category ":name" was deleted.',
        'err_self_parent' => 'A category cannot be its own parent.',
        'err_has_children' => 'This category has sub-categories, so it cannot become a sub-category.',
        'err_delete_products' => 'Cannot delete ":name" because it has :count products. Move them or deactivate the category instead.',
        'err_delete_children' => 'Cannot delete ":name" because it has sub-categories. Delete or move them first.',
    ],

    'brands' => [
        'title' => 'Brands',
        'brand' => 'Brand',
        'add' => 'Add Brand',
        'edit' => 'Edit Brand',
        'search' => 'Search by brand name',
        'products_link' => ':count products',
        'created' => 'Brand ":name" was added.',
        'updated' => 'Brand ":name" was saved.',
        'deleted' => 'Brand ":name" was deleted.',
        'err_delete_products' => 'Cannot delete ":name" because :count products use it. Deactivate it instead.',
    ],
];
