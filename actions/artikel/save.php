<?php
require_once __DIR__.'/../../includes/staff_remaining.php';
remaining_post(['staff','admin']);
remaining_run('staff/artikel.php', function(PDO $pdo): string {
    $id=remaining_id(true); $title=remaining_input('title'); $content=remaining_input('content'); $excerpt=remaining_input('excerpt'); $status=remaining_input('status');
    if ($title==='' || mb_strlen($title)>200 || $content==='' || mb_strlen($content)>100000 || mb_strlen($excerpt)>2000 || !in_array($status,['draft','published'],true)) throw new DomainException('Judul, isi, ringkasan atau status tidak valid.');
    $old=null;
    if($id){ $s=$pdo->prepare('SELECT * FROM articles WHERE id=? FOR UPDATE'); $s->execute([$id]); $old=$s->fetch(); if(!$old) throw new DomainException('Artikel tidak ditemukan.'); }
    $slug=$old['slug'] ?? (trim(preg_replace('/[^a-z0-9]+/','-',strtolower($title)),'-') ?: 'artikel');
    if(!$id) $slug=substr($slug,0,180).'-'.bin2hex(random_bytes(6));
    $published=$status==='published' ? ($old['published_at'] ?? date('Y-m-d H:i:s')) : null;
    if($id){ $pdo->prepare('UPDATE articles SET title=?,content=?,excerpt=?,status=?,published_at=? WHERE id=?')->execute([$title,$content,$excerpt,$status,$published,$id]); }
    else { $pdo->prepare('INSERT INTO articles(title,slug,content,excerpt,status,published_at,author_id) VALUES(?,?,?,?,?,?,?)')->execute([$title,$slug,$content,$excerpt,$status,$published,current_user()['id']]); $id=(int)$pdo->lastInsertId(); }
    log_action($pdo,$old?'article.update':'article.create','articles',$id,$old?['title'=>$old['title'],'status'=>$old['status']]:null,['title'=>$title,'status'=>$status]);
    return 'Artikel berhasil disimpan.';
});
