<?php
require_once __DIR__.'/../../includes/staff_remaining.php';
remaining_post(['admin']);
remaining_run('admin/akun.php', function(PDO $pdo): string {
    $id=remaining_id(); $role=remaining_input('role'); $active=remaining_input('is_active');
    if(!in_array($role,['user','staff','admin'],true)||!in_array($active,['0','1'],true)) throw new DomainException('Role atau status tidak valid.');
    if($id===(int)current_user()['id']) throw new DomainException('Tidak boleh mengubah akun sendiri.');
    // Serialize account changes and verify the acting admin inside the transaction.
    $admins=$pdo->query("SELECT id FROM users WHERE role='admin' AND is_active=1 ORDER BY id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array((int)current_user()['id'],array_map('intval',$admins),true)) throw new DomainException('Hak admin tidak aktif.');
    $s=$pdo->prepare('SELECT role,is_active FROM users WHERE id=? FOR UPDATE'); $s->execute([$id]); $old=$s->fetch();
    if(!$old) throw new DomainException('Akun tidak ditemukan.');
    $pdo->prepare('UPDATE users SET role=?,is_active=? WHERE id=?')->execute([$role,(int)$active,$id]);
    log_action($pdo,'user.update','users',$id,$old,['role'=>$role,'is_active'=>(int)$active]); return 'Akun diperbarui.';
});
