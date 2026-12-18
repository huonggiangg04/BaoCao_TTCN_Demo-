<?php
require_once __DIR__ . '/garden_ui.php';
$uid = (int) $homeUser['id'];
$plans = gp_plans($uid);
$pref = gp_prefs($uid);
$chosen = null;
foreach ($plans as $p) if ((int) $p['id'] === (int)($_GET['plan'] ?? 0)) $chosen = $p;
$chosen = $chosen ?? ($plans[0] ?? null);
$today = date('Y-m-d');
$totalDue = 0;
$health = 0;
foreach ($plans as $p) {
    $totalDue += count(array_filter(gp_tasks($p),
            fn($t) =>!$t['done'] && $t['date'] <= $today
        ));
    $totalDue += count(array_filter(gp_custom($p['id']),
            fn($t) =>!$t['completed'] && $t['due_date'] <= $today
        ));
    $health += (int) q('SELECT COUNT(*) FROM garden_observations WHERE plan_id=? AND resolved_at IS NULL',
        [$p['id']]
    )->fetchColumn();
}
?>
<section class="gp-hero gp-hero--welcome">
  <div class="gp-hero__welcome-copy">
    <span class="eyebrow">KHU VƯỜN CỦA BẠN · <?= e(fmt_date($today))
?></span>
    <h1>Xin chào, <?= e($homeUser['full_name'])
?>!</h1>
    <p>Quan sát cây, chăm sóc đúng lúc và lưu lại hành trình của bạn.</p>
    <div class="gp-actions"><a class="btn-forest" href="<?= e(url('public/calendar.php'))
?>">Mở lịch canh tác →</a><a class="btn btn-outline-success" href="<?= e(url('public/garden.php'))
?>">Hồ sơ canh tác của bạn</a></div>
  </div>
  <section class="gp-hero-weather" aria-labelledby="gp-weather-title">
    <div class="gp-hero-weather__heading"><span aria-hidden="true">☀</span><div><h2 id="gp-weather-title">Thời tiết khu vực</h2><?php if (isset(gp_cities()[$pref['city']])) : $city = gp_cities()[$pref['city']];
?><p><?= e($city[0])
?> · Vị trí đại diện</p><?php else :
?><p>Thông tin thời tiết cá nhân hóa</p><?php endif;
?></div></div>
    <?php if (isset(gp_cities()[$pref['city']])) :
?>
      <div data-gp-weather data-lat="<?= e($city[1])
?>" data-lon="<?= e($city[2])
?>" data-method="<?= e($chosen['growing_method'] ?? 'field')
?>">
        <button type="button" class="btn btn-sm btn-light" data-weather-load>Xem thời tiết</button>
        <p class="gp-hero-weather__output" data-weather-output role="status">Bấm để xem dự báo và gợi ý chăm sóc.</p>
      </div>
    <?php else :
?>
      <p class="gp-hero-weather__output">Chọn thành phố đại diện trong hồ sơ để xem dự báo.</p>
      <a class="gp-hero-weather__setup" href="<?= e(url('public/garden.php#preferences'))
?>">Thiết lập khu vực →</a>
    <?php endif;
?>
    <small class="gp-hero-weather__note">Dự báo không thay thế quan sát độ ẩm thực tế.</small>
  </section>
</section>
<?php if (!gp_ready()) gp_migration_notice();
?>
<div class="gp-kpis"><div><small>Vụ đang theo dõi</small><strong><?= count($plans)
?></strong></div><div><small>Công việc đến hạn</small><strong><?= $totalDue
?></strong></div><div><small>Dấu hiệu đang theo dõi</small><strong><?= $health
?></strong></div></div>
<?php if ($chosen) : $tasks = gp_tasks($chosen);
$custom = gp_custom($chosen['id']);
$done = count(array_filter($tasks,
        fn($t) => $t['done']
    ));
$due = array_values(array_filter($tasks,
        fn($t) =>!$t['done'] && $t['date'] <= $today
    ));
$upcoming = array_values(array_filter($tasks,
        fn($t) =>!$t['done'] && $t['date'] > $today
    ));
usort($upcoming,
    fn($a,
        $b
    ) => strcmp($a['date'],
        $b['date']
    )
);
$dueCustom = array_filter($custom,
    fn($t) =>!$t['completed'] && $t['due_date'] <= $today
);
?>
<div class="gp-dashboard-grid"><section class="gp-card"><form method="get"><label for="gp-choose">Vụ đang xem</label><select id="gp-choose" name="plan" class="form-select" data-gp-submit><?php foreach ($plans as $p) :
?><option value="<?= (int) $p['id']
?>" <?= $p['id'] === $chosen['id'] ? 'selected' : ''
?>><?= e($p['title'] . ' · ' . $p['variety_name'])
?></option><?php endforeach;
?></select><button class="btn btn-sm btn-outline-success mt-2">Xem vụ</button></form><div class="gp-current-panel"><small><?= gp_age($chosen['sow_date']) < 0 ? 'Chưa đến ngày gieo' : 'Ngày thứ ' . gp_age($chosen['sow_date']) . ' kể từ gieo'
?></small><h2><?= e(gp_stages()[gp_stage($chosen)])
?></h2><p><?= e($chosen['variety_name'])
?> · <?= $chosen['stage_override'] ? 'Theo quan sát' : 'Ước tính'
?></p><div class="gp-progress" role="progressbar" aria-label="Mốc đã hoàn thành" aria-valuenow="<?= $done
?>" aria-valuemax="<?= count($tasks)
?>"><i style="width:<?= round($done / count($tasks) * 100)
?>%"></i></div><small><?= $done
?>/<?= count($tasks)
?> mốc đã hoàn thành</small></div><?php gp_stage_nav($chosen);
?><div class="gp-actions"><a href="<?= e(url(gp_calendar_link($chosen['id'],
            gp_stage($chosen)
        )))
?>">Xem chi tiết giai đoạn →</a><a href="<?= e(url('public/pests.php'))
?>">Tra cứu dấu hiệu →</a></div></section>
<section class="gp-card"><h2>Việc cần làm hôm nay</h2><p class="gp-muted">Bao gồm việc quá hạn; kiểm tra cây trước khi thực hiện.</p><?php if (!$due && !$dueCustom) :
?><p class="gp-empty">Không có công việc đến hạn cho vụ này.</p><?php endif;
?><?php foreach ($due as $t) gp_task_row($chosen,
    $t,
    false,
    true
);
foreach ($dueCustom as $t) gp_task_row($chosen,
    $t,
    true,
    true
);
?><h3 class="h6 mt-3">Mốc tiếp theo</h3><?php if ($upcoming) :
?><p><?= e($upcoming[0]['title'])
?> · <?= e(fmt_date($upcoming[0]['date']))
?></p><?php else :
?><p class="gp-muted">Không còn mốc dự kiến chưa hoàn thành.</p><?php endif;
?><a href="<?= e(url(gp_calendar_link($chosen['id'])))
?>">Tất cả công việc & nhật ký →</a></section></div>
<div class="gp-dashboard-grid gp-dashboard-grid--single"><section class="gp-card"><h2>Dành riêng cho vụ này</h2><p class="gp-muted">Vì bạn đang trồng <?= e($chosen['variety_name'])
?>, ở giai đoạn <?= e(gp_stages()[gp_stage($chosen)])
?><?= $pref['experience'] === 'new' ? ', hãy bắt đầu với hướng dẫn cơ bản.' : ', hãy đối chiếu kỹ thuật với nhật ký thực tế.'
?></p><p><?=['pot' => 'Kiểm tra thoát nước và độ ẩm giá thể trong chậu.',
    'field' => 'Quan sát độ ẩm đất và điều kiện ngoài trời.',
    'greenhouse' => 'Kiểm tra thông gió và điều kiện trong nhà màng.'
][$chosen['growing_method']] ?? ''
?></p><p class="gp-muted">Vùng trồng: <?= e(['north' => 'Miền Bắc',
        'central' => 'Miền Trung',
        'south' => 'Miền Nam',
        'highlands' => 'Tây Nguyên',
        'unspecified' => 'Chưa chọn'
    ][$chosen['broad_region']] ?? 'Chưa chọn')
?>.</p><?php $hist = q("SELECT AVG(DATEDIFF(first_harvest_date,sow_date)) AS avg_days,COUNT(*) AS n FROM garden_plans WHERE user_id=? AND status='completed' AND variety_id=? AND broad_region=? AND growing_method=? AND first_harvest_date IS NOT NULL",
    [$uid,
        $chosen['variety_id'],
        $chosen['broad_region'],
        $chosen['growing_method']
    ]
)->fetch();
if ($hist['n']) :
?><p class="gp-muted">Lịch sử <?= (int) $hist['n']
?> vụ cùng giống, vùng và cách trồng: thu hoạch đầu trung bình ngày <?= round($hist['avg_days'])
?>. Chỉ để tham khảo.</p><?php endif;
?><p class="gp-muted">Mục tiêu: <?=['home' => 'phục vụ gia đình',
    'business' => 'kinh doanh',
    'learning' => 'học hỏi, trải nghiệm'
][$pref['purpose']]
?> · Thời gian dự kiến: <?= (int) $pref['minutes_per_day']
?> phút/ngày.</p><?php foreach (gp_recommend($chosen) as $post) :
?><a class="gp-link-row" href="<?= e(url('public/post.php?slug=' . rawurlencode($post['slug'])))
?>"><?= e($post['title'])
?> →</a><?php endforeach;
?><?php $recent = q('SELECT observation,observed_at FROM garden_observations WHERE plan_id=? AND resolved_at IS NULL ORDER BY observed_at DESC LIMIT 1',
    [$chosen['id']]
)->fetch();
if ($recent) :
?><p class="gp-warn mt-2">Đang theo dõi: <?= e(excerpt($recent['observation'],
        120
    ))
?> · <?= e(fmt_date($recent['observed_at']))
?></p><?php endif;
?><?php $forum = q('SELECT t.id,t.title FROM forum_threads t WHERE t.title LIKE ? OR t.body LIKE ? ORDER BY t.last_reply_at DESC,t.id DESC LIMIT 3',
    [like_escape($chosen['variety_name']),
        like_escape(gp_stages()[gp_stage($chosen)])
    ]
)->fetchAll();
if ($forum) :
?><h3 class="h6 mt-3">Thảo luận có liên quan</h3><?php foreach ($forum as $f) :
?><a class="gp-link-row" href="<?= e(url('public/community_thread.php?id=' . $f['id']))
?>"><?= e($f['title'])
?> →</a><?php endforeach;
endif;
?></section>
</div>
<?php else :
?><section class="gp-card"><h2>Bắt đầu vụ đầu tiên</h2><p>Chọn giống, ngày gieo và nơi trồng để nhận lịch hướng dẫn riêng.</p><a class="btn-forest" href="<?= e(url('public/calendar.php'))
?>">Tạo vụ canh tác</a></section><?php endif;
?>
<div class="gp-actions mb-4"><a class="btn btn-outline-success" href="<?= e(url('public/notifications.php'))
?>">Thông báo</a><a class="btn btn-outline-success" href="<?= e(url('public/garden.php#saved'))
?>">Kiến thức đã lưu</a><a class="btn btn-outline-success" href="<?= e(url('public/community.php'))
?>">Góc cộng đồng</a><a class="btn btn-outline-success" href="<?= e(url('public/posts.php'))
?>">Thư viện kiến thức</a></div>
