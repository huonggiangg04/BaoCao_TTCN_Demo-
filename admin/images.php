<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

if (!q("SHOW COLUMNS FROM images LIKE 'symptom_id'")->fetch()) {
    q("ALTER TABLE images ADD symptom_id INT UNSIGNED NULL,
       ADD KEY idx_images_symptom (symptom_id),
       ADD CONSTRAINT fk_images_symptom FOREIGN KEY (symptom_id) REFERENCES symptoms(id) ON DELETE CASCADE");
}

$filters = [
    'all' => ['label' => 'Tất cả ảnh', 'section' => null],
    'articles' => ['label' => 'Bài viết', 'section' => 'articles'],
    'pests' => ['label' => 'Sâu hại', 'section' => 'pests'],
    'diseases' => ['label' => 'Bệnh', 'section' => 'diseases'],
    'symptoms' => ['label' => 'Triệu chứng', 'section' => 'symptoms'],
    'unassigned' => ['label' => 'Chưa gắn', 'section' => 'unassigned'],
];
$filterValue = $_GET['type'] ?? $_POST['type'] ?? 'all';
$filter = is_string($filterValue) && isset($filters[$filterValue]) ? $filterValue : 'all';
$page = max(1, (int)($_GET['page'] ?? $_POST['page'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $imageId = (int)($_POST['id'] ?? 0);
    $imageKind = $_POST['image_kind'] ?? '';
    if ($imageKind === 'thumbnail') {
        $fp = q("SELECT thumbnail FROM posts WHERE id=?", [$imageId])->fetchColumn();
        if ($fp) {
            q("UPDATE posts SET thumbnail=NULL WHERE id=?", [$imageId]);
        }
    } else {
        $image = q("SELECT file_path,post_id FROM images WHERE id=?", [$imageId])->fetch();
        $fp = $image['file_path'] ?? null;
        if ($fp) {
            q("DELETE FROM images WHERE id=?", [$imageId]);
            if ($image['post_id']) {
                $marker = '[[image:' . $fp . ']]';
                q("UPDATE posts SET content=REPLACE(content,?, '') WHERE id=?", [$marker, (int)$image['post_id']]);
            }
        }
    }
    if ($fp) {
        delete_image_file_if_unused($fp);
        flash('success', $imageKind === 'thumbnail' ? 'Đã gỡ ảnh đại diện.' : 'Đã xóa ảnh.');
    }
    redirect('admin/images.php?type=' . rawurlencode($filter) . '&page=' . $page);
}

$page_title = 'Thư viện ảnh';
$active = 'images';

// Đưa ảnh được dán trực tiếp vào nội dung bài viết cũ vào danh sách thư viện.
$postsWithInlineImages = q("SELECT id,title,author_id,content FROM posts WHERE content LIKE '%[[image:%'")->fetchAll();
foreach ($postsWithInlineImages as $inlinePost) {
    if (!preg_match_all('/\[\[image:([a-f0-9]{16}\.(?:jpg|png|gif|webp))\]\]/', $inlinePost['content'], $inlineMatches)) {
        continue;
    }
    foreach (array_unique($inlineMatches[1]) as $inlineFile) {
        if (!is_file(config()['upload_dir'] . $inlineFile)) {
            continue;
        }
        $exists = q("SELECT id FROM images WHERE post_id=? AND file_path=?", [(int)$inlinePost['id'], $inlineFile])->fetchColumn();
        if (!$exists) {
            q("INSERT INTO images (file_path,alt_text,post_id,uploaded_by) VALUES (?,?,?,?)", [$inlineFile, $inlinePost['title'], (int)$inlinePost['id'], $inlinePost['author_id'] ?: null]);
        }
    }
}

$librarySql = "SELECT 'thumbnail' AS image_kind, p.id AS image_id, p.thumbnail AS file_path,
                      p.title AS post_title, p.id AS pid, NULL AS item_name, NULL AS item_id, NULL AS pest_type,
                      p.updated_at AS created_at, 'articles' AS section_type
               FROM posts p
               WHERE p.thumbnail IS NOT NULL AND p.thumbnail<>''
                 AND NOT EXISTS (SELECT 1 FROM images i WHERE i.post_id=p.id AND i.file_path=p.thumbnail)
               UNION ALL
               SELECT 'image' AS image_kind, i.id AS image_id, i.file_path,
                      p.title AS post_title, p.id AS pid, COALESCE(d.name,s.name) AS item_name,
                      COALESCE(d.id,s.id) AS item_id, d.type AS pest_type,
                      i.created_at, CASE
                          WHEN p.id IS NOT NULL THEN 'articles'
                          WHEN d.type='pest' THEN 'pests'
                          WHEN d.type='disease' THEN 'diseases'
                          WHEN s.id IS NOT NULL THEN 'symptoms'
                          ELSE 'unassigned'
                      END AS section_type
               FROM images i
               LEFT JOIN posts p ON p.id=i.post_id
               LEFT JOIN pests d ON d.id=i.pest_id
               LEFT JOIN symptoms s ON s.id=i.symptom_id";

$counts = ['all' => 0, 'articles' => 0, 'pests' => 0, 'diseases' => 0, 'symptoms' => 0, 'unassigned' => 0];
$countRows = q("SELECT section_type,COUNT(*) AS total FROM ($librarySql) AS library GROUP BY section_type")->fetchAll();
foreach ($countRows as $countRow) {
    $counts[$countRow['section_type']] = (int)$countRow['total'];
}
$counts['all'] = array_sum([$counts['articles'], $counts['pests'], $counts['diseases'], $counts['symptoms'], $counts['unassigned']]);

$section = $filters[$filter]['section'];
$total = $filter === 'all' ? $counts['all'] : $counts[$section];
$perPage = 24;
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$where = $section === null ? '' : ' WHERE section_type=?';
$params = $section === null ? [] : [$section];
$rows = q("SELECT * FROM ($librarySql) AS library $where
           ORDER BY created_at DESC, image_id DESC
           LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $params)->fetchAll();
require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="h3 mb-1">Thư viện ảnh</h1>
<p class="text-muted">Ảnh được chia theo nơi sử dụng để bạn tìm và quản lý nhanh hơn.</p>

<nav class="nav nav-pills flex-wrap gap-2 mb-4" aria-label="Phân loại thư viện ảnh">
  <?php foreach ($filters as $key => $item): ?>
    <a class="nav-link d-inline-flex align-items-center gap-2<?= $filter === $key ? ' active' : '' ?>" href="<?= url('admin/images.php?type=' . rawurlencode($key)) ?>" <?= $filter === $key ? 'aria-current="page"' : '' ?>>
      <?= e($item['label']) ?><span class="badge rounded-pill <?= $filter === $key ? 'text-bg-light' : 'text-bg-secondary' ?>"><?= (int)$counts[$key] ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div><h2 class="h5 mb-1"><?= e($filters[$filter]['label']) ?></h2><p class="small text-muted mb-0">Có <?= $total ?> ảnh trong mục này.</p></div>
</div>
<?php if (!$rows): ?><div class="alert alert-light border">Chưa có ảnh trong mục này.</div><?php endif; ?>
<div class="row g-3">
<?php foreach ($rows as $im): ?>
  <div class="col-6 col-md-4 col-lg-2"><div class="card h-100">
    <img class="card-img-top" style="aspect-ratio:4/3;object-fit:cover" src="<?= e(upload_url($im['file_path'])) ?>" alt="">
    <div class="card-body p-2 small">
      <?php if ($im['image_kind'] === 'thumbnail'): ?>
        <span class="badge text-bg-primary mb-1">Ảnh đại diện</span><br>Bài: <a href="<?= url('admin/post_edit.php?id=' . (int)$im['pid']) ?>"><?= e(excerpt($im['post_title'], 30)) ?></a>
      <?php elseif ($im['section_type'] === 'articles'): ?>
        <span class="badge text-bg-secondary mb-1">Ảnh bài viết</span><br>Bài: <a href="<?= url('admin/post_edit.php?id=' . (int)$im['pid']) ?>"><?= e(excerpt($im['post_title'], 30)) ?></a>
      <?php elseif ($im['section_type'] === 'pests' || $im['section_type'] === 'diseases'): ?>
        <span class="badge <?= $im['section_type'] === 'pests' ? 'text-bg-warning' : 'text-bg-danger' ?> mb-1"><?= $im['section_type'] === 'pests' ? 'Sâu hại' : 'Bệnh' ?></span><br><?= e($im['section_type'] === 'pests' ? 'Sâu hại: ' : 'Bệnh: ') ?><a href="<?= url('admin/pest_edit.php?id=' . (int)$im['item_id']) ?>"><?= e(excerpt($im['item_name'], 30)) ?></a>
      <?php elseif ($im['section_type'] === 'symptoms'): ?>
        <span class="badge text-bg-info mb-1">Triệu chứng</span><br>Triệu chứng: <a href="<?= url('admin/symptoms.php?edit=' . (int)$im['item_id']) ?>"><?= e(excerpt($im['item_name'], 30)) ?></a>
      <?php else: ?>
        <span class="badge text-bg-light mb-1">Chưa gắn</span><br><span class="text-muted">Chưa gắn với bài viết, sâu bệnh hoặc triệu chứng.</span>
      <?php endif; ?>
      <form method="post" class="mt-2" data-confirm="<?= $im['image_kind'] === 'thumbnail' ? 'Gỡ ảnh đại diện khỏi bài viết?' : 'Xóa ảnh này?' ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="type" value="<?= e($filter) ?>"><input type="hidden" name="page" value="<?= (int)$page ?>"><input type="hidden" name="image_kind" value="<?= e($im['image_kind']) ?>"><input type="hidden" name="id" value="<?= (int)$im['image_id'] ?>">
        <button class="btn btn-sm btn-outline-danger w-100">Xóa</button>
      </form>
    </div>
  </div></div>
<?php endforeach; ?>
</div>
<div class="mt-4"><?= render_pagination($page, $pages, ['type' => $filter]) ?></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
