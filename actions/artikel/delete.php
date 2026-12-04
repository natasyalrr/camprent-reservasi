<?php
require_once __DIR__.'/../../includes/staff_remaining.php';
remaining_post(['staff','admin']);
remaining_run('staff/artikel.php', function(PDO $pdo): string {
    $id=remaining_id(); $s=$pdo->prepare('SELECT title,status FROM articles WHERE id=? FOR UPDATE'); $s->execute([$id]); $old=$s->fetch();
    if(!$old) throw new DomainException('Artikel tidak ditemukan.');
    $pdo->prepare('DELETE FROM articles WHERE id=?')->execute([$id]);
    log_action($pdo,'article.delete','articles',$id,$old,null); return 'Artikel dihapus.';
});
