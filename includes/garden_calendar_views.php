<?php $gpAllTasks = gp_tasks($currentPlan);
$gpAllCustom = gp_custom($currentPlan['id']);
$gpCalendarItems = [];
foreach ($gpAllTasks as $t) $gpCalendarItems[] = ['date' => $t['date'],
    'title' => $t['title'],
    'done' => $t['done'],
    'link' => url(gp_calendar_link($currentPlan['id'],
            $t['phase']
        ))
];
foreach ($gpAllCustom as $t) $gpCalendarItems[] = ['date' => $t['due_date'],
    'title' => $t['title'],
    'done' => (bool) $t['completed'],
    'link' => url(gp_calendar_link($currentPlan['id'],
            gp_phase_at($phaseStarts,
                gp_age($currentPlan['sow_date'],
                    $t['due_date']
                )
            )
        ))
];
?>
<div class="gp-view-switch" data-gp-js-only role="group" aria-label="Cách xem lịch"><button type="button" class="btn btn-outline-success" data-gp-view="timeline" aria-pressed="true">Hành trình</button><button type="button" class="btn btn-outline-success" data-gp-view="month" aria-pressed="false">Lịch tháng</button><button type="button" class="btn btn-outline-success" data-gp-view="list" aria-pressed="false">Danh sách</button></div>
<section class="gp-card" data-gp-panel="month" hidden><div data-gp-calendar data-today="<?= e($today)
?>"><div class="gp-actions mb-3"><button type="button" class="btn btn-outline-success" data-month-prev aria-label="Tháng trước">←</button><strong data-month-label></strong><button type="button" class="btn btn-outline-success" data-month-next aria-label="Tháng sau">→</button></div><div class="gp-month-grid" data-month-grid></div><p class="gp-muted mt-2">Cam: có việc chưa hoàn thành · Xanh: đã hoàn thành · Chọn ngày để xem chi tiết.</p><div data-day-detail></div><script type="application/json"><?= json_encode($gpCalendarItems,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
)
?></script></div></section>
<section class="gp-card" data-gp-panel="list" hidden><h2>Tất cả công việc</h2><?php $combined = [];
foreach ($gpAllTasks as $t) $combined[] = ['date' => $t['date'],
    'custom' => false,
    'item' => $t
];
foreach ($gpAllCustom as $t) $combined[] = ['date' => $t['due_date'],
    'custom' => true,
    'item' => $t
];
usort($combined,
    fn($a,
        $b
    ) => strcmp($a['date'],
        $b['date']
    )
);
foreach ($combined as $r) gp_task_row($currentPlan,
    $r['item'],
    $r['custom']
);
?></section>
