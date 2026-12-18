<?php $phaseCustom = array_values(array_filter($gpCustomItems,
        fn($t) => $phaseForDay(gp_age($currentPlan['sow_date'],
                $t['due_date']
            )) === $phase
    ));
$phaseJournal = array_values(array_filter($gpJournalItems,
        fn($j) => $phaseForDay(gp_age($currentPlan['sow_date'],
                $j['entry_date']
            )) === $phase
    ));
?>
<details class="garden-phase-tool"><summary>Công việc tự thêm <span><?= count($phaseCustom)
?> việc</span></summary><div class="garden-phase-tool__body"><?php foreach ($phaseCustom as $t) {
    gp_task_row($currentPlan,
        $t,
        true
    );
    if (!$isHistoryView) {
        echo gp_form('custom_delete',
            $currentPlan['id'],
            $phase
        ) . gp_hidden('target_id',
            $t['id']
        );
?><button class="btn btn-sm btn-outline-danger" data-gp-confirm="Xóa công việc này?">Xóa việc</button></form><?php
}
}
?><?php if (!$isHistoryView) :
?><?= gp_form('custom_add',
    $currentPlan['id'],
    $phase
)
?><div class="gp-fields"><label>Nội dung công việc<input name="title" class="form-control" maxlength="150" required placeholder="Ví dụ: kiểm tra cọc đỡ"></label><label>Ngày thực hiện<input type="date" name="due_date" class="form-control" min="<?= e($phase === 'soil_prep' ? $phaseStartDate : $currentPlan['sow_date'])
?>" <?= $phaseEndDate ? 'max="' . e($phaseEndDate) . '"' : ''
?> value="<?= e(max($phaseStartDate,
        min($today,
            $phaseEndDate ?? $today
        )
    ))
?>" required></label></div><button class="btn btn-outline-success mt-2">+ Thêm công việc</button></form><?php endif;
?></div></details>
<details class="garden-phase-tool" <?= isset($_GET['record']) && $requestedPhase === $phase ? 'open' : ''
?>><summary>Nhật ký sinh trưởng <span><?= count($phaseJournal)
?> mục</span></summary><div class="garden-phase-tool__body"><?php if (!$isHistoryView && $phaseStartDate <= $today) :
?><form method="post" enctype="multipart/form-data" action="<?= e(url('public/garden_action.php'))
?>"><?= csrf_field() . gp_hidden('action',
    'journal_add'
) . gp_hidden('plan_id',
    $currentPlan['id']
) . gp_hidden('phase',
    $phase
)
?><div class="gp-fields"><label>Ngày ghi nhận<input type="date" name="entry_date" class="form-control" min="<?= e($phaseStartDate)
?>" max="<?= e($phaseObservationMax)
?>" value="<?= e($phaseObservationMax)
?>" required></label><label>Loại ghi nhận<select name="kind" class="form-select"><?php foreach (gp_kinds() as $k => $v) :
?><option value="<?= e($k)
?>"><?= e($v)
?></option><?php endforeach;
?></select></label><label>Chiều cao (cm, tùy chọn)<input class="form-control" type="number" name="height_cm" min="0" max="9999" step="0.1"></label><label>Số hoa (tùy chọn)<input class="form-control" type="number" name="flowers" min="0" max="1000000"></label><label>Số quả (tùy chọn)<input class="form-control" type="number" name="fruits" min="0" max="1000000"></label><label>Ảnh riêng tư (tối đa <?= round(config()['upload_max_bytes'] / 1048576,
    1
)
?> MB)<input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif"></label></div><label class="d-block mt-2">Ghi chú<textarea name="note" class="form-control" rows="3" maxlength="2000" required></textarea></label><button class="btn-forest mt-2">Lưu nhật ký</button></form><?php endif;
?><?php if (!$phaseJournal) :
?><p class="gp-muted mt-2">Chưa có ghi nhận sinh trưởng trong giai đoạn này.</p><?php endif;
?><?php foreach ($phaseJournal as $j) gp_journal_card($currentPlan,
    $j,
    $phase
);
?></div></details>
