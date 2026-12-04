<?php
require_once __DIR__.'/staff_remaining.php';
function admin_audit_data(string $action='', int $page=1): array {
    remaining_role(['admin']); $page=max(1,min(10000,$page)); $offset=($page-1)*50;
    $s=db()->prepare('SELECT l.id,l.user_id,u.full_name,l.action,l.entity_type,l.entity_id,l.created_at FROM audit_logs l LEFT JOIN users u ON u.id=l.user_id WHERE (? = \'\' OR l.action=?) ORDER BY l.id DESC LIMIT 50 OFFSET '.$offset);
    $s->execute([$action,$action]); return $s->fetchAll();
}
