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
    'staff/byod'        => ['byod', 'byod_my', 'staff'],
    'staff/byod/form'   => ['byod', 'byod_fill', 'staff'],

    // Dikongsi
    'file'                  => ['common', 'file_serve', 'any'],
    'byod/file'             => ['byod', 'byod_file', 'any'],          // borang BYOD (HR / intern pemilik)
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
    'admin/byod'            => ['byod', 'byod_admin_index', 'admin'],
    'admin/byod/send'       => ['byod', 'byod_send', 'admin', 'POST'],
    'admin/byod/view'       => ['byod', 'byod_admin_view', 'admin'],
    'admin/byod/cancel'     => ['byod', 'byod_cancel', 'admin', 'POST'],

    // Super Admin sahaja
    'admin/access'          => ['staff_admin', 'access_index', 'super'],
];
