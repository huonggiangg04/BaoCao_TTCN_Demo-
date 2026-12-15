<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_helpers.php';

$page_title = 'Đăng ký tài khoản';
$active = '';
$error = '';
$user = current_user();
$postedUsername = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
$postedFullName = is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '';
$postedEmail = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
$returnTypeValue = $_POST['return'] ?? $_GET['return'] ?? '';
$returnType = is_string($returnTypeValue) && in_array($returnTypeValue, ['post','community','community_new','calendar'], true) ? $returnTypeValue : '';
$returnSlugValue = $_POST['return_slug'] ?? $_GET['slug'] ?? '';
$returnSlug = is_string($returnSlugValue) ? $returnSlugValue : '';

if ($user) {
    redirect(account_after_login_target());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim($postedUsername);
    $fullName = trim($postedFullName);
    $email = trim($postedEmail);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $error = 'Tên đăng nhập cần có 3–50 ký tự, gồm chữ, số, dấu gạch dưới hoặc dấu chấm.';
    } elseif ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 100) {
        $error = 'Hãy nhập tên hiển thị (tối đa 100 ký tự).';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email chưa đúng định dạng.';
    } elseif (strlen($password) < 8) {
        $error = 'Mật khẩu cần có ít nhất 8 ký tự.';
    } elseif (q('SELECT id FROM users WHERE username = ?', [$username])->fetch()) {
        $error = 'Tên đăng nhập này đã được sử dụng.';
    } elseif ($email !== '' && q('SELECT id FROM users WHERE email = ?', [$email])->fetch()) {
        $error = 'Email này đã được sử dụng.';
    } else {
        $role = q("SELECT id FROM roles WHERE name = 'farmer'")->fetch();
        if (!$role) {
            $error = 'Chưa khởi tạo cơ sở dữ liệu. Hãy import database.sql trước.';
        } else {
            try {
                q(
                    'INSERT INTO users (role_id, username, password_hash, full_name, email) VALUES (?,?,?,?,?)',
                    [(int)$role['id'], $username, password_hash($password, PASSWORD_DEFAULT), $fullName, $email ?: null]
                );
                session_regenerate_id(true);
                $_SESSION['farmer_user_id'] = (int)db()->lastInsertId();
                $_SESSION['auth_context'] = 'farmer';
                unset($_SESSION['admin_user_id'], $_SESSION['user_id']);
                redirect(account_after_login_target());
            } catch (PDOException $exception) {
                $error = 'Không tạo được tài khoản. Hãy kiểm tra lại tên đăng nhập và email.';
            }
        }
    }
}

$loginUrl = url('public/account.php?return=' . rawurlencode($returnType) . '&slug=' . rawurlencode($returnSlug));
require __DIR__ . '/../includes/header.php';
?>
<section class="account-page">
  <span class="eyebrow">KHU VƯỜN CỦA BẠN</span>
  <h1>Tạo tài khoản người trồng</h1>
  <p class="account-lead">Tạo tài khoản để theo dõi lịch canh tác, ghi nhận tình trạng cây và trao đổi với cộng đồng.</p>
  <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <div class="account-card account-register-card">
    <form method="post" autocomplete="on">
      <?= csrf_field() ?><input type="hidden" name="return" value="<?= e($returnType) ?>"><input type="hidden" name="return_slug" value="<?= e($returnSlug) ?>">
      <div class="mb-3"><label class="form-label" for="register-name">Tên hiển thị</label><input class="form-control" id="register-name" name="full_name" maxlength="100" required autocomplete="name" value="<?= e($postedFullName) ?>"></div>
      <div class="mb-3"><label class="form-label" for="register-username">Tên đăng nhập</label><input class="form-control" id="register-username" name="username" minlength="3" maxlength="50" required autocomplete="username" value="<?= e($postedUsername) ?>"></div>
      <div class="mb-3"><label class="form-label" for="register-email">Email (không bắt buộc)</label><input class="form-control" id="register-email" type="email" name="email" maxlength="120" autocomplete="email" value="<?= e($postedEmail) ?>"></div>
      <div class="mb-3"><label class="form-label" for="register-password">Mật khẩu (ít nhất 8 ký tự)</label><input class="form-control" id="register-password" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
      <button class="btn-forest" type="submit">Tạo tài khoản <b>→</b></button>
    </form>
    <p class="account-register-prompt">Đã có tài khoản? <a href="<?= e($loginUrl) ?>">Đăng nhập</a></p>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
