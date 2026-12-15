<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__.'/../includes/garden_plus.php';

$user = current_user();
if (!$user) {
    flash('info', 'Đăng nhập để tạo chủ đề diễn đàn.');
    redirect('public/account.php?return=community_new');
}

$categories = q('SELECT id,name,description,sort_order FROM forum_categories ORDER BY sort_order,id')->fetchAll();
$error = '';
$categoryId = (int)($_POST['category_id'] ?? $_GET['category'] ?? 0);
$title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
$body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';

// Nội dung chỉ được điền vào bản nháp, người dùng tự sửa/xóa trước khi đăng.
if($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['observation'])){
    $o=q('SELECT o.observation,o.observed_at,p.sow_date,p.growing_method,p.broad_region,v.name AS variety FROM garden_observations o JOIN garden_plans p ON p.id=o.plan_id JOIN tomato_varieties v ON v.id=p.variety_id WHERE o.id=? AND o.user_id=? AND p.user_id=?',[(int)$_GET['observation'],$user['id'],$user['id']])->fetch();
    if($o){$title='Nhờ tư vấn dấu hiệu trên cây cà chua';$body="Giống: ".$o['variety']."\nTuổi cây khi ghi nhận: ".gp_age($o['sow_date'],$o['observed_at'])." ngày\nCách trồng: ".(['field'=>'Ngoài trời','greenhouse'=>'Nhà màng','pot'=>'Chậu'][$o['growing_method']]??'')."\nDấu hiệu: ".$o['observation']."\n\nCâu hỏi của tôi: ";}
}
// Kiểm tra và lưu chủ đề mới, sau đó chuyển đến trang thảo luận.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $categoryExists = q('SELECT id FROM forum_categories WHERE id=?', [$categoryId])->fetchColumn();
    if (!$categoryExists) {
        $error = 'Hãy chọn một chủ đề chính.';
    } elseif ($title === '' || mb_strlen($title, 'UTF-8') > 180) {
        $error = 'Tiêu đề cần có từ 1 đến 180 ký tự.';
    } elseif ($body === '' || mb_strlen($body, 'UTF-8') > 20000) {
        $error = 'Nội dung cần có từ 1 đến 20.000 ký tự.';
    } else {
        $imageMarker = '[[Ảnh]]';
        $hasImageUpload = isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $markerCount = substr_count($body, $imageMarker);
        $imagePath = null;
        if ((!$hasImageUpload && $markerCount > 0) || ($hasImageUpload && $markerCount > 1)) {
            $error = 'Hãy chọn một ảnh cho mỗi vị trí chèn ảnh.';
        } elseif ($hasImageUpload) {
            if ($markerCount === 0) {
                $body = rtrim($body) . "\n\n" . $imageMarker;
            }
            try {
                $imagePath = save_uploaded_image($_FILES['image'], 0);
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
        if ($error === '') {
            q(
                'INSERT INTO forum_threads (category_id,user_id,title,body,image_path) VALUES (?,?,?,?,?)',
                [$categoryId, (int)$user['id'], $title, $body, $imagePath]
            );
            $threadId = (int)db()->lastInsertId();
            redirect('public/community_thread.php?id=' . $threadId);
        }
    }
}

$page_title = 'Đăng chủ đề';
$active = 'community';
require __DIR__ . '/../includes/header.php';
?>
<nav class="forum-breadcrumb" aria-label="Breadcrumb"><a href="<?= url('public/community.php') ?>">Diễn đàn cà chua</a><span>›</span><span>Tạo chủ đề mới</span></nav>
<section class="forum-compose-page">
  <header class="forum-compose-heading"><span class="eyebrow">DIỄN ĐÀN CÀ CHUA</span><h1>Đăng chủ đề</h1><p>Chọn chuyên mục phù hợp rồi chia sẻ câu hỏi hoặc kinh nghiệm của bạn.</p></header>
  <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="forum-compose-form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="forum-compose-field">
      <label for="compose-category">Chủ đề chính</label>
      <select class="form-select" id="compose-category" name="category_id" required>
        <option value="">Chọn chuyên mục</option>
        <?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $categoryId === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="forum-compose-field">
      <label for="compose-title">Tiêu đề</label>
      <input class="form-control forum-compose-title" id="compose-title" name="title" maxlength="180" value="<?= e($title) ?>" placeholder="Viết tiêu đề ngắn gọn, dễ tìm kiếm" required>
    </div>
    <div class="forum-compose-field">
      <div class="forum-compose-editor-heading"><label for="compose-body">Nội dung</label><button class="forum-preview-toggle" id="preview-toggle" type="button" aria-pressed="false">Xem trước</button></div>
      <textarea class="form-control forum-compose-body" id="compose-body" name="body" rows="14" maxlength="20000" placeholder="Mô tả câu hỏi hoặc kinh nghiệm của bạn..." required><?= e($body) ?></textarea>
      <div class="forum-compose-preview" id="compose-preview" hidden></div>
      <div class="forum-compose-inline-tools">
        <input id="compose-image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
        <button class="forum-preview-toggle" id="insert-image-toggle" type="button">Chèn ảnh tại con trỏ</button>
        <span id="image-insert-status" aria-live="polite">Đặt con trỏ trong nội dung rồi chọn ảnh để chèn.</span>
      </div>
      <small>Nội dung điền sẵn chỉ là bản nháp. Xóa mọi thông tin bạn không muốn công khai trước khi đăng.</small><br><small>Mô tả rõ giống cà chua, giai đoạn cây và điều kiện trồng nếu có liên quan.</small>
    </div>
    <div class="forum-compose-actions"><a href="<?= url('public/community.php') ?>">Hủy</a><button class="btn-forest" type="submit">Đăng chủ đề <b>→</b></button></div>
  </form>
</section>
<script>
(() => {
  const body = document.getElementById('compose-body');
  const preview = document.getElementById('compose-preview');
  const previewToggle = document.getElementById('preview-toggle');
  const imageToggle = document.getElementById('insert-image-toggle');
  const imageInput = document.getElementById('compose-image');
  const imageStatus = document.getElementById('image-insert-status');
  const imageMarker = '[[Ảnh]]';
  let cursorStart = body.selectionStart;
  let cursorEnd = body.selectionEnd;
  let previewImageUrl = null;

  const rememberCursor = () => {
    cursorStart = body.selectionStart;
    cursorEnd = body.selectionEnd;
  };
  body.addEventListener('click', rememberCursor);
  body.addEventListener('keyup', rememberCursor);
  body.addEventListener('select', rememberCursor);
  body.addEventListener('input', () => {
    rememberCursor();
    if (!preview.hidden) renderPreview();
  });

  imageToggle.addEventListener('click', () => imageInput.click());
  imageInput.addEventListener('change', () => {
    const file = imageInput.files[0];
    if (!file) return;
    if (!body.value.includes(imageMarker)) {
      body.setRangeText('\n' + imageMarker + '\n', cursorStart, cursorEnd, 'end');
    }
    body.focus();
    rememberCursor();
    imageStatus.textContent = 'Ảnh sẽ xuất hiện tại dấu [[Ảnh]] trong nội dung: ' + file.name;
    if (!preview.hidden) renderPreview();
  });

  function renderPreview() {
    preview.replaceChildren();
    if (previewImageUrl) URL.revokeObjectURL(previewImageUrl);
    previewImageUrl = null;
    const parts = body.value.split(imageMarker);
    parts.forEach((part, index) => {
      if (part) preview.append(document.createTextNode(part));
      if (index < parts.length - 1) {
        const file = imageInput.files[0];
        if (file) {
          const image = document.createElement('img');
          image.className = 'forum-compose-preview-image';
          image.alt = 'Xem trước ảnh được chèn';
          previewImageUrl = URL.createObjectURL(file);
          image.src = previewImageUrl;
          preview.append(image);
        } else {
          preview.append(document.createTextNode('[Chưa chọn ảnh]'));
        }
      }
    });
    if (!body.value && !imageInput.files[0]) preview.textContent = 'Nội dung xem trước sẽ hiển thị ở đây.';
  }

  previewToggle.addEventListener('click', () => {
    const showing = !preview.hidden;
    preview.hidden = showing;
    previewToggle.textContent = showing ? 'Xem trước' : 'Ẩn xem trước';
    previewToggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
    if (!showing) renderPreview();
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
