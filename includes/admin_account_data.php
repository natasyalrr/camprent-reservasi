<?php
require_once __DIR__.'/staff_remaining.php';
function admin_account_data(): array {
    remaining_role(['admin']);
    return db()->query('SELECT id,full_name,email,phone,role,is_active,created_at,updated_at FROM users ORDER BY id DESC')->fetchAll();
}
