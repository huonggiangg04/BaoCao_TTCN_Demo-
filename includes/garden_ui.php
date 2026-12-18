<?php
require_once __DIR__ . '/garden_plus.php';
function gp_form($action,
    $plan = 0,
    $phase = ''
) : string {
    return '<form method="post" action="' . e(url('public/garden_action.php')) . '">' . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '">' . ($plan ? '<input type="hidden" name="plan_id" value="' . (int) $plan . '">' : '') . '<input type="hidden" name="phase" value="' . e($phase) . '">';
}

function gp_hidden($k,
    $v
) : string {
    return '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
}

function gp_stage_nav($p) : void {
    $s = gp_stage($p);
    $starts = gp_base_starts($p);
?>
<nav class="gp-stage-track" aria-label="Hành trình canh tác"><?php foreach (gp_stages() as $k => $label) :
?><a class="<?= $k === $s ? 'gp-current' : ''
?>" href="<?= e(url(gp_calendar_link($p['id'],
            $k
        )))
?>" <?= $k === $s ? 'aria-current="step"' : ''
?>><span aria-hidden="true"><?= gp_icons()[$k]
?></span><strong><?= e($label)
?></strong><small><?= $starts[$k] < 0 ? 'Trước gieo ' . abs($starts[$k]) . ' ngày' : 'Ngày ' . $starts[$k]
?></small></a><?php endforeach;
?></nav>
<?php
}

function gp_task_row($p,
$t,
$custom = false,
$home = false
) : void {
$done = (bool)($custom ? $t['completed'] : $t['done']);
$date = $custom ? $t['due_date'] : $t['date'];
?>
<div class="gp-task-row <?= $done ? 'gp-done' : ''
?>"><div><strong><?= e($t['title'])
?></strong><small><?= e(fmt_date($date))
?> · <?= $done ? 'Đã hoàn thành' : ($date < date('Y-m-d') ? 'Quá hạn' : ($date === date('Y-m-d') ? 'Hôm nay' : 'Sắp tới'))
?><?=!$custom && $t['original'] !== $date ? ' · Gốc: ' . e(fmt_date($t['original'])) : ''
?></small></div><?php if ($p['status'] === 'active' && gp_ready()) :
?><?= gp_form($custom ? 'custom_toggle' : 'task_toggle',
    $p['id'],
    $custom ? gp_phase_at(gp_base_starts($p),
        gp_age($p['sow_date'],
            $date
        )
    ) : $t['phase']
)
?><?= gp_hidden($custom ? 'target_id' : 'task_key',
    $custom ? $t['id'] : $t['key']
)
?><?= gp_hidden('enabled',
    $done ? '0' : '1'
)
?><?= gp_hidden('from',
    $home ? 'home' : 'calendar'
)
?><button class="btn btn-sm <?= $done ? 'btn-outline-success' : 'btn-success'
?>" aria-label="<?= e(($done ? 'Bỏ hoàn thành ' : 'Hoàn thành ') . $t['title'])
?>"><?= $done ? '✓ Đã xong' : '✓ Xong'
?></button></form><?php endif;
?></div>
<?php
}

function gp_journal_card($p,
$j,
$phase = ''
) : void {
?>
<article class="gp-journal-item"><?php if ($j['has_photo']) :
?><a href="<?= e(url('public/garden_photo.php?id=' . $j['id']))
?>"><img loading="lazy" src="<?= e(url('public/garden_photo.php?id=' . $j['id']))
?>" alt="Ảnh nhật ký ngày <?= e(fmt_date($j['entry_date']))
?>"></a><?php endif;
?><div><small><?= e(fmt_date($j['entry_date']))
?> · <?= e(gp_kinds()[$j['kind']])
?></small><p><?= nl2br(e($j['note']))
?></p><small><?php foreach (['height_cm' => 'Chiều cao (cm)',
        'flowers' => 'Hoa',
        'fruits' => 'Quả'
    ] as $k => $label) if ($j[$k] !== null) echo e($label . ': ' . $j[$k]) . ' · ';
?></small><?= gp_form('journal_delete',
    $p['id'],
    $phase
)
?><?= gp_hidden('target_id',
    $j['id']
)
?><button class="btn btn-sm btn-outline-danger" data-gp-confirm="Xóa mục nhật ký và ảnh này?">Xóa</button></form></div></article>
<?php
}

function gp_diagnosis_form($pest = null,
$text = ''
) : void {
$u = current_user();
if (!$u || !gp_ready()) return;
$plans = array_values(array_filter(gp_plans($u['id']),
        fn($p) => $p['sow_date'] <= date('Y-m-d')
    ));
?>
<section class="gp-card mt-3"><h2 class="h5">Lưu dấu hiệu vào khu vườn</h2><p class="gp-muted">Đây là ghi nhận nghi ngờ, không phải xác nhận bệnh. Bạn có thể kiểm tra lại sau xử lý.</p><?php if (!$plans) :
?><a href="<?= e(url('public/calendar.php'))
?>">Tạo vụ đã bắt đầu gieo để ghi nhận</a><?php else :
?><?= gp_form('diagnosis_save')
?><?= gp_hidden('pest_id',
    $pest['id'] ?? 0
)
?><div class="gp-fields"><label>Vụ canh tác<select name="plan_id" class="form-select"><?php foreach ($plans as $p) :
?><option value="<?= (int) $p['id']
?>"><?= e($p['title'])
?></option><?php endforeach;
?></select></label><label>Mức độ<select class="form-select" name="severity"><option value="low">Nhẹ</option><option value="medium">Vừa</option><option value="high">Nặng</option></select></label><label>Ngày quan sát<input type="date" name="observed_at" class="form-control" value="<?= date('Y-m-d')
?>" max="<?= date('Y-m-d')
?>" required></label><label>Kiểm tra lại<input type="date" name="due_date" class="form-control" value="<?= gp_day(date('Y-m-d'),
    3
)
?>" required></label></div><label class="d-block mt-2">Mô tả dấu hiệu<textarea name="note" class="form-control" maxlength="2000" required><?= e($text)
?></textarea></label><button class="btn-forest mt-2">Lưu và đặt lịch kiểm tra</button></form><?php endif;
?></section>
<?php
}

function gp_migration_notice() : void {
?><div class="alert alert-info">CSDL chưa có đủ bảng cho các chức năng khu vườn. Hãy sao lưu dữ liệu rồi nhập lại <code>database.sql</code> trong phpMyAdmin.</div><?php
}