<?php
require_once __DIR__ . '/../includes/garden_ui.php';
$u = current_user();
if (!$u) redirect('public/account.php?return=calendar');
$page_title = 'Thông báo';
$notices = gp_notices($u['id']);
require __DIR__ . '/../includes/header.php';
?>
<section class="gp-card"><div class="gp-actions"><h1>Thông báo của bạn</h1><a href="<?= e(url('public/garden.php#preferences'))
?>">Thiết lập</a></div><?php if (!gp_ready()) : gp_migration_notice();
else :
?><?= gp_form('notice_read')
?><?= gp_hidden('notice_key',
    'all'
)
?><button class="btn btn-outline-success mb-3">Đánh dấu tất cả đã đọc</button></form><?php if (!$notices) :
?><p class="gp-empty">Chưa có thông báo đến hạn.</p><?php endif;
?><?php foreach ($notices as $n) :
?><article class="gp-task-row"><div><strong><?= $n['read'] ? '' : '● '
?><a href="<?= e(url($n['link']))
?>"><?= e($n['title'])
?></a></strong><small><?= e($n['detail'])
?></small></div><?php if (!$n['read']) :
?><?= gp_form('notice_read')
?><?= gp_hidden('notice_key',
    $n['key']
)
?><button class="btn btn-sm btn-outline-success">Đã đọc</button></form><?php else :
?><small>Đã đọc</small><?php endif;
?></article><?php endforeach;
?><?php endif;
?></section><?php require __DIR__ . '/../includes/footer.php';
?>
