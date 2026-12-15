<?php
require_once __DIR__ . '/../includes/functions_public.php';
require_once __DIR__ . '/../includes/auth.php';

// Chuẩn hóa bộ lọc chuyên mục, tìm kiếm, sắp xếp và phân trang trước khi truy vấn chủ đề.
$categories = q('SELECT id,name,description,sort_order FROM forum_categories ORDER BY sort_order,id')->fetchAll();
$categoryValue = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$categoryId = $categoryValue && $categoryValue > 0 ? (int)$categoryValue : 0;
$selectedCategory = null;
foreach ($categories as $category) {
    if ((int)$category['id'] === $categoryId) {
        $selectedCategory = $category;
    }
}
$categoryId = $selectedCategory ? $categoryId : 0;
$searchValue = $_GET['q'] ?? '';
$search = is_string($searchValue) ? trim($searchValue) : '';
$sortValue = $_GET['sort'] ?? 'latest';
$sort = is_string($sortValue) && $sortValue === 'new' ? 'new' : 'latest';
$pageValue = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = max(1, (int)$pageValue);
$perPage = 15;

$where = [];
$params = [];
if ($categoryId) {
    $where[] = 't.category_id=?';
    $params[] = $categoryId;
}
if ($search !== '') {
    $where[] = '(t.title LIKE ? OR t.body LIKE ?)';
    $like = like_escape($search);
    array_push($params, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$totalThreads = (int)q("SELECT COUNT(*) FROM forum_threads t $whereSql", $params)->fetchColumn();
$pages = max(1, (int)ceil($totalThreads / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$orderSql = $sort === 'new'
    ? 't.is_pinned DESC,t.created_at DESC,t.id DESC'
    : 't.is_pinned DESC,COALESCE((SELECT MAX(fr.created_at) FROM forum_replies fr WHERE fr.thread_id=t.id),t.created_at) DESC,t.id DESC';
$threads = q("SELECT t.id,t.category_id,t.title,t.created_at,t.is_pinned,t.view_count,c.name AS category_name,
                     u.id AS author_id,u.full_name AS author_name,
                     (SELECT COUNT(*) FROM forum_replies rc WHERE rc.thread_id=t.id) AS reply_count,
                     (SELECT ur.id FROM forum_replies rr JOIN users ur ON ur.id=rr.user_id
                       WHERE rr.thread_id=t.id ORDER BY rr.created_at DESC,rr.id DESC LIMIT 1) AS last_user_id,
                     (SELECT ur.full_name FROM forum_replies rr JOIN users ur ON ur.id=rr.user_id
                       WHERE rr.thread_id=t.id ORDER BY rr.created_at DESC,rr.id DESC LIMIT 1) AS last_user,
                     COALESCE((SELECT MAX(ra.created_at) FROM forum_replies ra WHERE ra.thread_id=t.id),t.created_at) AS last_activity
              FROM forum_threads t
              JOIN forum_categories c ON c.id=t.category_id
              JOIN users u ON u.id=t.user_id
              $whereSql
              ORDER BY $orderSql
              LIMIT $perPage OFFSET $offset", $params)->fetchAll();
$categoryCounts = q('SELECT c.id,COUNT(DISTINCT t.id) AS thread_count
                     FROM forum_categories c
                     LEFT JOIN forum_threads t ON t.category_id=c.id
                     GROUP BY c.id')->fetchAll();
$countByCategory = [];
foreach ($categoryCounts as $count) {
    $countByCategory[(int)$count['id']] = $count;
}
$forumStats = q("SELECT (SELECT COUNT(*) FROM forum_threads) AS threads,
                        (SELECT COUNT(*) FROM forum_replies) AS replies,
                        (SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='farmer' AND u.is_active=1) AS members")->fetch();
$forumHighlights = q("SELECT t.id,t.title,t.view_count,c.name AS category_name,
                             (SELECT COUNT(*) FROM forum_replies r WHERE r.thread_id=t.id) AS reply_count
                      FROM forum_threads t JOIN forum_categories c ON c.id=t.category_id
                      ORDER BY t.view_count DESC,t.created_at DESC LIMIT 5")->fetchAll();

// Lấy số lượng chủ đề theo chuyên mục và các chủ đề nổi bật cho trang diễn đàn.
$page_title = 'Diễn đàn cà chua';
$active = 'community';
require __DIR__ . '/../includes/header.php';
?>
<section class="forum-heading">
  <div><span class="eyebrow">CỘNG ĐỒNG NGƯỜI TRỒNG</span><h1>Diễn đàn cà chua</h1><p>Hỏi đáp, chia sẻ kinh nghiệm và cùng chăm vườn tốt hơn.</p></div>
  <div class="forum-heading__stats"><span><strong><?= (int)$forumStats['threads'] ?></strong> chủ đề</span><span><strong><?= (int)$forumStats['replies'] ?></strong> trả lời</span><span><strong><?= (int)$forumStats['members'] ?></strong> người trồng</span></div>
</section>

<div class="forum-toolbar">
  <nav class="forum-tabs" aria-label="Điều hướng diễn đàn">
    <a class="<?= $sort === 'new' ? '' : 'is-active' ?>" href="<?= url('public/community.php') ?>">Diễn đàn</a>
    <a class="<?= $sort === 'new' ? 'is-active' : '' ?>" href="<?= url('public/community.php?sort=new') ?>">Bài viết mới</a>
  </nav>
  <form class="forum-search" method="get" role="search">
    <label class="visually-hidden" for="forum-search-input">Tìm kiếm chủ đề</label>
    <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif; ?>
    <?php if ($sort === 'new'): ?><input type="hidden" name="sort" value="new"><?php endif; ?>
    <input id="forum-search-input" class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm chủ đề...">
    <button class="btn btn-outline-success" type="submit">Tìm kiếm</button>
  </form>
  <a class="forum-new-topic-button" href="<?= url('public/community_new.php' . ($categoryId ? '?category=' . $categoryId : '')) ?>">Đăng chủ đề <b>+</b></a>
</div>

<div class="forum-notice"><strong>Chào mừng bạn đến với diễn đàn cà chua.</strong> Chọn đúng chuyên mục để mọi người dễ tìm câu trả lời. Khi hỏi về sâu bệnh, hãy mô tả dấu hiệu, giai đoạn cây và điều kiện trồng.</div>

<div class="forum-layout">
  <aside class="forum-sidebar">
    <section class="forum-panel">
      <div class="forum-panel__heading"><h2>Chủ đề chính</h2><a href="<?= url('public/community.php') ?>">Tất cả</a></div>
      <ul class="forum-category-list">
        <?php foreach ($categories as $category): $counts = $countByCategory[(int)$category['id']] ?? ['thread_count' => 0]; ?>
          <li><a class="<?= $categoryId === (int)$category['id'] ? 'is-active' : '' ?>" href="<?= url('public/community.php?category=' . (int)$category['id']) ?>"><span><?= e($category['name']) ?></span><small><?= (int)$counts['thread_count'] ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </aside>

  <section class="forum-panel forum-thread-panel" aria-labelledby="thread-list-title">
    <div class="forum-panel__heading"><div><span class="eyebrow"><?= $categoryId ? 'CHUYÊN MỤC' : 'THẢO LUẬN' ?></span><h2 id="thread-list-title"><?= $categoryId ? e($selectedCategory['name']) : ($sort === 'new' ? 'Bài viết mới' : 'Chủ đề gần đây') ?></h2></div><span class="forum-result-count"><?= $totalThreads ?> chủ đề</span></div>
    <?php if (!$threads): ?><div class="forum-empty"><strong>Chưa có chủ đề trong mục này.</strong><span>Hãy đăng câu hỏi hoặc chia sẻ đầu tiên.</span></div><?php endif; ?>
    <div class="forum-thread-list">
      <?php foreach ($threads as $thread): ?>
        <article class="forum-thread-row">
          <div class="forum-thread-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($thread['author_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
          <div class="forum-thread-main">
            <div class="forum-thread-meta"><a class="forum-category-tag" href="<?= url('public/community.php?category=' . (int)$thread['category_id']) ?>"><?= e($thread['category_name']) ?></a><?php if ($thread['is_pinned']): ?><span class="forum-pin">Ghim</span><?php endif; ?></div>
            <h3><a href="<?= url('public/community_thread.php?id=' . (int)$thread['id']) ?>"><?= e($thread['title']) ?></a></h3>
            <p>Bởi <a class="forum-profile-link" href="<?= e(url('public/community_profile.php?id=' . (int)$thread['author_id'])) ?>"><?= e($thread['author_name']) ?></a> · <?= e(fmt_date($thread['created_at'])) ?></p>
          </div>
          <div class="forum-thread-count"><strong><?= (int)$thread['reply_count'] ?></strong><span>trả lời</span></div>
          <div class="forum-thread-views"><strong><?= (int)$thread['view_count'] ?></strong><span>lượt xem</span></div>
          <div class="forum-thread-latest"><span><a class="forum-profile-link" href="<?= e(url('public/community_profile.php?id=' . (int)($thread['last_user_id'] ?: $thread['author_id']))) ?>"><?= e($thread['last_user'] ?: $thread['author_name']) ?></a></span><small><?= e(fmt_date($thread['last_activity'])) ?></small></div>
        </article>
      <?php endforeach; ?>
    </div>
    <?= render_pagination($page, $pages, ['category' => $categoryId, 'q' => $search, 'sort' => $sort]) ?>
  </section>

  <aside class="forum-highlights">
    <section class="forum-panel">
      <div class="forum-panel__heading"><h2>Chủ đề đáng chú ý</h2></div>
      <?php if (!$forumHighlights): ?><p class="forum-highlights-empty">Chủ đề được quan tâm sẽ xuất hiện ở đây.</p><?php endif; ?>
      <ol class="forum-highlight-list">
        <?php foreach ($forumHighlights as $item): ?>
          <li><a href="<?= url('public/community_thread.php?id=' . (int)$item['id']) ?>"><?= e($item['title']) ?></a><small><?= e($item['category_name']) ?> · <?= (int)$item['reply_count'] ?> trả lời · <?= (int)$item['view_count'] ?> lượt xem</small></li>
        <?php endforeach; ?>
      </ol>
    </section>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
