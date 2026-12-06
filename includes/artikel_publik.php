<?php
/**
 * artikel_publik.php — membaca artikel yang SUDAH DIPUBLIKASIKAN dari tabel `articles`
 * untuk halaman publik (user/artikel.php, user/artikel-detail.php).
 * Draft tidak pernah ditampilkan.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Tambah field turunan: menit baca (±200 kata/menit) dan tanggal tampil. */
function artikel_siap_tampil(array $r): array
{
    $teks = trim((string) ($r['content'] ?? ''));
    $kata = count(preg_split('/\s+/u', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    $r['menit']   = max(1, (int) ceil($kata / 200));
    $r['tanggal'] = $r['published_at'] ?: $r['created_at'];
    return $r;
}

/** Daftar artikel terbit, terbaru dulu. */
function artikel_terbit(?int $limit = null): array
{
    $sql = "SELECT id, title, slug, excerpt, content, published_at, created_at
              FROM articles
             WHERE status = 'published'
          ORDER BY published_at DESC, id DESC";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }
    try {
        return array_map('artikel_siap_tampil', db()->query($sql)->fetchAll());
    } catch (Throwable $e) {
        error_log($e->getMessage());
        return [];
    }
}

/** Satu artikel terbit berdasarkan slug, atau null jika tidak ada / masih draft. */
function artikel_by_slug(string $slug): ?array
{
    if ($slug === '' || strlen($slug) > 220) {
        return null;
    }
    try {
        $st = db()->prepare(
            "SELECT id, title, slug, excerpt, content, published_at, created_at
               FROM articles
              WHERE slug = ? AND status = 'published'
              LIMIT 1"
        );
        $st->execute([$slug]);
        $row = $st->fetch();
        return $row ? artikel_siap_tampil($row) : null;
    } catch (Throwable $e) {
        error_log($e->getMessage());
        return null;
    }
}
