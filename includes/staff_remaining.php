<?php
/** Backend read models and database-backed authorization for new staff features. */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/staff_helpers.php';
function remaining_role(array $roles): void {
    require_role($roles);
    $s = db()->prepare('SELECT role,is_active FROM users WHERE id=?');
    $s->execute([current_user()['id']]); $u=$s->fetch();
    if (!$u || !(int)$u['is_active'] || !in_array($u['role'],$roles,true)) { http_response_code(403); exit('Akses ditolak.'); }
}
function remaining_post(array $roles): void {
    remaining_role($roles);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf'] ?? null) || !csrf_verify()) { http_response_code(400); exit('Permintaan tidak valid.'); }
}
function remaining_input(string $key): string {
    $v=$_POST[$key] ?? ''; if (!is_string($v)) throw new DomainException('Input tidak valid.'); return trim($v);
}
function remaining_id(bool $allowNew=false): int {
    $v=remaining_input('id'); if ($allowNew && ($v==='' || $v==='0')) return 0;
    $id=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); if ($id===false) throw new DomainException('ID tidak valid.'); return $id;
}
function remaining_run(string $back, callable $fn): never {
    $pdo=db();
    try { $pdo->beginTransaction(); $msg=$fn($pdo); $pdo->commit(); staff_flash($msg); }
    catch (DomainException $e) { if($pdo->inTransaction()) $pdo->rollBack(); staff_flash($e->getMessage(),'error'); }
    catch (Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); error_log($e->getMessage()); staff_flash('Gagal menyimpan perubahan.','error'); }
    redirect($back);
}
