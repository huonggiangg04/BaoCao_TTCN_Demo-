<?php
require_once __DIR__ . '/../includes/garden_ui.php';
$u = current_user();
if (!$u) redirect('public/account.php?return=calendar');
$page_title = 'Ghi nhận nhanh';
$active = 'record';
$plans = gp_plans($u['id']);
require __DIR__ . '/../includes/header.php';
?>
<section class="gp-card"><h1>Ghi nhận nhanh</h1><?php if (!$plans) :
?><p>Chưa có vụ canh tác.</p><a href="<?= e(url('public/calendar.php'))
?>">Tạo vụ</a><?php endif;
?><?php foreach ($plans as $p) :
?><div class="gp-task-row"><div><strong><?= e($p['title'])
?></strong><small><?= e(gp_stages()[gp_stage($p)])
?></small></div><a class="btn btn-outline-success" href="<?= e(url('public/calendar.php?plan=' . $p['id'] . '&record=1&phase=' . gp_phase_at(gp_base_starts($p),
            gp_age($p['sow_date'])
        )))
?>">Mở vụ</a></div><?php endforeach;
?><a class="gp-link-row" href="<?= e(url('public/pests.php'))
?>">Tra cứu và lưu dấu hiệu sâu bệnh →</a></section><?php require __DIR__ . '/../includes/footer.php';
?>
