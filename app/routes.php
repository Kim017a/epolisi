<?php
/**
 * Jadual laluan: 'laluan' => [fail_controller, fungsi, akses, kaedah?]
 * akses: guest (belum log masuk) | any (mana-mana pengguna log masuk) | admin | staff
 * kaedah: POST = hanya POST dibenarkan; tiada = GET/POST
 */
return [
    // Pengesahan
    'login'  => ['auth', 'auth_login', 'guest'],
    'forgot' => ['auth', 'auth_forgot', 'guest'],
    'logout' => ['auth', 'auth_logout', 'any', 'POST'],
    'lang'   => ['common', 'set_language', 'public'],   // tukar bahasa (BM / EN)

    // Staf
    'staff/dashboard'   => ['staff', 'staff_dashboard', 'staff'],
    'staff/policies'    => ['staff', 'staff_policies', 'staff'],
    'staff/policy'      => ['staff', 'staff_policy', 'staff'],
    'staff/acknowledge' => ['staff', 'staff_acknowledge', 'staff', 'POST'],
    'staff/history'     => ['staff', 'staff_history', 'staff'],
    'forms/my'          => ['forms', 'forms_my', 'member'],     // borang staf / intern / vendor
    'forms/fill'        => ['forms', 'forms_fill', 'member'],
    'staff/byod'        => ['forms', 'forms_legacy', 'any'],    // pautan lama
    'staff/byod/form'   => ['forms', 'forms_legacy', 'any'],

    // Dikongsi
    'file'                  => ['common', 'file_serve', 'any'],
    'forms/file'            => ['forms', 'forms_file', 'any'],         // lampiran lama (admin borang / pemilik)
    'forms/print'           => ['forms', 'forms_print', 'any'],        // cetak borang (admin borang / pemilik)
    'byod/print'            => ['forms', 'forms_legacy', 'any'],
    'notifications'         => ['common', 'notifications_index', 'any'],
    'notifications/open'    => ['common', 'notifications_open', 'any'],
    'notifications/readall' => ['common', 'notifications_readall', 'any', 'POST'],
    'profile'               => ['common', 'profile', 'any'],
    'profile/password'      => ['common', 'profile_password', 'any', 'POST'],

    // Admin
    'admin/dashboard'       => ['admin', 'admin_dashboard', 'admin'],
    'admin/policies'        => ['policies', 'policies_index', 'admin'],
    'admin/policy/form'     => ['policies', 'policies_form', 'admin'],
    'admin/policy/show'     => ['policies', 'policies_show', 'admin'],
    'admin/policy/status'   => ['policies', 'policies_status', 'admin', 'POST'],
    'admin/policy/delete'   => ['policies', 'policies_delete', 'admin', 'POST'],
    'admin/policy/lock'     => ['policies', 'policies_lock', 'admin', 'POST'],
    'admin/policy/assign'   => ['policies', 'policies_assign', 'admin', 'POST'],
    'admin/policy/unassign' => ['policies', 'policies_unassign', 'admin', 'POST'],
    'admin/categories'      => ['policies', 'categories_index', 'admin'],
    'admin/category/delete' => ['policies', 'categories_delete', 'admin', 'POST'],

    'admin/staff'             => ['staff_admin', 'staffadm_index', 'admin'],
    'admin/staff/form'        => ['staff_admin', 'staffadm_form', 'admin'],
    'admin/staff/toggle'      => ['staff_admin', 'staffadm_toggle', 'admin', 'POST'],
    'admin/staff/reset'       => ['staff_admin', 'staffadm_reset', 'admin', 'POST'],
    'admin/staff/delete'      => ['staff_admin', 'staffadm_bulk_delete', 'admin', 'POST'],
    'admin/departments'       => ['staff_admin', 'dept_index', 'admin'],
    'admin/department/delete' => ['staff_admin', 'dept_delete', 'admin', 'POST'],

    'admin/records'         => ['records', 'records_index', 'admin'],
    'admin/records/remind'  => ['records', 'records_remind', 'admin', 'POST'],
    'admin/records/export'  => ['records', 'records_export', 'admin'],
    'admin/reports'         => ['records', 'reports_index', 'admin'],
    'admin/reports/export'  => ['records', 'reports_export', 'admin'],
    'admin/reports/print'   => ['records', 'reports_print', 'admin'],
    'admin/logs'            => ['records', 'logs_index', 'admin'],

    // Borang BYOD intern (Super Admin & Admin Sumber Manusia sahaja — disemak dalam controller)
    'admin/forms'           => ['forms', 'forms_admin_index', 'admin'],
    'admin/forms/send'      => ['forms', 'forms_send', 'admin', 'POST'],
    'admin/forms/view'      => ['forms', 'forms_admin_view', 'admin'],
    'admin/forms/decide'    => ['forms', 'forms_decide', 'admin', 'POST'],
    'admin/forms/cancel'    => ['forms', 'forms_cancel', 'admin', 'POST'],
    'admin/forms/delete'    => ['forms', 'forms_bulk_delete', 'admin', 'POST'],
    'admin/forms/settings'  => ['forms', 'forms_settings_edit', 'admin'],
    'admin/forms/new'       => ['forms', 'forms_template_new', 'admin'],
    'admin/forms/tdelete'   => ['forms', 'forms_template_delete', 'admin', 'POST'],
    'admin/byod'            => ['forms', 'forms_legacy', 'any'],      // pautan lama
    'admin/byod/view'       => ['forms', 'forms_legacy', 'any'],

    // Super Admin sahaja
    'admin/access'          => ['staff_admin', 'access_index', 'super'],
];
