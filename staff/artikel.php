<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_article_data.php';

require_once __DIR__ . '/../includes/staff_remaining.php';
remaining_role(['staff', 'admin']);

$pageTitle = "Artikel";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface antialiased";
$activeMenu = 'artikel';

// Ambil seluruh artikel dari database.
$articles = staff_article_data();

$totalArticles = count($articles);

$totalPublished = count(array_filter(
    $articles,
    fn($a) => $a['status'] === 'published'
));

$totalDraft = count(array_filter(
    $articles,
    fn($a) => $a['status'] === 'draft'
));

// Pencarian dan filter.
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';

$filteredArticles = array_filter(
    $articles,
    function ($a) use ($q, $status) {
        $matchSearch = $q === '' ||
            mb_stripos($a['title'], $q) !== false ||
            mb_stripos((string) $a['excerpt'], $q) !== false;

        $matchStatus = $status === '' ||
            $a['status'] === $status;

        return $matchSearch && $matchStatus;
    }
);

require __DIR__ . '/../includes/layout_staff_top.php';
?>
<main class="w-full pt-16 bg-surface"><div class="max-w-[1440px] mx-auto px-margin-desktop py-space-lg"><div class="flex flex-col w-full">
  <?= staff_flash_render() ?>
<!-- Top Utility Bar: Title & High-level Statistics -->
<section class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md mb-space-lg">
<div class="flex flex-col gap-space-xs max-w-2xl">
<div class="inline-flex items-center gap-2 text-primary font-label-md text-label-md">
<span class="material-symbols-outlined text-[18px]">menu_book</span>
<span class="tracking-wider uppercase">Pusat Publikasi &amp; Edukasi</span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight leading-tight">
        Manajemen Artikel &amp; Edukasi Petualangan
      </h1>
<p class="font-body-md text-body-md text-on-surface-variant">
        Publikasi panduan keselamatan pendakian, review gear outdoor, tips Leave No Trace, dan informasi kondisi cuaca gunung Nusantara.
      </p>
</div>
<!-- Quick Metric Ribbons -->
<div class="flex items-center gap-space-sm bg-surface-container p-1.5 rounded-xl shadow-sm self-start lg:self-auto">
<div class="flex items-center gap-2 px-space-md py-2 bg-surface-container-lowest rounded-lg">
<span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase">Terbit</span>
<span class="font-label-lg text-label-lg text-on-surface"><?= $totalPublished ?> Artikel</span>
</div>
</div>
<div class="flex items-center gap-2 px-space-md py-2 bg-surface-container-lowest rounded-lg">
<span class="w-2.5 h-2.5 rounded-full bg-tertiary-fixed-dim"></span>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase">Draft</span>
<span class="font-label-lg text-label-lg text-on-surface"><?= $totalDraft ?> Menunggu</span>
</div>
</div>
<div class="flex items-center gap-2 px-space-md py-2 bg-surface-container-lowest rounded-lg">
<span class="material-symbols-outlined text-[18px] text-secondary">trending_up</span>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase">Total Artikel</span>
<span class="font-label-lg text-label-lg text-on-surface"><?= $totalArticles ?> Artikel</span>
</div>
</div>
</div>
</section>

<!-- Interactive Controls Bar -->
<section class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm mb-space-lg flex flex-col md:flex-row items-center justify-between gap-space-md">

<form method="get"
class="flex flex-col sm:flex-row items-center gap-space-sm w-full md:w-auto flex-1">

    <div class="relative w-full sm:max-w-xs">

        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">
            search
        </span>

        <input
            class="w-full pl-9 pr-space-md py-2 text-body-sm font-body-sm bg-surface-container-low rounded-lg text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20"
            placeholder="Cari judul artikel..."
            type="text"
            name="q"
            value="<?= e($q) ?>"
        />

    </div>

    <select
        name="status"
        class="w-full sm:w-auto px-3 py-2 text-label-lg font-label-lg bg-surface-container-low text-on-surface rounded-lg cursor-pointer">

        <option value="">Semua Status</option>

        <option value="published"
            <?= $status === 'published' ? 'selected' : '' ?>>
            Terbit (Aktif)
        </option>

        <option value="draft"
            <?= $status === 'draft' ? 'selected' : '' ?>>
            Draft (Belum Rilis)
        </option>

    </select>

    <button type="submit"
        class="px-4 py-2 rounded-lg bg-secondary-container text-on-secondary-container font-label-md">
        Cari
    </button>

    <a href="<?= e(url('staff/artikel.php')) ?>"
        class="px-4 py-2 rounded-lg bg-surface-container text-on-surface">
        Reset
    </a>

</form>

<button
    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-space-md py-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg transition-transform active:scale-95 shadow-sm"
    id="btnOpenModal"
    type="button">

    <span class="material-symbols-outlined text-[20px]">add</span>
    <span>Tulis Artikel Baru</span>

</button>

</section>

<!-- CRUD Table Component -->
<section class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-xl">

<div class="overflow-x-auto">

<table class="w-full text-left border-collapse">

<thead>
<tr class="bg-surface-container-low text-on-surface-variant font-label-md text-label-md uppercase tracking-wider">

    <th class="py-space-md px-space-md">Info Artikel</th>

    <th class="py-space-md px-space-md">Penulis</th>

    <th class="py-space-md px-space-md">Tanggal Update</th>

    <th class="py-space-md px-space-md">Status</th>

    <th class="py-space-md px-space-md">Total Dilihat</th>

    <th class="py-space-md px-space-md text-right">Aksi</th>

</tr>
</thead>
<tbody class="divide-y divide-surface-container font-body-sm text-body-sm text-on-surface">

<?php foreach ($filteredArticles as $a): ?>

<tr class="hover:bg-surface-container-low/50 transition-colors">

    <!-- Info Artikel -->
    <td class="py-space-md px-space-md max-w-md">

        <div class="flex items-start gap-space-sm">

            <div class="w-20 h-16 rounded-lg bg-surface-container-high flex items-center justify-center flex-shrink-0 text-primary">
                <span class="material-symbols-outlined text-[24px]">
                    article
                </span>
            </div>

            <div class="flex flex-col min-w-0">

                <span class="font-headline-sm text-headline-sm font-semibold text-on-surface leading-snug line-clamp-1">
                    <?= e($a['title']) ?>
                </span>

                <p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2 mt-0.5">
                    <?= e((string) ($a['excerpt'] ?? '')) ?>
                </p>

            </div>
        </div>
    </td>

    <!-- Penulis -->
    <td class="py-space-md px-space-md whitespace-nowrap">
        <?= e($a['author_name'] ?? '-') ?>
    </td>

    <!-- Tanggal Update -->
    <td class="py-space-md px-space-md whitespace-nowrap">

        <div class="flex flex-col">

            <span class="font-label-lg text-label-lg">
                <?= e(date('d M Y', strtotime($a['updated_at']))) ?>
            </span>

            <span class="font-label-sm text-label-sm text-on-surface-variant">
                <?= e(date('H:i', strtotime($a['updated_at']))) ?> WIB
            </span>

        </div>
    </td>

    <!-- Status -->
    <td class="py-space-md px-space-md whitespace-nowrap">

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md
            <?= $a['status'] === 'published'
                ? 'bg-secondary-container text-on-secondary-container'
                : 'bg-tertiary-fixed text-on-tertiary-fixed' ?>">

            <span class="w-1.5 h-1.5 rounded-full bg-current"></span>

            <?= $a['status'] === 'published' ? 'Terbit' : 'Draft' ?>

        </span>

    </td>

    <!-- Total Dilihat -->
    <td class="py-space-md px-space-md whitespace-nowrap">
        -
    </td>

    <!-- Aksi -->
    <td class="py-space-md px-space-md whitespace-nowrap text-right">

        <div class="inline-flex items-center gap-1">

            <button
                type="button"
                title="Lihat Artikel"
                class="p-1.5 rounded-lg text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                data-article="<?= e(json_encode($a, JSON_INVALID_UTF8_SUBSTITUTE)) ?>"
                onclick="previewArticle(JSON.parse(this.dataset.article))">

                <span class="material-symbols-outlined text-[20px]">
                    visibility
                </span>

            </button>

            <button
                type="button"
                title="Edit Artikel"
                class="p-1.5 rounded-lg text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                data-article="<?= e(json_encode($a, JSON_INVALID_UTF8_SUBSTITUTE)) ?>"
                onclick="editArticle(JSON.parse(this.dataset.article))">

                <span class="material-symbols-outlined text-[20px]">
                    edit
                </span>

            </button>

            <form
                method="post"
                action="<?= e(url('actions/artikel/delete.php')) ?>"
                onsubmit="return confirm('Yakin ingin menghapus artikel ini?')">

                <?= csrf_field() ?>

                <input type="hidden" name="id"
                    value="<?= (int) $a['id'] ?>">

                <button
                    type="submit"
                    title="Hapus Artikel"
                    class="p-1.5 rounded-lg text-on-surface-variant hover:text-error hover:bg-error-container transition-colors">

                    <span class="material-symbols-outlined text-[20px]">
                        delete
                    </span>

                </button>

            </form>

        </div>
    </td>

</tr>

<?php endforeach; ?>

<?php if (!$filteredArticles): ?>

<tr>
    <td colspan="6" class="py-8 text-center text-on-surface-variant">
        Tidak ada artikel ditemukan.
    </td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>

<!-- Table Pagination -->
<div class="flex items-center justify-between px-space-md py-3 bg-surface-container-low border-t border-surface-container text-body-sm font-body-sm text-on-surface-variant">

    <span>
        Menampilkan <?= count($filteredArticles) ?>
        dari total <?= $totalArticles ?> artikel
    </span>

</div>
</section>

<!-- MODAL: Tulis / Edit Artikel -->

<div id="articleModal"
class="fixed inset-0 z-50 bg-inverse-surface/40 backdrop-blur-sm hidden items-center justify-center p-space-md overflow-y-auto">

<form
    id="articleForm"
    method="post"
    action="<?= e(url('actions/artikel/save.php')) ?>"
    class="bg-surface-container-lowest rounded-xl shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden my-auto">

    <?= csrf_field() ?>

    <input type="hidden" name="id" id="articleId" value="0">

    <!-- Header -->
    <div class="flex items-center justify-between px-space-lg py-4 border-b border-surface-container bg-surface-container-low">

        <div class="flex items-center gap-2">

            <span class="material-symbols-outlined text-primary text-[24px]">
                edit_note
            </span>

            <div class="flex flex-col">

                <h3 id="modalTitle"
                    class="font-headline-sm text-headline-sm text-on-surface font-semibold">
                    Editor Artikel Edukasi CampRent
                </h3>

                <span class="font-label-sm text-label-sm text-on-surface-variant">
                    Formulir kurasi materi panduan mendaki dan konservasi
                </span>

            </div>
        </div>

        <button
            class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center text-on-surface-variant hover:text-on-surface"
            id="btnCloseModal"
            type="button">

            <span class="material-symbols-outlined text-[18px]">
                close
            </span>

        </button>

    </div>

    <!-- Modal Body -->
    <div class="p-space-lg overflow-y-auto flex flex-col gap-space-md">

        <div class="flex flex-col gap-1.5">

            <label class="font-label-md text-label-md text-on-surface">
                Judul Artikel *
            </label>

            <input
                class="w-full px-space-md py-2 text-body-md font-body-md bg-surface-container-low rounded-lg text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20"
                type="text"
                name="title"
                id="articleTitle"
                maxlength="200"
                required
            />

        </div>

        <div class="flex flex-col gap-1.5">

            <label class="font-label-md text-label-md text-on-surface">
                Penulis / Kontributor
            </label>

            <input
                class="w-full px-space-md py-2 bg-surface-container-low rounded-lg text-on-surface"
                type="text"
                id="articleAuthor"
                value="<?= e(current_user()['nama']) ?>"
                readonly
            />

        </div>

        <div class="flex flex-col gap-1.5">

            <label class="font-label-md text-label-md text-on-surface">
                Ringkasan Singkat (Excerpt)
            </label>

            <textarea
                class="w-full px-space-md py-2 text-body-sm font-body-sm bg-surface-container-low rounded-lg text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20"
                name="excerpt"
                id="articleExcerpt"
                rows="3"
                maxlength="2000"
            ></textarea>

        </div>

        <div class="flex flex-col gap-1.5">

            <label class="font-label-md text-label-md text-on-surface">
                Isi Lengkap Artikel Edukasi *
            </label>

            <textarea
                class="w-full px-space-md py-3 text-body-md font-body-md bg-surface-container-low rounded-lg text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20"
                name="content"
                id="articleContent"
                rows="12"
                maxlength="100000"
                required
            ></textarea>

        </div>

    </div>

    <!-- Footer -->
    <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-space-sm px-space-lg py-4 border-t border-surface-container bg-surface-container-low">

        <button
            class="w-full sm:w-auto px-space-md py-2 rounded-lg font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container"
            id="btnCancelModal"
            type="button">

            Batal

        </button>

        <div id="articleSubmitButtons"
            class="flex items-center gap-space-sm w-full sm:w-auto">

            <button
                class="flex-1 sm:flex-initial px-space-md py-2 rounded-lg font-label-lg text-label-lg text-primary border border-primary/30 hover:bg-surface-container"
                type="submit"
                name="status"
                value="draft">

                Simpan sebagai Draft

            </button>

            <button
                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-space-lg py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg shadow-sm"
                type="submit"
                name="status"
                value="published">

                <span class="material-symbols-outlined text-[18px]">
                    check_circle
                </span>

                <span>Terbitkan Sekarang</span>

            </button>

        </div>
    </div>

</form>

</div>

<script>

const articleModal = document.getElementById('articleModal');
const articleForm = document.getElementById('articleForm');

const currentAuthor = document.getElementById('articleAuthor').value;

function openArticleModal() {
    articleModal.classList.remove('hidden');
    articleModal.classList.add('flex');
}

function closeArticleModal() {
    articleModal.classList.add('hidden');
    articleModal.classList.remove('flex');
}

function setArticleReadonly(readonly) {

    ['articleTitle', 'articleExcerpt', 'articleContent']
        .forEach(id => {
            document.getElementById(id).readOnly = readonly;
        });

    document.getElementById('articleSubmitButtons')
        .classList.toggle('hidden', readonly);

}

function newArticle() {

    articleForm.reset();

    document.getElementById('articleId').value = '0';
    document.getElementById('articleAuthor').value = currentAuthor;

    document.getElementById('modalTitle').textContent =
        'Tulis Artikel Baru';

    setArticleReadonly(false);

    openArticleModal();

}

function editArticle(article) {

    document.getElementById('articleId').value = article.id;
    document.getElementById('articleTitle').value = article.title || '';
    document.getElementById('articleExcerpt').value = article.excerpt || '';
    document.getElementById('articleContent').value = article.content || '';

    document.getElementById('articleAuthor').value =
        article.author_name || '-';

    document.getElementById('modalTitle').textContent =
        'Edit Artikel';

    setArticleReadonly(false);

    openArticleModal();

}

function previewArticle(article) {

    editArticle(article);

    document.getElementById('modalTitle').textContent =
        'Detail Artikel';

    setArticleReadonly(true);

}

document.getElementById('btnOpenModal')
    .addEventListener('click', newArticle);

document.getElementById('btnCloseModal')
    .addEventListener('click', closeArticleModal);

document.getElementById('btnCancelModal')
    .addEventListener('click', closeArticleModal);

articleModal.addEventListener('click', function(event) {
    if (event.target === articleModal) {
        closeArticleModal();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeArticleModal();
    }
});

</script>

</div></div></main>
<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
