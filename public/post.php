<?php
require_once __DIR__ . '/../includes/functions_public.php';
require_once __DIR__ . '/../includes/auth.php';
$postSlug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$post = get_post_by_slug($postSlug);
if (!$post) {
    http_response_code(404);
    $page_title = 'Không tìm thấy';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-warning">Bài viết không tồn tại hoặc chưa được đăng. <a href="' . e(url('public/posts.php')) . '">Về danh sách bài viết</a></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}
$user = current_user();
require_once __DIR__.'/../includes/garden_ui.php';
if($user&&gp_ready())q('INSERT IGNORE INTO garden_read_posts(user_id,post_id) VALUES(?,?)',[$user['id'],$post['id']]);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'comment') {
    csrf_verify();
    if (!$user) {
        flash('info', 'Đăng nhập hoặc tạo tài khoản người trồng để bình luận.');
        redirect('public/account.php?return=post&slug=' . rawurlencode($post['slug']));
    }
    $commentBody = is_string($_POST['comment_body'] ?? null) ? trim($_POST['comment_body']) : '';
    if ($commentBody === '' || mb_strlen($commentBody, 'UTF-8') > 2000) {
        flash('error', 'Bình luận cần có từ 1 đến 2.000 ký tự.');
    } else {
        q("INSERT INTO post_comments (post_id,user_id,body,status) VALUES (?,?,?,'approved')", [(int)$post['id'], (int)$user['id'], $commentBody]);
        flash('success', 'Đã gửi bình luận. Bình luận đã được đăng.');
    }
    redirect('public/post.php?slug=' . rawurlencode($post['slug']) . '#comments');
}
count_view($post['id']);
$images = get_post_images($post['id']);
$related = get_related_posts($post);
$comments = q("SELECT pc.id,u.id AS user_id,u.full_name,u.avatar_path,pc.body,pc.created_at
               FROM post_comments pc
               JOIN users u ON u.id=pc.user_id
               WHERE pc.post_id=? AND pc.status='approved'
               ORDER BY pc.created_at ASC,pc.id ASC", [(int)$post['id']])->fetchAll();
$approvedCommentCount = (int)q("SELECT COUNT(*) FROM post_comments WHERE post_id=? AND status='approved'", [(int)$post['id']])->fetchColumn();
$page_title = $post['title'];
$active = 'posts';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="<?= url('public/index.php') ?>">Trang chủ</a></li>
  <li class="breadcrumb-item"><a href="<?= url('public/posts.php?category=' . (int)$post['category_id']) ?>"><?= e($post['category_name']) ?></a></li>
  <li class="breadcrumb-item active" aria-current="page">Bài viết</li>
</ol></nav>
<div class="row"><div class="col-lg-8">
  <article>
    <h1 class="h2"><?= e($post['title']) ?></h1>
    <?php if($user&&gp_ready()): $saved=(bool)q('SELECT 1 FROM garden_saved_posts WHERE user_id=? AND post_id=?',[$user['id'],$post['id']])->fetchColumn(); ?><?= gp_form('save_post') ?><?= gp_hidden('target_id',$post['id']).gp_hidden('enabled',$saved?'0':'1') ?><button class="btn btn-sm btn-outline-success mb-2"><?= $saved?'✓ Đã lưu · Bỏ lưu':'☆ Lưu bài viết' ?></button></form><?php endif; ?>
    <div class="text-muted small mb-3">
      <?= fmt_date($post['created_at']) ?><?= $post['author_name'] ? ' · ' . e($post['author_name']) : '' ?> · <?= (int)$post['views'] + 1 ?> lượt xem
      <?php if ($post['stage_name']): ?> · <span class="badge badge-stage"><?= e($post['stage_name']) ?></span><?php endif; ?>
    </div>
    <?php if ($post['thumbnail']): ?><img class="img-fluid rounded mb-3" src="<?= e(upload_url($post['thumbnail'])) ?>" alt="<?= e($post['title']) ?>"><?php endif; ?>
    <?php if ($post['summary']): ?><p class="lead"><?= e($post['summary']) ?></p><?php endif; ?>
    <div class="article-content"><?= render_content($post['content']) ?></div>
    <?php if ($images): ?>
      <h2 class="h5 mt-4">Hình ảnh</h2>
      <div class="row g-2 gallery">
        <?php foreach ($images as $im): ?>
          <div class="col-6 col-md-4"><a href="<?= e(upload_url($im['file_path'])) ?>" target="_blank"><img src="<?= e(upload_url($im['file_path'])) ?>" alt="<?= e($im['alt_text'] ?: $post['title']) ?>" loading="lazy"></a></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($post['source']): ?><p class="small text-muted mt-4 border-top pt-3"><strong>Nguồn tham khảo:</strong> <?= e($post['source']) ?></p><?php endif; ?>
  </article>
  <section class="post-comments" id="comments" aria-labelledby="comments-title">
    <div class="post-comments__heading"><div><span class="eyebrow">TRAO ĐỔI VỀ BÀI VIẾT</span><h2 id="comments-title">Bình luận <span><?= $approvedCommentCount ?></span></h2></div></div>
    <?php if ($user): ?>
      <form method="post" class="post-comment-form"><?= csrf_field() ?><input type="hidden" name="action" value="comment">
        <label class="form-label" for="comment-body">Viết bình luận</label>
        <textarea class="form-control" id="comment-body" name="comment_body" rows="4" maxlength="2000" placeholder="Chia sẻ câu hỏi hoặc kinh nghiệm liên quan đến bài viết..." required></textarea>
        <div class="post-comment-form__footer"><small>Bình luận sẽ hiển thị ngay sau khi gửi.</small><button class="btn-forest" type="submit">Gửi bình luận <b>→</b></button></div>
      </form>
    <?php else: ?>
      <div class="post-comment-login"><p>Đăng nhập để tham gia trao đổi dưới bài viết.</p><a class="btn-forest" href="<?= url('public/account.php?return=post&slug=' . rawurlencode($post['slug'])) ?>">Đăng nhập / tạo tài khoản <b>→</b></a></div>
    <?php endif; ?>
    <div class="post-comment-list">
      <?php if (!$comments): ?><p class="empty-state">Chưa có bình luận nào. Hãy bắt đầu cuộc trao đổi.</p><?php endif; ?>
      <?php foreach ($comments as $comment): $profileUrl = url('public/community_profile.php?id=' . (int)$comment['user_id']); ?>
        <article class="post-comment">
          <div class="post-comment__meta">
            <a class="post-comment__avatar" href="<?= e($profileUrl) ?>" aria-label="Xem hồ sơ của <?= e($comment['full_name']) ?>">
              <?php if (!empty($comment['avatar_path'])): ?><img src="<?= e(upload_url($comment['avatar_path'])) ?>" alt="Ảnh đại diện của <?= e($comment['full_name']) ?>" loading="lazy">
              <?php else: ?><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($comment['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?>
            </a>
            <strong><a class="forum-profile-link" href="<?= e($profileUrl) ?>"><?= e($comment['full_name']) ?></a></strong>
            <time datetime="<?= e($comment['created_at']) ?>"><?= e(fmt_date($comment['created_at'])) ?></time>
          </div>
          <p><?= nl2br(e($comment['body'])) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<aside class="col-lg-4 mt-4 mt-lg-0">
  <?php if ($related): ?>
  <div class="card mb-3"><div class="card-header fw-semibold">Bài viết cùng chuyên mục</div>
    <ul class="list-group list-group-flush">
      <?php foreach ($related as $r): ?><li class="list-group-item"><a href="<?= url('public/post.php?slug=' . rawurlencode($r['slug'])) ?>"><?= e($r['title']) ?></a></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>
  <div class="card"><div class="card-body">
    <div class="fw-semibold mb-1">Cây có dấu hiệu lạ?</div>
    <a class="btn btn-outline-success btn-sm" href="<?= url('public/pests.php') ?>">Tra cứu sâu bệnh</a>
  </div></div>
</aside></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
