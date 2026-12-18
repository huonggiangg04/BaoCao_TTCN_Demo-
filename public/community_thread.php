<?php
require_once __DIR__ . '/../includes/auth.php';

if (!q("SHOW COLUMNS FROM forum_replies LIKE 'image_path'")->fetch()) {
    q('ALTER TABLE forum_replies ADD COLUMN image_path VARCHAR(255) NULL AFTER body');
}

$threadId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$threadId = $threadId && $threadId > 0 ? (int)$threadId : 0;
$thread = $threadId ? q('SELECT t.*,c.name AS category_name,c.id AS category_id,u.id AS author_id,u.full_name AS author_name,u.avatar_path AS author_avatar
                       FROM forum_threads t
                       JOIN forum_categories c ON c.id=t.category_id
                       JOIN users u ON u.id=t.user_id
                       WHERE t.id=?', [$threadId])->fetch() : null;
if (!$thread) {
    http_response_code(404);
    $page_title = 'Không tìm thấy chủ đề';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-warning">Chủ đề không tồn tại hoặc đã bị xóa. <a href="' . e(url('public/community.php')) . '">Về diễn đàn</a></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

function forum_thread_body_html($body, $imagePath, $title)
{
    $marker = '[[Ảnh]]';
    $parts = explode($marker, (string)$body);
    $imageHtml = $imagePath
        ? '<figure class="forum-thread-inline-image"><img src="' . e(upload_url($imagePath)) . '" alt="Ảnh trong chủ đề: ' . e($title) . '" loading="lazy"></figure>'
        : '';
    $html = '';
    foreach ($parts as $index => $part) {
        $html .= nl2br(e($part));
        if ($imagePath && $index < count($parts) - 1) {
            $html .= $imageHtml;
        }
    }
    if ($imagePath && count($parts) === 1) {
        $html .= $imageHtml;
    }
    return $html;
}
$user = current_user();
require_once __DIR__.'/../includes/garden_ui.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_thread') {
    csrf_verify();
    if (!$user) {
        flash('info', 'Đăng nhập để quản lý chủ đề của bạn.');
        redirect('public/account.php?return=community');
    }
    if ((int)$thread['author_id'] !== (int)$user['id']) {
        http_response_code(403);
        $error = 'Bạn không có quyền xóa chủ đề này.';
    } else {
        $replyImages = q('SELECT image_path FROM forum_replies WHERE thread_id=? AND image_path IS NOT NULL', [$threadId])->fetchAll(PDO::FETCH_COLUMN);
        q('DELETE FROM forum_threads WHERE id=? AND user_id=?', [$threadId, (int)$user['id']]);
        delete_image_file($thread['image_path'] ?? null);
        foreach ($replyImages as $replyImage) {
            delete_image_file($replyImage);
        }
        flash('success', 'Đã xóa chủ đề và các câu trả lời liên quan.');
        redirect('public/community.php?category=' . (int)$thread['category_id']);
    }
}
// Chỉ lưu câu trả lời sau khi kiểm tra nội dung gửi từ thành viên đã đăng nhập.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_reply') {
    csrf_verify();
    if (!$user) {
        flash('info', 'Đăng nhập để quản lý câu trả lời của bạn.');
        redirect('public/account.php?return=community');
    }
    $replyId = filter_input(INPUT_POST, 'reply_id', FILTER_VALIDATE_INT);
    $replyId = $replyId && $replyId > 0 ? (int)$replyId : 0;
    $ownedReply = $replyId ? q(
        'SELECT id,image_path FROM forum_replies WHERE id=? AND thread_id=? AND user_id=?',
        [$replyId, $threadId, (int)$user['id']]
    )->fetch() : null;
    if (!$ownedReply) {
        http_response_code(403);
        $error = 'Không tìm thấy câu trả lời của bạn để xóa.';
    } else {
        q('DELETE FROM forum_replies WHERE id=? AND thread_id=? AND user_id=?', [$replyId, $threadId, (int)$user['id']]);
        delete_image_file($ownedReply['image_path'] ?? null);
        q('UPDATE forum_threads SET last_reply_at=(SELECT MAX(created_at) FROM forum_replies WHERE thread_id=?) WHERE id=?', [$threadId, $threadId]);
        flash('success', 'Đã xóa câu trả lời của bạn.');
        redirect('public/community_thread.php?id=' . $threadId . '#replies-title');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reply') {
    csrf_verify();
    if (!$user) {
        flash('info', 'Đăng nhập để trả lời chủ đề.');
        redirect('public/account.php?return=community');
    }
    $body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
    if ($body === '' || mb_strlen($body, 'UTF-8') > 10000) {
        $error = 'Nội dung trả lời cần có từ 1 đến 10.000 ký tự.';
    } else {
        $imagePath = null;
        try {
            if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $imagePath = save_uploaded_image($_FILES['image']);
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                q('INSERT INTO forum_replies (thread_id,user_id,body,image_path) VALUES (?,?,?,?)', [$threadId,(int)$user['id'],$body,$imagePath]);
                $replyId = (int)$pdo->lastInsertId();
                q('UPDATE forum_threads SET last_reply_at=NOW() WHERE id=?', [$threadId]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            redirect('public/community_thread.php?id=' . $threadId . '#reply-' . $replyId);
        } catch (Throwable $exception) {
            if ($imagePath) {
                delete_image_file($imagePath);
            }
            $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'Không lưu được câu trả lời. Hãy thử lại.';
        }
    }
}

if (empty($_SESSION['forum_viewed'][$threadId])) {
    q('UPDATE forum_threads SET view_count=view_count+1 WHERE id=?', [$threadId]);
    $_SESSION['forum_viewed'][$threadId] = true;
    $thread['view_count']++;
}
$replies = q('SELECT r.id,r.body,r.image_path,r.created_at,r.user_id AS author_id,u.full_name AS author_name
              FROM forum_replies r JOIN users u ON u.id=r.user_id
              WHERE r.thread_id=? ORDER BY r.created_at,r.id LIMIT 200', [$threadId])->fetchAll();
// Lấy nội dung thảo luận và lịch sử trả lời để hiển thị trang chi tiết chủ đề.
$page_title = $thread['title'];
$active = 'community';
require __DIR__ . '/../includes/header.php';
?>
<nav class="forum-breadcrumb" aria-label="Breadcrumb"><a href="<?= url('public/community.php') ?>">Diễn đàn cà chua</a><span>›</span><a href="<?= url('public/community.php?category=' . (int)$thread['category_id']) ?>"><?= e($thread['category_name']) ?></a></nav>
<div class="forum-detail-layout">
  <main class="forum-detail-main">
    <article class="forum-post forum-original-post">
      <div class="forum-post__author"><a class="forum-thread-avatar forum-profile-avatar" href="<?= e(url('public/community_profile.php?id=' . (int)$thread['author_id'])) ?>" aria-label="Xem hồ sơ của <?= e($thread['author_name']) ?>"><?php if (!empty($thread['author_avatar'])): ?><img src="<?= e(upload_url($thread['author_avatar'])) ?>" alt="Ảnh đại diện của <?= e($thread['author_name']) ?>" loading="lazy"><?php else: ?><?= e(mb_strtoupper(mb_substr($thread['author_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?><?php endif; ?></a><strong><a class="forum-profile-link" href="<?= e(url('public/community_profile.php?id=' . (int)$thread['author_id'])) ?>"><?= e($thread['author_name']) ?></a></strong><small>Chủ đề</small></div>
      <div class="forum-post__content"><div class="forum-thread-meta"><span class="forum-category-tag"><?= e($thread['category_name']) ?></span><time><?= e(fmt_date($thread['created_at'])) ?></time></div><h1><?= e($thread['title']) ?></h1><?php if($user&&gp_ready()): $following=(bool)q('SELECT 1 FROM garden_forum_follows WHERE user_id=? AND thread_id=?',[$user['id'],$threadId])->fetchColumn(); ?><?= gp_form('follow_thread') ?><?= gp_hidden('target_id',$threadId).gp_hidden('enabled',$following?'0':'1') ?><button class="btn btn-sm btn-outline-success my-2"><?= $following?'✓ Đang theo dõi · Bỏ theo dõi':'Theo dõi chủ đề' ?></button></form><?php endif; ?><div class="forum-post__body"><?= forum_thread_body_html($thread['body'], $thread['image_path'] ?? null, $thread['title']) ?></div><div class="forum-post__stats"><?= (int)$thread['view_count'] ?> lượt xem · <?= count($replies) ?> trả lời</div></div>
    </article>
    <?php if ($user && (int)$user['id'] === (int)$thread['author_id']): ?><form method="post" class="forum-owner-actions" data-confirm="Xóa chủ đề này? Toàn bộ câu trả lời trong chủ đề cũng sẽ bị xóa. Thao tác này không thể hoàn tác."><?= csrf_field() ?><input type="hidden" name="action" value="delete_thread"><input type="hidden" name="thread_id" value="<?= (int)$thread['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Xóa chủ đề</button></form><?php endif; ?>

    <section class="forum-replies" aria-labelledby="replies-title">
      <div class="forum-panel__heading"><h2 id="replies-title">Trả lời <span><?= count($replies) ?></span></h2><a href="<?= url('public/community.php') ?>">Về danh sách chủ đề</a></div>
      <?php if (!$replies): ?><div class="forum-empty"><strong>Chưa có ai trả lời.</strong><span>Chia sẻ góc nhìn hoặc kinh nghiệm của bạn.</span></div><?php endif; ?>
      <?php foreach ($replies as $reply): ?>
        <article class="forum-post forum-reply-post" id="reply-<?= (int)$reply['id'] ?>">
          <div class="forum-post__author"><a class="forum-thread-avatar forum-profile-avatar" href="<?= e(url('public/community_profile.php?id=' . (int)$reply['author_id'])) ?>" aria-label="Xem hồ sơ của <?= e($reply['author_name']) ?>"><?= e(mb_strtoupper(mb_substr($reply['author_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></a><strong><a class="forum-profile-link" href="<?= e(url('public/community_profile.php?id=' . (int)$reply['author_id'])) ?>"><?= e($reply['author_name']) ?></a></strong><small>Thành viên</small></div>
          <div class="forum-post__content"><div class="forum-thread-meta"><time><?= e(fmt_date($reply['created_at'])) ?></time></div><div class="forum-post__body"><?= nl2br(e($reply['body'])) ?></div><?php if (!empty($reply['image_path'])): ?><figure class="forum-reply-image"><img src="<?= e(upload_url($reply['image_path'])) ?>" alt="Ảnh đính kèm trong câu trả lời của <?= e($reply['author_name']) ?>" loading="lazy"></figure><?php endif; ?><?php if(gp_ready()): $votes=(int)q('SELECT COUNT(*) FROM garden_reply_votes WHERE reply_id=?',[$reply['id']])->fetchColumn();if($user&&(int)$user['id']!==(int)$reply['author_id']): $voted=(bool)q('SELECT 1 FROM garden_reply_votes WHERE user_id=? AND reply_id=?',[$user['id'],$reply['id']])->fetchColumn(); ?><?= gp_form('vote_reply') ?><?= gp_hidden('target_id',$reply['id']).gp_hidden('enabled',$voted?'0':'1') ?><button class="btn btn-sm btn-outline-success mt-2"><?= $voted?'✓ Đã đánh dấu':'Hữu ích' ?> · <?= $votes ?></button></form><?php else: ?><small><?= $votes ?> lượt hữu ích</small><?php endif;endif; ?></div>
        </article>
        <?php if ($user && (int)$user['id'] === (int)$reply['author_id']): ?><form method="post" class="forum-reply-owner-actions" data-confirm="Xóa câu trả lời này? Thao tác này không thể hoàn tác."><?= csrf_field() ?><input type="hidden" name="action" value="delete_reply"><input type="hidden" name="reply_id" value="<?= (int)$reply['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Xóa câu trả lời</button></form><?php endif; ?>
      <?php endforeach; ?>
    </section>

    <section class="forum-reply-box" id="reply-box" aria-labelledby="reply-box-title">
      <h2 id="reply-box-title">Tham gia thảo luận</h2>
      <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
      <?php if ($user): ?>
        <form method="post" class="forum-reply-form" enctype="multipart/form-data">
          <?= csrf_field() ?><input type="hidden" name="action" value="reply">
          <label class="visually-hidden" for="reply-body">Nội dung trả lời</label>
          <textarea id="reply-body" name="body" class="form-control" rows="5" maxlength="10000" placeholder="Viết câu trả lời..." required><?= e($_POST['body'] ?? '') ?></textarea>
          <div class="forum-reply-image-field">
            <label class="form-label" for="reply-image">Ảnh đính kèm (không bắt buộc)</label>
            <input class="form-control" id="reply-image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="#reply-image-preview">
            <small class="form-text">JPG, PNG, GIF hoặc WEBP; tối đa <?= round(config()['upload_max_bytes'] / 1048576, 1) ?> MB.</small>
            <div id="reply-image-preview" class="mt-2"></div>
          </div>
          <button class="btn-forest" type="submit">Gửi trả lời <b>→</b></button>
        </form>
      <?php else: ?>
        <div class="post-comment-login"><p>Đăng nhập để trả lời chủ đề này.</p><a class="btn-forest" href="<?= url('public/account.php?return=community') ?>">Đăng nhập / đăng ký <b>→</b></a></div>
      <?php endif; ?>
    </section>
  </main>
  <aside class="forum-detail-aside"><section class="forum-panel"><h2>Trao đổi văn minh</h2><p>Mô tả rõ giống, giai đoạn cây và điều kiện trồng khi đặt câu hỏi. Tôn trọng kinh nghiệm và góc nhìn của các thành viên.</p><a class="btn-forest" href="<?= url('public/community_new.php?category=' . (int)$thread['category_id']) ?>">Tạo chủ đề mới <b>→</b></a></section></aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
