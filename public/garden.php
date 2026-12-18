<?php
require_once __DIR__ . '/../includes/garden_ui.php';
$u = current_user();
if (!$u) redirect('public/account.php?return=calendar');
$uid = (int) $u['id'];
$page_title = 'Hồ sơ khu vườn';
$active = 'profile';
$pref = gp_prefs($uid);
$plans = gp_plans($uid,
    false
);
$ready = gp_ready();
$completed = array_values(array_filter($plans,
        fn($p) => $p['status'] === 'completed'
    ));
require __DIR__ . '/../includes/header.php';
?>
<section class="gp-hero"><div><span class="eyebrow">THIẾT LẬP & HÀNH TRÌNH</span><h1>Hồ sơ khu vườn</h1><p>Điều chỉnh trải nghiệm và xem lại thành quả của bạn.</p></div><a class="btn-forest" href="<?= e(url('public/calendar.php'))
?>">Lịch canh tác →</a></section>
<?php if (!$ready) : gp_migration_notice();
else :
?>
<section class="gp-card" id="preferences"><h2>Thông tin cá nhân hóa</h2><p class="gp-muted">Giống, ngày gieo, vùng trồng và phương pháp trồng được quản lý riêng cho mỗi vụ.</p><?= gp_form('preferences')
?><div class="gp-fields"><label>Kinh nghiệm<select class="form-select" name="experience"><?php foreach (['new' => 'Lần đầu trồng',
        'intermediate' => 'Đã trồng vài vụ',
        'advanced' => 'Có kinh nghiệm'
    ] as $k => $v) :
?><option value="<?= $k
?>" <?= $pref['experience'] === $k ? 'selected' : ''
?>><?= e($v)
?></option><?php endforeach;
?></select></label><label>Mục đích<select class="form-select" name="purpose"><?php foreach (['home' => 'Gia đình',
        'business' => 'Kinh doanh',
        'learning' => 'Trải nghiệm'
    ] as $k => $v) :
?><option value="<?= $k
?>" <?= $pref['purpose'] === $k ? 'selected' : ''
?>><?= e($v)
?></option><?php endforeach;
?></select></label><label>Thời gian chăm sóc (phút/ngày)<input class="form-control" type="number" name="minutes_per_day" min="1" max="1440" required value="<?= (int) $pref['minutes_per_day']
?>"></label><label>Thành phố đại diện cho thời tiết<select name="city" class="form-select"><option value="">Không bật thời tiết</option><?php foreach (gp_cities() as $k => $v) :
?><option value="<?= $k
?>" <?= $pref['city'] === $k ? 'selected' : ''
?>><?= e($v[0])
?></option><?php endforeach;
?></select></label></div><fieldset class="mt-3"><legend class="h6">Thông báo trên website</legend><?php foreach (['notify_tasks' => 'Công việc đến hạn và bài hướng dẫn',
        'notify_health' => 'Lịch kiểm tra lại sâu bệnh',
        'notify_forum' => 'Phản hồi cộng đồng'
    ] as $k => $v) :
?><label class="me-3"><input type="checkbox" name="<?= $k
?>" <?= $pref[$k] ? 'checked' : ''
?>> <?= e($v)
?></label><?php endforeach;
?></fieldset><button class="btn-forest mt-3">Lưu thiết lập</button></form></section>
<?php endif;
?>
<section class="gp-card"><h2>Thống kê canh tác</h2><?php $withYield = array_values(array_filter($completed,
        fn($p) => $p['yield_kg'] !== null
    ));
$sum = array_sum(array_column($withYield,
        'yield_kg'
    ));
$read = $ready ? (int) q('SELECT COUNT(*) FROM garden_read_posts WHERE user_id=?',
    [$uid]
)->fetchColumn() : 0;
$photos = $ready ? (int) q('SELECT COUNT(*) FROM garden_journal j JOIN garden_plans p ON p.id=j.plan_id WHERE p.user_id=? AND j.photo IS NOT NULL',
    [$uid]
)->fetchColumn() : 0;
$observed = (int) q('SELECT COUNT(*) FROM garden_observations WHERE user_id=?',
    [$uid]
)->fetchColumn();
?>
<div class="gp-kpis"><div><small>Vụ hoàn thành</small><strong><?= count($completed)
?></strong></div><div><small>Sản lượng đã ghi (<?= count($withYield)
?> vụ)</small><strong><?= number_format($sum,
    1,
    ',',
    '.'
)
?> kg</strong></div><div><small>Ảnh nhật ký</small><strong><?= $photos
?></strong></div></div>
<?php if ($completed) : $max = max(1,
    ...array_map(fn($p) => (float)($p['yield_kg'] ?? 0),
        $completed
    )
);
$daysMax = max(1,
    ...array_map(fn($p) => $p['first_harvest_date'] ? gp_age($p['sow_date'],
            $p['first_harvest_date']
        ) : 0,
        $completed
    )
);
?><h3 class="h6">Sản lượng mỗi vụ (kg)</h3><?php foreach (array_reverse($completed) as $p) :
?><div class="gp-bar-row"><span><?= e($p['title'])
?></span><div class="gp-bar"><i style="width:<?= round(100 * (float)($p['yield_kg'] ?? 0) / $max)
?>%"></i></div><strong><?= $p['yield_kg'] === null ? 'Chưa ghi' : e($p['yield_kg']) . ' kg'
?></strong></div><?php endforeach;
?><h3 class="h6 mt-4">Ngày từ gieo đến thu hoạch đầu</h3><?php foreach (array_reverse($completed) as $p) : $n = $p['first_harvest_date'] ? gp_age($p['sow_date'],
    $p['first_harvest_date']
) : null;
?><div class="gp-bar-row"><span><?= e($p['title'])
?></span><div class="gp-bar gp-bar-alt"><i style="width:<?= round(100 * ($n ?? 0) / $daysMax)
?>%"></i></div><strong><?= $n === null ? 'Chưa ghi' : $n . ' ngày'
?></strong></div><?php endforeach;
?><?php if ($ready) :
?><h3 class="h6 mt-4">Sản lượng trên mỗi cây (khi đã lưu số cây)</h3><?php foreach ($completed as $p) : $pc = q('SELECT plant_count FROM garden_plan_details WHERE plan_id=?',
    [$p['id']]
)->fetchColumn();
?><div class="gp-task-row"><div><?= e($p['title'])
?> <small><?= e($p['variety_name'])
?></small></div><strong><?= $pc && $p['yield_kg'] !== null ? number_format((float) $p['yield_kg'] / (int) $pc,
    2,
    ',',
    '.'
) . ' kg/cây' : 'Thiếu dữ liệu'
?></strong></div><?php endforeach;
endif;
?><p class="gp-muted">So sánh theo giống, điều kiện và số cây; không coi vụ có nhiều cây là hiệu quả hơn chỉ vì sản lượng lớn hơn.</p><?php else :
?><p class="gp-empty">Chưa có vụ hoàn thành. Biểu đồ sẽ xuất hiện khi bạn lưu kết quả thu hoạch.</p><?php endif;
?></section>
<section class="gp-card"><h2>Thành tựu của bạn</h2><div class="gp-achievements"><?php foreach ([['🌱',
            'Khởi đầu xanh',
            count($plans) >= 1,
            'Tạo vụ đầu tiên'
        ],
        ['📖',
            'Ham học hỏi',
            $read >= 10,
            'Mở 10 bài (' . $read . '/10)'
        ],
        ['🔎',
            'Nhà quan sát',
            $observed >= 1,
            'Ghi nhận sâu bệnh'
        ],
        ['📷',
            'Nhật ký xanh',
            $photos >= 10,
            'Lưu 10 ảnh (' . $photos . '/10)'
        ],
        ['🍅',
            'Trái ngọt đầu tiên',
            count($completed) >= 1,
            'Hoàn thành một vụ'
        ],
        ['🏆',
            'Người trồng kinh nghiệm',
            count($completed) >= 5,
            'Hoàn thành 5 vụ'
        ]
    ] as $a) :
?><div class="<?= $a[2] ? '' : 'gp-locked'
?>"><span aria-hidden="true"><?= $a[0]
?></span><strong><?= e($a[1])
?></strong><small><?= e($a[3])
?> · <?= $a[2] ? 'Đã đạt' : 'Chưa đạt'
?></small></div><?php endforeach;
?></div></section>
<?php if ($ready) :
?><section class="gp-card" id="saved"><h2>Kiến thức đã lưu</h2><?php $saved = q("SELECT p.title,p.slug FROM garden_saved_posts s JOIN posts p ON p.id=s.post_id WHERE s.user_id=? AND p.status='published' ORDER BY p.title",
    [$uid]
)->fetchAll();
foreach ($saved as $r) :
?><a class="gp-link-row" href="<?= e(url('public/post.php?slug=' . rawurlencode($r['slug'])))
?>"><?= e($r['title'])
?> →</a><?php endforeach;
if (!$saved) :
?><p class="gp-muted">Lưu bài viết từ trang chi tiết để đọc lại ở đây.</p><?php endif;
?><h3 class="h6 mt-3">Chủ đề đang theo dõi</h3><?php $follow = q('SELECT t.id,t.title FROM garden_forum_follows f JOIN forum_threads t ON t.id=f.thread_id WHERE f.user_id=? ORDER BY t.last_reply_at DESC',
    [$uid]
)->fetchAll();
foreach ($follow as $r) :
?><a class="gp-link-row" href="<?= e(url('public/community_thread.php?id=' . $r['id']))
?>"><?= e($r['title'])
?> →</a><?php endforeach;
if (!$follow) :
?><p class="gp-muted">Chưa theo dõi chủ đề nào.</p><?php endif;
?></section><?php endif;
?>
<?php require __DIR__ . '/../includes/footer.php';
?>
