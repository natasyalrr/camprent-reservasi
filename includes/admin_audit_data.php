<?php
require_once __DIR__ . '/staff_remaining.php';

function admin_audit_data(
    string $action = '',
    int $page = 1,
    string $q = '',
    string $date = '',
    int $userId = 0
): array {
    remaining_role(['admin']);

    $page = max(1, min(10000, $page));
    $offset = ($page - 1) * 50;

    $sql = "SELECT
                l.id,
                l.user_id,
                u.full_name,
                u.role,
                l.action,
                l.entity_type,
                l.entity_id,
                l.old_values,
                l.new_values,
                l.ip_address,
                l.created_at
            FROM audit_logs l
            LEFT JOIN users u ON u.id = l.user_id
            WHERE 1=1";

    $params = [];

    if ($action !== '') {
        $sql .= ' AND l.action = ?';
        $params[] = $action;
    }

    if ($q !== '') {
        $sql .= " AND (
            u.full_name LIKE ?
            OR l.action LIKE ?
            OR l.entity_type LIKE ?
            OR l.entity_id LIKE ?
        )";

        $keyword = '%' . $q . '%';

        array_push(
            $params,
            $keyword,
            $keyword,
            $keyword,
            $keyword
        );
    }

    if ($date !== '') {
        $sql .= ' AND DATE(l.created_at) = ?';
        $params[] = $date;
    }

    if ($userId > 0) {
        $sql .= ' AND l.user_id = ?';
        $params[] = $userId;
    }

    $sql .= " ORDER BY l.id DESC LIMIT 50 OFFSET " . $offset;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}