<?php
require_once __DIR__ . '/../includes/functions_public.php';
require_once __DIR__ . '/../includes/auth.php';

// Cho phép xem trước khu vườn, nhưng yêu cầu đăng nhập để xem dữ liệu kế hoạch cá nhân.
if (!is_logged_in()) {
    $page_title = 'Lịch canh tác';
    $active = 'calendar';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="garden-preview-section" aria-label="Các chức năng trong lịch canh tác">
      <div class="garden-preview-grid">
        <a class="garden-preview-card" href="<?= e(url('public/account.php?return=calendar&notice=login_required')) ?>"><span>01</span><h3>Lập lịch theo giống</h3><p>Tạo và chỉnh sửa nhiều vụ theo ngày gieo, vùng trồng và cách trồng.</p></a>
        <a class="garden-preview-card" href="<?= e(url('public/account.php?return=calendar&notice=login_required')) ?>"><span>02</span><h3>Theo dõi tiến độ</h3><p>Xem các mốc chăm sóc dự kiến và đánh dấu công việc đã hoàn thành.</p></a>
        <a class="garden-preview-card" href="<?= e(url('public/account.php?return=calendar&notice=login_required')) ?>"><span>03</span><h3>Gợi ý theo giai đoạn</h3><p>Nhận bài viết hướng dẫn và mục sâu bệnh cần quan sát theo giai đoạn cây.</p></a>
        <a class="garden-preview-card" href="<?= e(url('public/account.php?return=calendar&notice=login_required')) ?>"><span>04</span><h3>Học từ vụ trước</h3><p>Lưu ngày thu hoạch và sản lượng để so sánh các vụ cùng giống và điều kiện trồng.</p></a>
        <a class="garden-preview-card" href="<?= e(url('public/account.php?return=calendar&notice=login_required')) ?>"><span>05</span><h3>Nhật ký sâu bệnh</h3><p>Ghi nhận dấu hiệu, mức độ và trạng thái theo dõi trong từng vụ.</p></a>
        <a class="garden-preview-card" href="<?= e(url('public/account.php?return=calendar&notice=login_required')) ?>"><span>06</span><h3>Lưu lịch sử cá nhân</h3><p>Giữ lại các vụ đã hoàn tất để dùng làm dữ liệu tham khảo cho kế hoạch sau.</p></a>
      </div>
    </section>

    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$user = current_user();
$userId = (int)$user['id'];
$page_title = 'Khu vườn của tôi';
$active = 'calendar';
$error = '';
$validRegions = ['north', 'central', 'south', 'highlands', 'unspecified'];
$validMethods = ['field', 'greenhouse', 'pot'];
$validStages = ['nursery', 'vegetative', 'flowering', 'fruiting', 'harvest'];
$taskTemplates = [
    ['key' => 'sow', 'day' => 0, 'title' => 'Gieo hạt', 'note' => 'Dùng khay hoặc bầu có thoát nước; giữ ẩm nhẹ, tránh để giá thể sũng nước.'],
    ['key' => 'germination', 'day' => 7, 'title' => 'Kiểm tra hạt nảy mầm', 'note' => 'Đặt cây con nơi sáng, tưới nhẹ và theo dõi cây lên không đều.'],
    ['key' => 'true-leaves', 'day' => 14, 'title' => 'Kiểm tra lá thật và cây con', 'note' => 'Tỉa cây quá dày; kiểm tra mặt dưới lá và gốc cây.'],
    ['key' => 'harden', 'day' => 23, 'title' => 'Làm quen cây với nắng và gió', 'note' => 'Tăng dần thời gian cây ở ngoài trời trước khi chuyển trồng.'],
    ['key' => 'transplant', 'day' => 25, 'title' => 'Dự kiến chuyển cây ra vị trí trồng', 'note' => 'Mốc tham khảo; chuyển khi cây khỏe và có khoảng 4–6 lá thật.'],
    ['key' => 'support', 'day' => 38, 'title' => 'Chuẩn bị cọc hoặc giàn', 'note' => 'Điều chỉnh độ chắc theo kiểu sinh trưởng và tải quả của giống.'],
    ['key' => 'flowering', 'day' => 52, 'title' => 'Theo dõi ra hoa và độ ẩm', 'note' => 'Giữ độ ẩm ổn định, quan sát hiện tượng rụng hoa và côn trùng.'],
    ['key' => 'fruit-set', 'day' => 67, 'title' => 'Theo dõi đậu quả', 'note' => 'Quan sát quả non, lá và thân; ghi lại bất thường để đối chiếu thư viện sâu bệnh.'],
];

// Chuẩn hóa ngày và dữ liệu biểu mẫu trước khi dùng trong truy vấn hoặc lưu kế hoạch.
function garden_date_is_valid($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}
function garden_date_to_iso($value)
{
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})$/', $value, $parts)) {
        $day = (int)$parts[1];
        $month = (int)$parts[2];
        $year = (int)$parts[3];
        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : $value;
    }
    return $value;
}
function garden_date_display($value)
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$value);
    return $date && $date->format('Y-m-d') === $value ? $date->format('d/m/Y') : (string)$value;
}
function garden_post_text($key)
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
function garden_owned_plan($planId, $userId)
{
    return q('SELECT * FROM garden_plans WHERE id = ? AND user_id = ?', [(int)$planId, (int)$userId])->fetch();
}
function garden_stage_label($stage)
{
    $labels = ['nursery' => 'Ươm cây con', 'vegetative' => 'Sinh trưởng thân lá', 'flowering' => 'Ra hoa', 'fruiting' => 'Đậu quả', 'harvest' => 'Thu hoạch'];
    return $labels[$stage] ?? 'Chưa xác định';
}
function garden_region_label($region)
{
    $labels = ['north' => 'Miền Bắc', 'central' => 'Miền Trung', 'south' => 'Miền Nam', 'highlands' => 'Tây Nguyên', 'unspecified' => 'Chưa chọn'];
    return $labels[$region] ?? 'Chưa chọn';
}
function garden_method_label($method)
{
    $labels = ['field' => 'Ngoài trời / ruộng', 'greenhouse' => 'Nhà màng / nhà lưới', 'pot' => 'Chậu / ban công'];
    return $labels[$method] ?? 'Ngoài trời / ruộng';
}
function garden_days_since($startDate, $endDate)
{
    return (int)(new DateTimeImmutable($startDate))->diff(new DateTimeImmutable($endDate))->format('%r%a');
}

// Xử lý kế hoạch, công việc, thu hoạch và ghi nhận sâu bệnh trước khi tải giao diện.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_plan') {
        $title = garden_post_text('title');
        $sowDate = garden_date_to_iso($_POST['sow_date'] ?? '');
        $varietyId = (int)($_POST['variety_id'] ?? 0);
        $region = $_POST['broad_region'] ?? 'unspecified';
        $method = $_POST['growing_method'] ?? 'field';
        $variety = q('SELECT id FROM tomato_varieties WHERE id = ?', [$varietyId])->fetch();
        if ($title === '' || mb_strlen($title, 'UTF-8') > 100) {
            $error = 'Tên luống hoặc chậu cần có từ 1 đến 100 ký tự.';
        } elseif (!garden_date_is_valid($sowDate)) {
            $error = 'Ngày gieo chưa hợp lệ.';
        } elseif (!$variety) {
            $error = 'Hãy chọn một trong năm nhóm giống được hỗ trợ.';
        } elseif (!in_array($region, $validRegions, true) || !in_array($method, $validMethods, true)) {
            $error = 'Vùng trồng hoặc phương thức trồng chưa hợp lệ.';
        } else {
            q(
                'INSERT INTO garden_plans (user_id, variety_id, title, sow_date, broad_region, growing_method) VALUES (?,?,?,?,?,?)',
                [$userId, $varietyId, $title, $sowDate, $region, $method]
            );
            $newId = (int)db()->lastInsertId();
            flash('success', 'Đã tạo vụ canh tác mới.');
            redirect('public/calendar.php?plan=' . $newId);
        }
    } elseif ($action === 'update_plan') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = garden_owned_plan($planId, $userId);
        $title = garden_post_text('title');
        $sowDate = garden_date_to_iso($_POST['sow_date'] ?? '');
        $varietyId = (int)($_POST['variety_id'] ?? 0);
        $region = $_POST['broad_region'] ?? 'unspecified';
        $method = $_POST['growing_method'] ?? 'field';
        $variety = q('SELECT id FROM tomato_varieties WHERE id=?', [$varietyId])->fetch();
        if (!$plan || $plan['status'] !== 'active') {
            $error = 'Chỉ có thể sửa vụ đang theo dõi.';
        } elseif ($title === '' || mb_strlen($title, 'UTF-8') > 100) {
            $error = 'Tên luống hoặc chậu cần có từ 1 đến 100 ký tự.';
        } elseif (!garden_date_is_valid($sowDate)) {
            $error = 'Ngày gieo chưa hợp lệ.';
        } elseif (!$variety) {
            $error = 'Hãy chọn một trong năm nhóm giống được hỗ trợ.';
        } elseif (!in_array($region, $validRegions, true) || !in_array($method, $validMethods, true)) {
            $error = 'Vùng trồng hoặc phương thức trồng chưa hợp lệ.';
        } else {
            q(
                'UPDATE garden_plans SET title=?, sow_date=?, variety_id=?, broad_region=?, growing_method=? WHERE id=? AND user_id=?',
                [$title, $sowDate, $varietyId, $region, $method, $planId, $userId]
            );
            flash('success', 'Đã cập nhật thông tin vụ canh tác.');
            redirect('public/calendar.php?plan=' . $planId);
        }
    } elseif ($action === 'toggle_task') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $taskKey = $_POST['task_key'] ?? '';
        $allowedKeys = array_merge(array_column($taskTemplates, 'key'), ['first-harvest', 'harvest-review']);
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && $plan['status'] === 'active' && in_array($taskKey, $allowedKeys, true)) {
            if (($_POST['completed'] ?? '') === '1') {
                q('INSERT INTO garden_plan_tasks (plan_id, task_key, completed_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE completed_at=NOW()', [$planId, $taskKey]);
            } else {
                q('DELETE FROM garden_plan_tasks WHERE plan_id = ? AND task_key = ?', [$planId, $taskKey]);
            }
            redirect('public/calendar.php?plan=' . $planId);
        }
        $error = 'Không tìm thấy công việc hoặc vụ canh tác.';
    } elseif ($action === 'set_stage') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $stage = $_POST['stage_override'] ?? '';
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && $plan['status'] === 'active' && ($stage === '' || in_array($stage, $validStages, true))) {
            q('UPDATE garden_plans SET stage_override = ? WHERE id = ? AND user_id = ?', [$stage !== '' ? $stage : null, $planId, $userId]);
            flash('success', $stage === '' ? 'Đã chuyển về tự nhận diện giai đoạn.' : 'Đã cập nhật giai đoạn quan sát.');
            redirect('public/calendar.php?plan=' . $planId);
        }
        $error = 'Không thể cập nhật giai đoạn của vụ này.';
    } elseif ($action === 'complete_plan') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = garden_owned_plan($planId, $userId);
        $harvestDate = garden_date_to_iso($_POST['first_harvest_date'] ?? '');
        $yieldText = garden_post_text('yield_kg');
        $yield = $yieldText === '' ? null : filter_var($yieldText, FILTER_VALIDATE_FLOAT);
        if (!$plan || $plan['status'] !== 'active') {
            $error = 'Chỉ có thể hoàn tất vụ đang theo dõi.';
        } elseif (!garden_date_is_valid($harvestDate) || $harvestDate < $plan['sow_date'] || $harvestDate > date('Y-m-d')) {
            $error = 'Ngày thu hoạch đầu tiên cần nằm từ ngày gieo đến hôm nay.';
        } elseif ($yieldText !== '' && ($yield === false || $yield < 0 || $yield > 999999)) {
            $error = 'Sản lượng cần là số kg hợp lệ.';
        } else {
            q(
                "UPDATE garden_plans SET status='completed', first_harvest_date=?, yield_kg=?, stage_override='harvest', completed_at=NOW() WHERE id=? AND user_id=?",
                [$harvestDate, $yield, $planId, $userId]
            );
            flash('success', 'Đã lưu vụ vào lịch sử. Số liệu này sẽ giúp gợi ý vụ sau sát với khu vườn của bạn hơn.');
            redirect('public/calendar.php');
        }
    } elseif ($action === 'archive_plan') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && $plan['status'] === 'active') {
            q("UPDATE garden_plans SET status='archived' WHERE id=? AND user_id=? AND status='active'", [$planId, $userId]);
            flash('success', 'Đã chuyển vụ sang lưu trữ; lịch sử và ghi nhận vẫn được giữ.');
            redirect('public/calendar.php');
        }
        $error = 'Không tìm thấy vụ canh tác.';
    } elseif ($action === 'delete_plan') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && in_array($plan['status'], ['active', 'completed', 'archived'], true)) {
            q('DELETE FROM garden_plans WHERE id=? AND user_id=?', [$planId, $userId]);
            flash('success', 'Đã xóa vụ canh tác cùng nhật ký và tiến độ của vụ đó.');
            redirect('public/calendar.php');
        }
        $error = 'Không tìm thấy vụ canh tác để xóa.';
    } elseif ($action === 'add_observation') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $pestId = (int)($_POST['pest_id'] ?? 0);
        $severity = $_POST['severity'] ?? 'low';
        $observation = garden_post_text('observation');
        $observedAt = garden_date_to_iso($_POST['observed_at'] ?? date('Y-m-d'));
        $plan = garden_owned_plan($planId, $userId);
        $pestValid = !$pestId || q('SELECT id FROM pests WHERE id=?', [$pestId])->fetch();
        if (!$plan || $plan['status'] !== 'active' || !$pestValid) {
            $error = 'Không tìm thấy vụ hoặc hồ sơ sâu bệnh.';
        } elseif (!in_array($severity, ['low','medium','high'], true)) {
            $error = 'Mức độ theo dõi chưa hợp lệ.';
        } elseif ($observation === '' || mb_strlen($observation, 'UTF-8') > 2000) {
            $error = 'Mô tả cần có từ 1 đến 2.000 ký tự.';
        } elseif (!garden_date_is_valid($observedAt) || $observedAt < $plan['sow_date'] || $observedAt > date('Y-m-d')) {
            $error = 'Ngày ghi nhận cần nằm từ ngày gieo đến hôm nay.';
        } else {
            q(
                'INSERT INTO garden_observations (plan_id, user_id, pest_id, severity, observation, observed_at) VALUES (?,?,?,?,?,?)',
                [$planId, $userId, $pestId ?: null, $severity, $observation, $observedAt]
            );
            flash('success', 'Đã lưu ghi nhận theo dõi.');
            redirect('public/calendar.php?plan=' . $planId . '#monitoring');
        }
    } elseif ($action === 'resolve_observation') {
        $observationId = (int)($_POST['observation_id'] ?? 0);
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && $plan['status'] === 'active') {
            q('UPDATE garden_observations SET resolved_at=CURDATE() WHERE id=? AND plan_id=? AND user_id=? AND resolved_at IS NULL', [$observationId, $planId, $userId]);
        }
        redirect('public/calendar.php?plan=' . $planId . '#monitoring');
    }
}

$varieties = q('SELECT * FROM tomato_varieties ORDER BY sort_order, id')->fetchAll();
$allPlans = q('SELECT gp.*, v.name AS variety_name, v.code AS variety_code, v.group_label,
                      v.harvest_min_days_after_transplant, v.harvest_max_days_after_transplant, v.evidence_note, v.source_url, v.secondary_source_url
               FROM garden_plans gp JOIN tomato_varieties v ON v.id=gp.variety_id
               WHERE gp.user_id=? ORDER BY gp.created_at DESC, gp.id DESC', [$userId])->fetchAll();
$activePlans = array_values(array_filter($allPlans, fn ($p) => $p['status'] === 'active'));
$historyPlans = array_values(array_filter($allPlans, fn ($p) => in_array($p['status'], ['completed','archived'], true)));
$selectedId = (int)($_GET['plan'] ?? 0);
$currentPlan = null;
$isHistoryView = false;
foreach ($historyPlans as $candidate) {
    if ((int)$candidate['id'] === $selectedId) {
        $currentPlan = $candidate;
        $isHistoryView = true;
        break;
    }
}
foreach ($activePlans as $candidate) {
    if (!$currentPlan && (int)$candidate['id'] === $selectedId) {
        $currentPlan = $candidate;
    }
}
if (!$currentPlan && $activePlans) {
    $currentPlan = $activePlans[0];
}

$today = date('Y-m-d');
$planReferenceDate = $today;
if ($currentPlan && $isHistoryView) {
    $planReferenceDate = $currentPlan['status'] === 'completed' && !empty($currentPlan['first_harvest_date'])
        ? $currentPlan['first_harvest_date']
        : substr($currentPlan['updated_at'], 0, 10);
}
$currentStage = null;
$stageSlug = null;
$stageAdvice = '';
$stagePosts = [];
$watchPests = [];
$completedTasks = [];
$planDays = 0;
$timeline = [];
$sameVarietyHistory = [];
$historyUsesSameContext = false;
$averageHarvestDays = null;
$averageYield = null;
$observations = [];
if ($currentPlan) {
    $planDays = max(0, garden_days_since($currentPlan['sow_date'], $planReferenceDate));
    $harvestStartDay = 25 + (int)$currentPlan['harvest_min_days_after_transplant'];
    if ($currentPlan['stage_override']) {
        $currentStage = $currentPlan['stage_override'];
    } elseif ($planDays < 25) {
        $currentStage = 'nursery';
    } elseif ($planDays < 48) {
        $currentStage = 'vegetative';
    } elseif ($planDays < 62) {
        $currentStage = 'flowering';
    } elseif ($planDays < $harvestStartDay) {
        $currentStage = 'fruiting';
    } else {
        $currentStage = 'harvest';
    }
    $stageSlug = ['nursery' => 'gieo-uom','vegetative' => 'sinh-truong','flowering' => 'ra-hoa-dau-qua','fruiting' => 'ra-hoa-dau-qua','harvest' => 'thu-hoach'][$currentStage];
    $stageAdvice = [
        'nursery' => 'Ưu tiên cây con khỏe, giá thể thoát nước và vệ sinh khay ươm. Mốc chuyển trồng là ước tính; hãy dựa vào lá thật và sức cây.',
        'vegetative' => 'Theo dõi sinh trưởng thân lá, buộc đỡ khi cần và giữ độ ẩm ổn định. Kiểm tra mặt dưới lá định kỳ.',
        'flowering' => 'Theo dõi hoa, côn trùng và biến động ẩm; tránh để cây khô hạn rồi tưới dồn.',
        'fruiting' => 'Theo dõi quả non và giữ nước ổn định; kiểm tra sâu đục quả, nứt quả và dấu hiệu thối.',
        'harvest' => 'Hái theo độ chín phù hợp mục đích sử dụng, ghi ngày bắt đầu thu và sản lượng để so sánh vụ sau.',
    ][$currentStage];
    $methodAdvice = [
        'greenhouse' => 'Trồng nhà màng/nhà lưới: để ý thông gió và độ ẩm, nhất là khi tán lá dày.',
        'pot' => 'Trồng chậu: kiểm tra độ ẩm thường xuyên hơn vì giá thể trong chậu có thể khô nhanh; bảo đảm lỗ thoát nước thông.',
        'field' => 'Trồng ngoài trời: kiểm tra cây sau mưa và giữ nước tưới ổn định trong các đợt nắng.',
    ][$currentPlan['growing_method']];
    $varietyAdvice = [
        'savior-vt3' => 'Với nhóm Savior/VT3, ghi ngày chuyển trồng thực tế để lần sau tinh chỉnh khung thu hoạch.',
        'cvr9' => 'CVR9 có ghi nhận chống chịu một số bệnh; vẫn cần theo dõi vì chống chịu không phải miễn nhiễm.',
        'cherry-nt10' => 'Với nhóm Cherry NT10, ưu tiên tán thông thoáng và ghi các đợt hái quả ăn tươi.',
        'beef' => 'Với cà chua Beef, theo dõi độ ẩm ổn định và đỡ cành khi quả lớn dần.',
        'trang-nong-tn30-tn24' => 'Với TN30/TN24, lưu ý mùa vụ và ghi ngày phát triển thực tế theo vùng trồng.',
    ][$currentPlan['variety_code']];
    $contextAdvice = $varietyAdvice . ' ' . $methodAdvice;

    $stageRow = q('SELECT id FROM growth_stages WHERE slug=?', [$stageSlug])->fetch();
    if ($stageRow) {
        $stagePosts = q("SELECT id,title,slug,summary FROM posts WHERE status='published' AND growth_stage_id=? ORDER BY created_at DESC LIMIT 3", [(int)$stageRow['id']])->fetchAll();
    }

    $watchSlugs = [
        'nursery' => ['sau-xam','au-trung-bo-re-bo-dua','benh-thoi-goc-moc-trang'],
        'vegetative' => ['benh-suong-mai-som','benh-suong-mai-muon','bo-phan-trang','bo-nhay'],
        'flowering' => ['bo-tri','rep-moi','rung-hoa-sinh-ly'],
        'fruiting' => ['sau-duc-qua-ca-chua','thoi-dit-qua','nut-qua-xuyen-tam'],
        'harvest' => ['sau-duc-qua-ca-chua','thoi-dit-qua','nut-qua-xuyen-tam'],
    ][$currentStage];
    $marks = implode(',', array_fill(0, count($watchSlugs), '?'));
    $watchPests = q("SELECT id,name,slug,type,prevention,description FROM pests WHERE slug IN ($marks) ORDER BY FIELD(slug," . implode(',', array_fill(0, count($watchSlugs), '?')) . ')', array_merge($watchSlugs, $watchSlugs))->fetchAll();
    $completedTasks = q('SELECT task_key FROM garden_plan_tasks WHERE plan_id=?', [(int)$currentPlan['id']])->fetchAll(PDO::FETCH_COLUMN);

    $timeline = $taskTemplates;
    $timeline[] = ['key' => 'first-harvest', 'day' => $harvestStartDay, 'title' => 'Bắt đầu cửa sổ thu hoạch ước tính', 'note' => 'Dự kiến trong khoảng ngày thứ ' . $harvestStartDay . ' đến ngày thứ ' . (25 + (int)$currentPlan['harvest_max_days_after_transplant']) . ' từ gieo. ' . $currentPlan['evidence_note']];
    $timeline[] = ['key' => 'harvest-review', 'day' => 25 + (int)$currentPlan['harvest_max_days_after_transplant'], 'title' => 'Đối chiếu giai đoạn thu hoạch', 'note' => 'Nếu cây chưa chín, hãy tiếp tục quan sát thực tế và ghi nhận lại; thời gian thay đổi theo điều kiện trồng.'];
    usort($timeline, fn ($a, $b) => $a['day'] <=> $b['day']);

    $observationLimit = $isHistoryView ? '' : ' LIMIT 12';
    $observations = q(
        'SELECT go.*, p.name AS pest_name, p.slug AS pest_slug, p.type AS pest_type
                       FROM garden_observations go LEFT JOIN pests p ON p.id=go.pest_id
                       WHERE go.plan_id=? AND go.user_id=? ORDER BY (go.resolved_at IS NULL) DESC, go.observed_at DESC' . $observationLimit,
        [(int)$currentPlan['id'], $userId]
    )->fetchAll();
}

if ($currentPlan) {
    $sameVarietyHistory = array_values(array_filter($historyPlans, fn ($p) => (int)$p['variety_id'] === (int)$currentPlan['variety_id'] && $p['status'] === 'completed' && !empty($p['first_harvest_date'])));
    if ($sameVarietyHistory) {
        $sameContextHistory = array_values(array_filter($sameVarietyHistory, fn ($p) => $p['broad_region'] === $currentPlan['broad_region'] && $p['growing_method'] === $currentPlan['growing_method']));
        if ($sameContextHistory) {
            $sameVarietyHistory = $sameContextHistory;
            $historyUsesSameContext = true;
        }
        $dayValues = [];
        $yieldValues = [];
        foreach ($sameVarietyHistory as $past) {
            $dayValues[] = garden_days_since($past['sow_date'], $past['first_harvest_date']);
            if ($past['yield_kg'] !== null) {
                $yieldValues[] = (float)$past['yield_kg'];
            }
        }
        $averageHarvestDays = (int)round(array_sum($dayValues) / count($dayValues));
        if ($yieldValues) {
            $averageYield = array_sum($yieldValues) / count($yieldValues);
        }
    }
}
$pestChoices = q('SELECT id,name,type FROM pests ORDER BY type,name')->fetchAll();
// Hiển thị kế hoạch đang chọn, lịch trình, ghi nhận và lịch sử đã lưu.
require __DIR__ . '/../includes/header.php';
?>
<section class="garden-intro">
  <div class="garden-intro__copy">
    <span class="eyebrow">KHU VƯỜN CỦA <?= e(mb_strtoupper($user['full_name'], 'UTF-8')) ?></span>
    <h1>Lịch canh tác của bạn</h1>
    <p>Theo dõi tiến độ, việc cần làm và ghi nhận trong từng vụ cà chua.</p>
  </div>
  <?php if ($historyPlans): ?><div class="garden-intro__actions"><a class="garden-history-jump" href="#history-title">Lịch sử canh tác <span aria-hidden="true">↓</span></a></div><?php endif; ?>
</section>

<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<details class="garden-new-plan mb-4" aria-labelledby="new-plan-title" <?= (!$allPlans || $error !== '') ? 'open' : '' ?>>
  <summary class="garden-new-plan__summary" id="new-plan-title">
    <span><span class="eyebrow">BẮT ĐẦU VỤ MỚI</span><strong>Tạo lịch theo giống cà chua</strong></span>
    <span class="garden-new-plan__toggle" aria-hidden="true">+</span>
  </summary>
  <div class="card-body">
    <form method="post" class="garden-new-plan-form"><?= csrf_field() ?><input type="hidden" name="action" value="create_plan">
      <div class="garden-form-field"><label class="form-label" for="plan-title">Tên luống / chậu</label><input class="form-control" id="plan-title" name="title" maxlength="100" placeholder="Ví dụ: Luống cà chua mùa thu" required></div>
      <div class="garden-form-field"><label class="form-label" for="plan-variety">Nhóm giống</label><select class="form-select" id="plan-variety" name="variety_id" required><option value="">Chọn giống</option><?php foreach ($varieties as $v): ?><option value="<?= (int)$v['id'] ?>"><?= e($v['name']) ?></option><?php endforeach; ?></select></div>
      <div class="garden-form-field"><label class="form-label" for="plan-date">Ngày gieo hạt</label><div class="date-entry"><input class="form-control date-entry__text" type="text" id="plan-date" name="sow_date" value="<?= e(garden_date_display($today)) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" pattern="(?:\d{1,2}[/.]\d{1,2}[/.]\d{4}|\d{4}-\d{2}-\d{2})" data-date-entry required><span class="date-entry__picker"><span aria-hidden="true">▦</span><input type="date" data-date-picker aria-label="Chọn ngày gieo từ lịch" value="<?= e($today) ?>"></span></div></div>
      <div class="garden-form-field"><label class="form-label" for="plan-region">Vùng trồng</label><select class="form-select" id="plan-region" name="broad_region"><?php foreach (['north' => 'Miền Bắc','central' => 'Miền Trung','south' => 'Miền Nam','highlands' => 'Tây Nguyên','unspecified' => 'Chưa chọn'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $value === 'unspecified' ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="garden-form-field"><label class="form-label" for="plan-method">Cách trồng</label><select class="form-select" id="plan-method" name="growing_method"><?php foreach (['field' => 'Ngoài trời','greenhouse' => 'Nhà màng','pot' => 'Chậu'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $value === 'field' ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="garden-new-plan-actions"><button class="btn-forest" type="submit">Tạo lịch canh tác <b>→</b></button></div>
    </form>
  </div>
</details>

<?php if ($activePlans): ?>
<section class="garden-plans" aria-labelledby="active-plans-title">
  <div class="section-heading"><div><span class="eyebrow">TIẾN ĐỘ CÁC VỤ</span><h2 id="active-plans-title">Đang canh tác</h2></div></div>
  <nav class="garden-plan-tabs" aria-label="Chọn vụ canh tác">
    <?php foreach ($activePlans as $p): ?><a class="garden-plan-tab<?= $currentPlan && (int)$currentPlan['id'] === (int)$p['id'] ? ' is-active' : '' ?>" href="<?= url('public/calendar.php?plan='.(int)$p['id']) ?>" aria-current="<?= $currentPlan && (int)$currentPlan['id'] === (int)$p['id'] ? 'page' : 'false' ?>"><strong><?= e($p['title']) ?></strong><span><?= e($p['variety_name']) ?> · gieo <?= e(fmt_date($p['sow_date'])) ?></span></a><?php endforeach; ?>
  </nav>
</section>
<?php endif; ?>

<?php if ($currentPlan): ?>
<?php $doneCount = count(array_intersect($completedTasks, array_column($timeline, 'key')));
    $taskTotal = count($timeline);
    $progressPct = $taskTotal ? (int)round($doneCount / $taskTotal * 100) : 0; ?>
<section class="garden-dashboard" id="plan-review" aria-label="Bảng điều khiển vụ <?= e($currentPlan['title']) ?>">
  <div class="garden-hero-card">
    <div><span class="eyebrow"><?= $isHistoryView ? ($currentPlan['status'] === 'completed' ? 'VỤ ĐÃ HOÀN THÀNH' : 'VỤ ĐÃ LƯU TRỮ') : 'VỤ ĐANG CHỌN' ?></span><h2><?= e($currentPlan['title']) ?></h2><p><?= e($currentPlan['variety_name']) ?> · <?= e(garden_region_label($currentPlan['broad_region'])) ?> · <?= e(garden_method_label($currentPlan['growing_method'])) ?></p></div>
    <div class="garden-progress"><strong><?= $progressPct ?>%</strong><span><?= $doneCount ?>/<?= $taskTotal ?> mốc đã hoàn thành</span><div class="garden-progress__track"><i style="width:<?= $progressPct ?>%"></i></div></div>
  </div>
  <?php if ($isHistoryView): ?><a class="garden-review-return" href="#history-title">← Về danh sách vụ đã lưu</a><?php endif; ?>
  <?php if (!$isHistoryView): ?>
    <details class="garden-edit-details"><summary>Chỉnh sửa thông tin vụ</summary><form method="post" class="row g-2 align-items-end"><?= csrf_field() ?><input type="hidden" name="action" value="update_plan"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><div class="col-md-3"><label class="form-label" for="edit-plan-title">Tên luống / chậu</label><input class="form-control" id="edit-plan-title" name="title" maxlength="100" value="<?= e($currentPlan['title']) ?>" required></div><div class="col-md-3"><label class="form-label" for="edit-plan-variety">Nhóm giống</label><select class="form-select" id="edit-plan-variety" name="variety_id"><?php foreach ($varieties as $v): ?><option value="<?= (int)$v['id'] ?>" <?= (int)$currentPlan['variety_id'] === (int)$v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><label class="form-label" for="edit-plan-date">Ngày gieo</label><div class="date-entry"><input class="form-control date-entry__text" type="text" id="edit-plan-date" name="sow_date" value="<?= e(garden_date_display($currentPlan['sow_date'])) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" pattern="(?:\d{1,2}[/.]\d{1,2}[/.]\d{4}|\d{4}-\d{2}-\d{2})" data-date-entry required><span class="date-entry__picker"><span aria-hidden="true">▦</span><input type="date" data-date-picker aria-label="Chọn ngày gieo từ lịch" value="<?= e($currentPlan['sow_date']) ?>"></span></div></div><div class="col-md-2"><label class="form-label" for="edit-plan-region">Vùng</label><select class="form-select" id="edit-plan-region" name="broad_region"><?php foreach (['north' => 'Miền Bắc','central' => 'Miền Trung','south' => 'Miền Nam','highlands' => 'Tây Nguyên','unspecified' => 'Chưa chọn'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $currentPlan['broad_region'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><label class="form-label" for="edit-plan-method">Cách trồng</label><select class="form-select" id="edit-plan-method" name="growing_method"><?php foreach (['field' => 'Ngoài trời','greenhouse' => 'Nhà màng','pot' => 'Chậu'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $currentPlan['growing_method'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><div class="col-12"><button class="btn btn-sm btn-outline-success">Lưu thay đổi</button></div></form></details>
  <?php else: ?>
    <div class="garden-history-details"><span>Ngày gieo: <strong><?= e(fmt_date($currentPlan['sow_date'])) ?></strong></span><?php if ($currentPlan['first_harvest_date']): ?><span>Thu hoạch đầu: <strong><?= e(fmt_date($currentPlan['first_harvest_date'])) ?></strong></span><?php endif; ?><?php if ($currentPlan['yield_kg'] !== null): ?><span>Sản lượng: <strong><?= e(number_format((float)$currentPlan['yield_kg'], 1, ',', '.')) ?> kg</strong></span><?php endif; ?></div>
  <?php endif; ?>

  <div class="garden-insight-grid">
    <article class="garden-insight garden-insight--stage"><span class="insight-icon">⌁</span><span class="eyebrow">GIAI ĐOẠN ƯỚC TÍNH</span><h3><?= e(garden_stage_label($currentStage)) ?></h3><p><?= e($stageAdvice) ?></p><p class="garden-context-advice"><strong>Điều chỉnh theo vườn:</strong> <?= e($contextAdvice) ?></p>
      <?php if (!$isHistoryView): ?><form method="post" class="stage-override-form"><?= csrf_field() ?><input type="hidden" name="action" value="set_stage"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><label class="visually-hidden" for="stage-override">Chỉnh giai đoạn theo quan sát</label><select class="form-select form-select-sm" id="stage-override" name="stage_override"><option value="">Tự ước tính từ ngày gieo</option><?php foreach ($validStages as $s): ?><option value="<?= e($s) ?>" <?= $currentPlan['stage_override'] === $s ? 'selected' : '' ?>><?= e(garden_stage_label($s)) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-success mt-2">Cập nhật giai đoạn</button></form><?php else: ?><div class="insight-meta">Giai đoạn khi lưu: <?= e(garden_stage_label($currentPlan['stage_override'] ?: $currentStage)) ?></div><?php endif; ?>
    </article>

    <article class="garden-insight garden-insight--history"><span class="insight-icon">↗</span><span class="eyebrow">HỌC TỪ VỤ TRƯỚC</span><h3><?= count($sameVarietyHistory) ? 'Dữ liệu cùng giống của bạn' : 'Bắt đầu tạo dữ liệu cá nhân' ?></h3>
      <?php if ($sameVarietyHistory): ?><p><?= count($sameVarietyHistory) ?> vụ <?= e($currentPlan['variety_name']) ?> <?= $historyUsesSameContext ? 'cùng vùng và cách trồng' : 'đã hoàn thành' ?><?php if ($averageHarvestDays !== null): ?>; thu hoạch đầu trung bình vào ngày thứ <strong><?= (int)$averageHarvestDays ?></strong> từ khi gieo<?php endif; ?><?php if ($averageYield !== null): ?>; sản lượng trung bình <strong><?= number_format($averageYield, 1, ',', '.') ?> kg/vụ</strong><?php endif; ?>.</p><p class="small text-muted">Đây là số liệu từ nhật ký của bạn, dùng để so sánh chứ không đảm bảo kết quả vụ hiện tại.</p><?php else: ?><p>Khi lưu ngày thu đầu tiên và sản lượng ở cuối vụ, hệ thống sẽ so sánh mùa vụ, giống và cách trồng để gợi ý lịch gần với vườn của bạn hơn.</p><?php endif; ?>
      <div class="insight-meta">Đang dùng <?= e(garden_region_label($currentPlan['broad_region'])) ?> · <?= e(garden_method_label($currentPlan['growing_method'])) ?></div>
    </article>
  </div>

  <div class="garden-content-grid">
    <section class="garden-timeline-panel" aria-labelledby="timeline-title">
      <div class="garden-section-heading"><div><span class="eyebrow">MỐC THEO NGÀY GIEO</span><h2 id="timeline-title">Việc cần theo dõi</h2></div><span class="garden-day-badge">Ngày thứ <?= (int)$planDays ?></span></div>
      <ol class="garden-timeline<?= $isHistoryView ? ' garden-timeline--history' : '' ?>">
        <?php foreach ($timeline as $item): $date = (new DateTimeImmutable($currentPlan['sow_date']))->modify('+' . (int)$item['day'] . ' days');
            $done = in_array($item['key'], $completedTasks, true); ?>
          <li class="<?= $done ? 'is-done' : '' ?>"><div class="garden-task-date"><?= e($date->format('d/m/Y')) ?><small>Ngày thứ <?= (int)$item['day'] ?></small></div><div class="garden-task-copy"><h3><?= e($item['title']) ?></h3><p><?= e($item['note']) ?></p><?php if ($item['key'] === 'first-harvest' && $currentPlan['source_url']): ?><p class="source-links"><a href="<?= e($currentPlan['source_url']) ?>" target="_blank" rel="noopener noreferrer">Nguồn tham khảo</a><?php if ($currentPlan['secondary_source_url']): ?><a href="<?= e($currentPlan['secondary_source_url']) ?>" target="_blank" rel="noopener noreferrer">Nguồn bổ sung</a><?php endif; ?></p><?php endif; ?></div><?php if (!$isHistoryView): ?><form method="post" class="garden-task-toggle"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_task"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><input type="hidden" name="task_key" value="<?= e($item['key']) ?>"><input type="hidden" name="completed" value="<?= $done ? '0' : '1' ?>"><button class="task-state" aria-label="<?= $done ? 'Bỏ đánh dấu' : 'Đánh dấu hoàn thành' ?>: <?= e($item['title']) ?>" title="<?= $done ? 'Bỏ đánh dấu' : 'Đánh dấu hoàn thành' ?>"><?= $done ? '✓' : '○' ?></button></form><?php else: ?><span class="garden-task-record" aria-label="<?= $done ? 'Đã hoàn thành' : 'Chưa ghi nhận' ?>" title="<?= $done ? 'Đã hoàn thành' : 'Chưa ghi nhận' ?>"><?= $done ? '✓' : '—' ?></span><?php endif; ?></li>
        <?php endforeach; ?>
      </ol>
      <p class="calendar-note small text-muted"><span>i</span> Mốc chăm sóc và ngày thu hoạch là ước tính. Hãy điều chỉnh theo tình trạng cây, thời tiết và hướng dẫn địa phương.</p>
    </section>

    <aside class="garden-smart-panel">
      <section class="garden-smart-card">
        <span class="eyebrow">GỢI Ý TỪ THƯ VIỆN</span><h2>Bài viết theo giai đoạn</h2>
        <?php if ($stagePosts): ?><ul class="smart-link-list"><?php foreach ($stagePosts as $post): ?><li><a href="<?= url('public/post.php?slug='.rawurlencode($post['slug'])) ?>"><?= e($post['title']) ?><span>↗</span></a></li><?php endforeach; ?></ul><?php else: ?><p class="small text-muted">Chưa có bài viết đã xuất bản cho giai đoạn này. Có thể xem <a href="<?= url('public/posts.php') ?>">toàn bộ cẩm nang</a>.</p><?php endif; ?>
      </section>
      <section class="garden-smart-card">
        <span class="eyebrow">THEO DÕI SÂU BỆNH</span><h2>Ưu tiên quan sát ở giai đoạn này</h2>
        <?php if ($watchPests): ?><ul class="watch-list"><?php foreach ($watchPests as $pest): ?><li><a href="<?= url('public/pest.php?slug='.rawurlencode($pest['slug'])) ?>"><?= e($pest['name']) ?></a><p><?= e(excerpt($pest['prevention'] ?: $pest['description'], 120)) ?></p></li><?php endforeach; ?></ul><?php else: ?><p class="small text-muted">Chưa có hồ sơ phù hợp. Có thể <a href="<?= url('public/pests.php') ?>">mở bảng hỏi triệu chứng</a>.</p><?php endif; ?>
        <a class="text-link" href="<?= url('public/pests.php?variety='.rawurlencode($currentPlan['variety_code']).'&stage='.rawurlencode($currentStage)) ?>">Đối chiếu triệu chứng <b>→</b></a>
      </section>
    </aside>
  </div>

  <section class="garden-monitoring" id="monitoring" aria-labelledby="monitoring-title">
    <div class="garden-section-heading"><div><span class="eyebrow">NHẬT KÝ QUAN SÁT</span><h2 id="monitoring-title">Theo dõi sâu hại hoặc bệnh</h2><p>Ghi dấu hiệu nhìn thấy và mức độ để xem lại trong vụ này.</p></div></div>
    <div class="monitoring-grid">
      <?php if ($isHistoryView): ?><p class="garden-history-readonly-note">Đây là nhật ký đã lưu; bạn có thể xem lại các ghi nhận bên dưới.</p><?php elseif ($currentPlan['sow_date'] <= $today): ?>
      <form method="post" class="monitoring-form"><?= csrf_field() ?><input type="hidden" name="action" value="add_observation"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>">
        <div class="mb-3"><label class="form-label" for="observation-pest">Hồ sơ gần giống (không bắt buộc)</label><select class="form-select" id="observation-pest" name="pest_id"><option value="0">Chưa rõ / không có trong danh sách</option><?php foreach ($pestChoices as $choice): ?><option value="<?= (int)$choice['id'] ?>"><?= e(pest_type_label($choice['type'])) ?> · <?= e($choice['name']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-3"><div class="col"><label class="form-label" for="observation-severity">Mức độ</label><select class="form-select" id="observation-severity" name="severity"><option value="low">Nhẹ</option><option value="medium">Vừa</option><option value="high">Nặng</option></select></div><div class="col"><label class="form-label" for="observation-date">Ngày thấy dấu hiệu</label><div class="date-entry"><input class="form-control date-entry__text" type="text" id="observation-date" name="observed_at" value="<?= e(garden_date_display($today)) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" pattern="(?:\d{1,2}[/.]\d{1,2}[/.]\d{4}|\d{4}-\d{2}-\d{2})" data-date-entry data-min-date="<?= e($currentPlan['sow_date']) ?>" data-max-date="<?= e($today) ?>" required><span class="date-entry__picker"><span aria-hidden="true">▦</span><input type="date" data-date-picker aria-label="Chọn ngày ghi nhận từ lịch" min="<?= e($currentPlan['sow_date']) ?>" max="<?= e($today) ?>" value="<?= e($today) ?>"></span></div></div></div>
        <div class="mb-3"><label class="form-label" for="observation-text">Mô tả dấu hiệu</label><textarea class="form-control" id="observation-text" name="observation" rows="3" maxlength="2000" placeholder="Ví dụ: đốm nâu ở lá già, xuất hiện sau mưa..." required></textarea></div>
        <button class="btn-forest" type="submit">Lưu ghi nhận <b>＋</b></button>
      </form>
      <?php else: ?><p class="garden-future-plan-note">Nhật ký quan sát sẽ mở từ ngày gieo, <?= e(fmt_date($currentPlan['sow_date'])) ?>.</p><?php endif; ?>
      <div class="observation-list">
        <?php if (!$observations): ?><p class="empty-state">Chưa có ghi nhận trong vụ này.</p><?php endif; ?>
        <?php foreach ($observations as $ob): ?><article class="observation-item"><div><strong><?= e($ob['pest_name'] ?: 'Dấu hiệu chưa xác định') ?></strong><span class="severity-pill severity-pill--<?= e($ob['severity']) ?>"><?= ['low' => 'Nhẹ','medium' => 'Vừa','high' => 'Nặng'][$ob['severity']] ?></span></div><p><?= e($ob['observation']) ?></p><small><?= e(fmt_date($ob['observed_at'])) ?><?= $ob['resolved_at'] ? ' · Đã đánh dấu xử lý' : ' · Đang theo dõi' ?></small><?php if (!$isHistoryView && !$ob['resolved_at']): ?><form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="resolve_observation"><input type="hidden" name="observation_id" value="<?= (int)$ob['id'] ?>"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><button class="btn btn-sm btn-outline-success">Đánh dấu đã xử lý</button></form><?php endif; ?></article><?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php if (!$isHistoryView): ?><section class="garden-finish-card">
    <div><span class="eyebrow">KHÉP LẠI MỘT VỤ</span><h2>Lưu kết quả vào lịch sử</h2><p><?= $currentPlan['sow_date'] <= $today ? 'Nhật ký hoàn tất giúp hệ thống tính mốc thu hoạch và sản lượng trung bình cho giống này.' : 'Biểu mẫu hoàn tất sẽ mở sau ngày gieo ' . e(fmt_date($currentPlan['sow_date'])) . '.' ?></p></div>
    <?php if ($currentPlan['sow_date'] <= $today): ?><form method="post" class="garden-finish-form"><?= csrf_field() ?><input type="hidden" name="action" value="complete_plan"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><div><label class="form-label" for="first-harvest-date">Ngày thu hoạch đầu</label><div class="date-entry"><input class="form-control date-entry__text" type="text" id="first-harvest-date" name="first_harvest_date" value="<?= e(garden_date_display($today)) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" pattern="(?:\d{1,2}[/.]\d{1,2}[/.]\d{4}|\d{4}-\d{2}-\d{2})" data-date-entry data-min-date="<?= e($currentPlan['sow_date']) ?>" data-max-date="<?= e($today) ?>" required><span class="date-entry__picker"><span aria-hidden="true">▦</span><input type="date" data-date-picker aria-label="Chọn ngày thu hoạch từ lịch" min="<?= e($currentPlan['sow_date']) ?>" max="<?= e($today) ?>" value="<?= e($today) ?>"></span></div></div><div><label class="form-label" for="yield-kg">Sản lượng (kg, tùy chọn)</label><input class="form-control" type="number" id="yield-kg" name="yield_kg" min="0" step="0.1"></div><button class="btn-forest" type="submit">Hoàn tất và lưu vụ <b>✓</b></button></form><?php endif; ?>
  </section>
  <div class="garden-plan-actions">
    <form method="post" class="archive-plan-form" data-confirm="Chuyển vụ này sang lưu trữ?"><?= csrf_field() ?><input type="hidden" name="action" value="archive_plan"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><button class="btn btn-sm btn-outline-secondary">Lưu trữ vụ này</button></form>
    <form method="post" class="archive-plan-form" data-confirm="Xóa vụ canh tác này? Nhật ký quan sát và tiến độ của vụ cũng sẽ bị xóa. Thao tác này không thể hoàn tác."><?= csrf_field() ?><input type="hidden" name="action" value="delete_plan"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><button class="btn btn-sm btn-outline-danger">Xóa vụ này</button></form>
  </div><?php else: ?>
  <div class="garden-plan-actions">
    <form method="post" class="archive-plan-form" data-confirm="Xóa vụ đã lưu này? Nhật ký quan sát và tiến độ của vụ cũng sẽ bị xóa. Thao tác này không thể hoàn tác."><?= csrf_field() ?><input type="hidden" name="action" value="delete_plan"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><button class="btn btn-sm btn-outline-danger">Xóa vụ khỏi lịch sử</button></form>
  </div><?php endif; ?>
</section>
<?php else: ?>
<section class="garden-empty"><span>🍅</span><h2>Chưa có vụ nào đang theo dõi</h2><p>Tạo vụ đầu tiên ở phía trên. Vụ đã hoàn tất sẽ được lưu riêng làm lịch sử cá nhân.</p></section>
<?php endif; ?>

<section class="garden-history" aria-labelledby="history-title">
  <div class="section-heading"><div><span class="eyebrow">NHẬT KÝ CÁC VỤ</span><h2 id="history-title">Lịch sử canh tác</h2></div></div>
  <?php if ($historyPlans): ?><div class="table-responsive"><table class="table garden-history-table"><thead><tr><th>Luống / chậu</th><th>Giống</th><th>Ngày gieo</th><th>Ngày thu đầu</th><th>Sản lượng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody><?php foreach ($historyPlans as $past): ?><tr><td><?= e($past['title']) ?></td><td><?= e($past['variety_name']) ?></td><td><?= e(fmt_date($past['sow_date'])) ?></td><td><?= e(fmt_date($past['first_harvest_date'])) ?></td><td><?= $past['yield_kg'] !== null ? e(number_format((float)$past['yield_kg'], 1, ',', '.').' kg') : '—' ?></td><td><?= $past['status'] === 'completed' ? 'Hoàn thành' : 'Lưu trữ' ?></td><td><a class="garden-history-view" href="<?= e(url('public/calendar.php?plan='.(int)$past['id'].'#plan-review')) ?>">Xem lại</a></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="empty-state">Vụ đã lưu sẽ xuất hiện ở đây và được dùng để tạo gợi ý cá nhân.</p><?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
