<?php
require_once __DIR__.'/staff_remaining.php';
function staff_article_data(): array {
    remaining_role(['staff','admin']);
    return db()->query('SELECT a.*,u.full_name AS author_name FROM articles a LEFT JOIN users u ON u.id=a.author_id ORDER BY a.updated_at DESC,a.id DESC')->fetchAll();
}
