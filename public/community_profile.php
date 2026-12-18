<?php
require_once __DIR__ . '/../includes/functions_public.php';

$profileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$profileId = $profileId && $profileId > 0 ? (int)$profileId : 0;
$profile = $profileId ? q("SELECT u.id,u.username,u.full_name,u.avatar_path,u.bio,u.created_at,
                                  (SELECT COUNT(*) FROM forum_threads t WHERE t.user_id=u.id) AS thread_count,
                                  (SELECT COUNT(*) FROM forum_replies r WHERE r.user_id=u.id) AS reply_count
                           FROM users u JOIN roles ro ON ro.id=u.role_id
                           WHERE u.id=? AND ro.name='farmer' AND u.is_active=1", [$profileId])->fetch() : null;
$recentThreads = $profile ? q("SELECT t.id,t.title,t.created_at,c.name AS category_name
                               FROM forum_threads t JOIN forum_categories c ON c.id=t.category_id
                               WHERE t.user_id=? ORDER BY t.created_at DESC,t.id DESC LIMIT 5", [$profileId])->fetchAll() : [];

$page_title = $profile ? $profile['full_name'] : 'Không tìm thấy hồ sơ';
$active = 'community';
require __DIR__ . '/../includes/header.php';
?>
<nav class="forum-breadcrumb" aria-label="Điều hướng"><a href="<?= e(url('public/community.php')) ?>">Góc cộng đồng</a><span>›</span><span>Hồ sơ thành viên</span></nav>

<?php if (!$profile): ?>
  <div class="alert alert-warning" role="alert">Không tìm thấy hồ sơ thành viên này. <a href="<?= e(url('public/community.php')) ?>">Quay lại Góc cộng đồng</a></div>
<?php else: ?>
  <section class="community-profile-page">
    <section class="community-profile-card" aria-labelledby="community-profile-name">
      <div class="community-profile-avatar">
        <?php if (!empty($profile['avatar_path'])): ?>
          <img src="<?= e(upload_url($profile['avatar_path'])) ?>" alt="Ảnh đại diện của <?= e($profile['full_name']) ?>">
        <?php else: ?>
          <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($profile['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
        <?php endif; ?>
      </div>
      <div class="community-profile-info">
        <span class="eyebrow">THÀNH VIÊN GÓC CỘNG ĐỒNG</span>
        <h1 id="community-profile-name"><?= e($profile['full_name']) ?></h1>
        <p class="community-profile-username">@<?= e($profile['username']) ?> · Tham gia <?= e(fmt_date($profile['created_at'])) ?></p>
        <?php if (!empty($profile['bio'])): ?>
          <p class="community-profile-bio"><?= nl2br(e($profile['bio'])) ?></p>
        <?php else: ?>
          <p class="community-profile-bio community-profile-bio--empty">Thành viên chưa thêm phần giới thiệu.</p>
        <?php endif; ?>
        <div class="community-profile-stats" aria-label="Hoạt động trên diễn đàn">
          <span><strong><?= (int)$profile['thread_count'] ?></strong> chủ đề</span>
          <span><strong><?= (int)$profile['reply_count'] ?></strong> trả lời</span>
        </div>
      </div>
    </section>

    <section class="community-profile-activity" aria-labelledby="community-profile-threads">
      <div class="forum-panel__heading"><h2 id="community-profile-threads">Chủ đề gần đây</h2><span class="forum-result-count">5 bài mới nhất</span></div>
      <?php if (!$recentThreads): ?>
        <div class="forum-empty"><strong>Thành viên này chưa đăng chủ đề nào.</strong></div>
      <?php else: ?>
        <ul class="community-profile-thread-list">
          <?php foreach ($recentThreads as $thread): ?>
            <li>
              <div><a href="<?= e(url('public/community_thread.php?id=' . (int)$thread['id'])) ?>"><?= e($thread['title']) ?></a><small><?= e($thread['category_name']) ?></small></div>
              <time datetime="<?= e(date(DATE_ATOM, strtotime($thread['created_at']))) ?>"><?= e(fmt_date($thread['created_at'])) ?></time>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
