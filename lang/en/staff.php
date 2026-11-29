<?php

return [
    'title' => 'Staff',
    'add' => 'Add Staff Member',
    'edit' => 'Edit Staff Member',
    'save' => 'Save',
    'member' => 'Member',
    'you' => 'You',
    'activity' => 'Activity',
    'activity_line' => ':orders order updates · :rx prescriptions',
    'no_branch' => 'No branch',
    'disabled' => 'Disabled',
    'warn_no_branch' => ':count pharmacist(s) have no branch and will not see any orders.',
    'section_account' => 'Account',
    'phone_hint' => 'Can be used to sign in instead of the email.',
    'hint_admin' => 'Admins have full access across all branches.',
    'hint_pharmacist' => 'Pharmacists only see their own branch\'s orders and prescriptions.',
    'password_keep' => 'Leave empty to keep the current password.',
    'password_hint' => 'At least 8 characters with letters and numbers.',
    'password_confirm' => 'Confirm password',

    'created' => ':name was added.',
    'updated' => ':name was saved.',
    'err_self' => 'You cannot deactivate yourself or remove your own admin role.',
    'err_last_admin' => 'At least one active admin is required.',
    'err_branch_required' => 'Please choose a branch for the pharmacist.',

    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Mobile',
        'role' => 'Role',
        'branch_id' => 'Branch',
        'password' => 'Password',
        'is_active' => 'Account enabled',
    ],
    'hint_courier' => 'Couriers sign in on the same page and only see orders assigned to them from their branch.',
];
