<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_helpers.php';

$page_title = 'Tài khoản người trồng';
$active = '';
$error = '';
$user = current_user();
$postedUsername = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
$postedFullName = is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '';
$postedEmail = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
$postedBio = is_string($_POST['bio'] ?? null) ? $_POST['bio'] : '';
$returnTypeValue = $_POST['return'] ?? $_GET['return'] ?? '';
$returnType = is_string($returnTypeValue) && in_array($returnTypeValue, ['post','community','community_new','calendar'], true) ? $returnTypeValue : '';
$returnSlugValue = $_POST['return_slug'] ?? $_GET['slug'] ?? '';
$returnSlug = is_string($returnSlugValue) ? $returnSlugValue : '';

if (!$user && $_SERVER['REQUEST_METHOD'] === 'GET' && $returnType === 'calendar' && ($_GET['notice'] ?? '') === 'login_required') {
    flash('info', 'Đăng nhập để sử dụng các chức năng.');
}

// Xử lý đăng nhập, đăng xuất và cập nhật hồ sơ trước khi hiển thị trang tài khoản.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'logout') {
        do_logout('farmer');
        redirect('public/index.php');
    }
    if ($action === 'login') {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = attempt_farmer_login($postedUsername, $password) ?? '';
        if ($error === '') {
            redirect(account_after_login_target());
        }
    }
    if ($action === 'update_profile' && $user) {
        $username = trim($postedUsername);
        $fullName = trim($postedFullName);
        $email = trim($postedEmail);
        $bio = trim($postedBio);
        if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
            $error = 'Tên đăng nhập cần có 3–50 ký tự, gồm chữ, số, dấu gạch dưới hoặc dấu chấm.';
        } elseif ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 100) {
            $error = 'Hãy nhập tên hiển thị, tối đa 100 ký tự.';
        } elseif (mb_strlen($email, 'UTF-8') > 120 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $error = 'Email chưa đúng định dạng hoặc vượt quá 120 ký tự.';
        } elseif (mb_strlen($bio, 'UTF-8') > 700) {
            $error = 'Phần giới thiệu không được vượt quá 700 ký tự.';
        } elseif (q('SELECT id FROM users WHERE username=? AND id<>?', [$username, (int)$user['id']])->fetch()) {
            $error = 'Tên đăng nhập này đã được sử dụng.';
        } elseif ($email !== '' && q('SELECT id FROM users WHERE email=? AND id<>?', [$email, (int)$user['id']])->fetch()) {
            $error = 'Email này đã được sử dụng.';
        } else {
            $newAvatar = null;
            try {
                if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $newAvatar = save_uploaded_image($_FILES['avatar']);
                }
                q(
                    'UPDATE users SET username=?,full_name=?,email=?,bio=?,avatar_path=? WHERE id=?',
                    [$username, $fullName, $email !== '' ? $email : null, $bio !== '' ? $bio : null,
                     $newAvatar ?: ($user['avatar_path'] ?? null), (int)$user['id']]
                );
                $oldAvatar = $user['avatar_path'] ?? null;
                if ($newAvatar && $oldAvatar && $oldAvatar !== $newAvatar
                    && !q('SELECT id FROM users WHERE avatar_path=? AND id<>? LIMIT 1', [$oldAvatar, (int)$user['id']])->fetch()) {
                    delete_image_file($oldAvatar);
                }
                flash('success', 'Đã cập nhật hồ sơ người trồng.');
                redirect('public/account.php');
            } catch (RuntimeException $exception) {
                if ($newAvatar) {
                    delete_image_file($newAvatar);
                }
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($newAvatar) {
                    delete_image_file($newAvatar);
                }
                $error = 'Không lưu được hồ sơ. Hãy kiểm tra lại thông tin rồi thử lại.';
            }
        }
    }
    if ($action === 'remove_avatar' && $user) {
        $oldAvatar = $user['avatar_path'] ?? null;
        q('UPDATE users SET avatar_path=NULL WHERE id=?', [(int)$user['id']]);
        if ($oldAvatar && !q('SELECT id FROM users WHERE avatar_path=? AND id<>? LIMIT 1', [$oldAvatar, (int)$user['id']])->fetch()) {
            delete_image_file($oldAvatar);
        }
        flash('success', 'Đã xóa ảnh đại diện.');
        redirect('public/account.php');
    }
}

if ($user) {
    if (!isset($_POST['action']) || $_POST['action'] !== 'update_profile' || $error === '') {
        $postedUsername = $user['username'];
        $postedFullName = $user['full_name'];
        $postedEmail = $user['email'] ?? '';
        $postedBio = $user['bio'] ?? '';
    }
}

$registerUrl = url('public/register.php?return=' . rawurlencode($returnType) . '&slug=' . rawurlencode($returnSlug));
require __DIR__ . '/../includes/header.php';
?>
<section class="account-page">
  <span class="eyebrow">KHU VƯỜN CỦA BẠN</span>
  <h1>Tài khoản người trồng</h1>
  <p class="account-lead">Đăng nhập để sử dụng các chức năng.</p>

  <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

  <?php if ($user): ?>
    <div class="account-profile-layout">
      <section class="account-card account-profile-summary">
        <div class="account-avatar">
          <?php if (!empty($user['avatar_path'])): ?><img src="<?= e(upload_url($user['avatar_path'])) ?>" alt="Ảnh đại diện của <?= e($user['full_name']) ?>">
          <?php else: ?><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?>
        </div>
        <span class="eyebrow">HỒ SƠ NGƯỜI TRỒNG</span>
        <h2><?= e($user['full_name']) ?></h2>
        <p class="account-profile-username">@<?= e($user['username']) ?></p>
        <?php if (!empty($user['bio'])): ?><p class="account-profile-bio"><?= nl2br(e($user['bio'])) ?></p><?php else: ?><p class="account-profile-bio account-profile-bio--empty">Thêm phần giới thiệu để mọi người hiểu thêm về bạn.</p><?php endif; ?>
        <div class="account-profile-actions">
          <a class="btn-forest" href="<?= url('public/calendar.php') ?>">Mở khu vườn <b>→</b></a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn btn-outline-secondary" type="submit">Đăng xuất</button></form>
        </div>
      </section>

      <section class="account-card account-profile-editor">
        <h2>Chỉnh sửa thông tin</h2>
        <form method="post" enctype="multipart/form-data" autocomplete="on">
          <?= csrf_field() ?><input type="hidden" name="action" value="update_profile">
          <div class="account-avatar-editor">
            <div class="account-avatar account-avatar--small" id="avatarPreview">
              <?php if (!empty($user['avatar_path'])): ?><img src="<?= e(upload_url($user['avatar_path'])) ?>" alt="Ảnh đại diện hiện tại">
              <?php else: ?><span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?>
            </div>
            <div class="account-avatar-editor__field">
              <label class="form-label" for="profile-avatar">Ảnh đại diện</label>
              <input class="form-control" id="profile-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="#avatarPreview">
              <small>JPG, PNG, GIF hoặc WEBP; tối đa <?= round(config()['upload_max_bytes'] / 1048576, 1) ?> MB.</small>
            </div>
          </div>
          <div class="account-profile-form-grid">
            <div><label class="form-label" for="profile-full-name">Tên hiển thị</label><input class="form-control" id="profile-full-name" name="full_name" maxlength="100" required value="<?= e($postedFullName) ?>"></div>
            <div><label class="form-label" for="profile-username">Tên đăng nhập</label><input class="form-control" id="profile-username" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.]+" required value="<?= e($postedUsername) ?>"><small>3–50 ký tự: chữ, số, dấu chấm hoặc gạch dưới.</small></div>
            <div class="account-profile-form-grid__wide"><label class="form-label" for="profile-email">Email</label><input class="form-control" id="profile-email" type="email" name="email" maxlength="120" value="<?= e($postedEmail) ?>"></div>
            <div class="account-profile-form-grid__wide"><label class="form-label" for="profile-bio">Giới thiệu về bạn</label><textarea class="form-control" id="profile-bio" name="bio" rows="5" maxlength="700" placeholder="Bạn trồng cà chua ở đâu, có kinh nghiệm hay mẹo nào muốn chia sẻ?"><?= e($postedBio) ?></textarea><small>Tối đa 700 ký tự.</small></div>
          </div>
          <div class="account-profile-form-actions"><button class="btn-forest" type="submit">Lưu hồ sơ</button></div>
        </form>
        <?php if (!empty($user['avatar_path'])): ?>
          <form method="post" class="account-avatar-remove"><?= csrf_field() ?><input type="hidden" name="action" value="remove_avatar"><button class="btn btn-sm btn-outline-secondary" type="submit">Xóa ảnh đại diện</button></form>
        <?php endif; ?>
      </section>
    </div>
  <?php else: ?>
    <div class="account-card account-login-card">
      <h2>Đăng nhập</h2>
      <form method="post" autocomplete="on">
        <?= csrf_field() ?><input type="hidden" name="action" value="login"><input type="hidden" name="return" value="<?= e($returnType) ?>"><input type="hidden" name="return_slug" value="<?= e($returnSlug) ?>">
        <div class="mb-3"><label class="form-label" for="login-username">Tên đăng nhập</label><input class="form-control" id="login-username" name="username" required autocomplete="username" value="<?= e($postedUsername) ?>"></div>
        <div class="mb-3"><label class="form-label" for="login-password">Mật khẩu</label><input class="form-control" id="login-password" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn-forest" type="submit">Vào khu vườn <b>→</b></button>
      </form>
      <p class="account-register-prompt">Chưa có tài khoản? <a href="<?= e($registerUrl) ?>">Đăng ký</a></p>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
