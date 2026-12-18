<?php
require_once __DIR__ . '/../includes/functions_public.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/garden_ui.php';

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
$stageOverrideColumn = q("SHOW COLUMNS FROM garden_plans LIKE 'stage_override'")->fetch();
if ($stageOverrideColumn && strpos($stageOverrideColumn['Type'], "'soil_prep'") === false) {
    q("ALTER TABLE garden_plans MODIFY stage_override ENUM('soil_prep','nursery','vegetative','flowering','fruiting','harvest') NULL");
}
$userId = (int)$user['id'];
$page_title = 'Khu vườn của tôi';
$active = 'calendar';
$error = '';
$validRegions = ['north', 'central', 'south', 'highlands', 'unspecified'];
$validMethods = ['field', 'greenhouse', 'pot'];
$validStages = ['soil_prep', 'nursery', 'vegetative', 'flowering', 'fruiting', 'harvest'];
$taskTemplates = [
    ['key' => 'soil-prep', 'day' => -14, 'title' => 'Chuẩn bị đất và luống trồng', 'note' => 'Dọn tàn dư vụ trước, làm đất tơi và thoát nước; bổ sung vật liệu hữu cơ đã hoai mục hoặc giá thể sạch phù hợp.'],
    ['key' => 'soil-check', 'day' => -3, 'title' => 'Kiểm tra đất hoặc giá thể', 'note' => 'Kiểm tra khả năng thoát nước và độ ẩm trước khi gieo; không để đất sũng nước.'],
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
    $labels = ['soil_prep' => 'Chuẩn bị đất', 'nursery' => 'Ươm cây con', 'vegetative' => 'Sinh trưởng thân lá', 'flowering' => 'Ra hoa', 'fruiting' => 'Đậu quả', 'harvest' => 'Thu hoạch'];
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
    $returnPhase = $_POST['phase'] ?? '';
    $phaseReturn = in_array($returnPhase, $validStages, true) ? '&phase=' . $returnPhase . '#phase-' . $returnPhase : '';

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
        } elseif (($firstObs=q('SELECT MIN(observed_at) FROM garden_observations WHERE plan_id=?',[$planId])->fetchColumn()) && $sowDate>$firstObs || (gp_ready() && ($firstLog=q('SELECT MIN(entry_date) FROM garden_journal WHERE plan_id=?',[$planId])->fetchColumn()) && $sowDate>$firstLog) || (gp_ready() && ($firstTask=q('SELECT MIN(due_date) FROM garden_custom_tasks WHERE plan_id=?',[$planId])->fetchColumn()) && $sowDate>$firstTask)) {
            $error = 'Ngày gieo không được sau ngày ghi nhận hoặc công việc đã lưu.';
        } elseif (!$variety) {
            $error = 'Hãy chọn một trong năm nhóm giống được hỗ trợ.';
        } elseif (!in_array($region, $validRegions, true) || !in_array($method, $validMethods, true)) {
            $error = 'Vùng trồng hoặc phương thức trồng chưa hợp lệ.';
        } else {
            q(
                'UPDATE garden_plans SET title=?, sow_date=?, variety_id=?, broad_region=?, growing_method=? WHERE id=? AND user_id=?',
                [$title, $sowDate, $varietyId, $region, $method, $planId, $userId]
            );
            if (gp_ready() && ($plan['sow_date'] !== $sowDate || (int)$plan['variety_id'] !== $varietyId)) { q('DELETE FROM garden_schedule_adjustments WHERE plan_id=?',[$planId]); q('DELETE FROM garden_completed_schedule WHERE plan_id=?',[$planId]); q('UPDATE garden_plans SET stage_override=NULL WHERE id=? AND user_id=?',[$planId,$userId]); }
            flash('success', 'Đã cập nhật thông tin vụ canh tác.');
            redirect('public/calendar.php?plan=' . $planId);
        }
    } elseif ($action === 'toggle_task') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $taskKey = $_POST['task_key'] ?? '';
        $allowedKeys = array_merge(array_column($taskTemplates, 'key'), ['first-harvest', 'harvest-review']);
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && $plan['status'] === 'active' && in_array($taskKey, $allowedKeys, true)) {
            gp_mark_task(gp_owned($planId,$userId),$taskKey,($_POST['completed']??'')==='1');
            redirect('public/calendar.php?plan=' . $planId . $phaseReturn);
        }
        $error = 'Không tìm thấy công việc hoặc vụ canh tác.';
    } elseif ($action === 'set_stage') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $stage = $_POST['stage_override'] ?? '';
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && $plan['status'] === 'active' && ($stage === '' || in_array($stage, $validStages, true))) {
            q('UPDATE garden_plans SET stage_override = ? WHERE id = ? AND user_id = ?', [$stage !== '' ? $stage : null, $planId, $userId]);
            if (gp_ready()) q('DELETE FROM garden_schedule_adjustments WHERE plan_id=?',[$planId]);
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
        $observationStart = $plan ? ($returnPhase === 'soil_prep' ? gp_day($plan['sow_date'], -14) : $plan['sow_date']) : '';
        $observationEnd = $plan && $returnPhase === 'soil_prep' ? gp_day($plan['sow_date'], -1) : date('Y-m-d');
        if (!$plan || $plan['status'] !== 'active' || !$pestValid) {
            $error = 'Không tìm thấy vụ hoặc hồ sơ sâu bệnh.';
        } elseif (!in_array($severity, ['low','medium','high'], true)) {
            $error = 'Mức độ theo dõi chưa hợp lệ.';
        } elseif ($observation === '' || mb_strlen($observation, 'UTF-8') > 2000) {
            $error = 'Mô tả cần có từ 1 đến 2.000 ký tự.';
        } elseif (!garden_date_is_valid($observedAt) || $observedAt < $observationStart || $observedAt > $observationEnd || $observedAt > date('Y-m-d')) {
            $error = 'Ngày ghi nhận không hợp lệ với giai đoạn hoặc ngày gieo.';
        } else {
            q(
                'INSERT INTO garden_observations (plan_id, user_id, pest_id, severity, observation, observed_at) VALUES (?,?,?,?,?,?)',
                [$planId, $userId, $pestId ?: null, $severity, $observation, $observedAt]
            );
            flash('success', 'Đã lưu ghi nhận theo dõi.');
            redirect('public/calendar.php?plan=' . $planId . $phaseReturn);
        }
    } elseif ($action === 'resolve_observation') {
        $observationId = (int)($_POST['observation_id'] ?? 0);
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = garden_owned_plan($planId, $userId);
        if ($plan && $plan['status'] === 'active') {
            q('UPDATE garden_observations SET resolved_at=CURDATE() WHERE id=? AND plan_id=? AND user_id=? AND resolved_at IS NULL', [$observationId, $planId, $userId]);
        }
        redirect('public/calendar.php?plan=' . $planId . $phaseReturn);
    }
}

$varieties = q('SELECT * FROM tomato_varieties ORDER BY sort_order, id')->fetchAll();
$allPlans = q('SELECT gp.*, v.name AS variety_name, v.code AS variety_code, v.group_label,
                      v.harvest_min_days_after_transplant, v.harvest_max_days_after_transplant, v.evidence_note, v.source_url, v.secondary_source_url
               FROM garden_plans gp JOIN tomato_varieties v ON v.id=gp.variety_id
               WHERE gp.user_id=? ORDER BY gp.created_at DESC, gp.id DESC', [$userId])->fetchAll();
$activePlans = array_values(array_filter($allPlans, fn ($p) => $p['status'] === 'active'));
$historyPlans = array_values(array_filter($allPlans, fn ($p) => in_array($p['status'], ['completed','archived'], true)));
$selectedId = (int)($_GET['plan'] ?? $_POST['plan_id'] ?? 0);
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
$completedTasks = [];
$planDays = 0;
$timeline = [];
$sameVarietyHistory = [];
$historyUsesSameContext = false;
$averageHarvestDays = null;
$averageYield = null;
$observations = [];
if ($currentPlan) {
    $planDays = garden_days_since($currentPlan['sow_date'], $planReferenceDate);
    $harvestStartDay = gp_base_starts($currentPlan)['harvest'];
    $currentStage = gp_stage($currentPlan,$planReferenceDate);
    $stageAdviceByStage = [
        'soil_prep' => 'Dọn tàn dư vụ trước, làm đất tơi và bảo đảm thoát nước. Dùng phân hữu cơ đã hoai mục hoặc giá thể sạch; kiểm tra độ ẩm trước khi gieo.',
        'nursery' => 'Ưu tiên cây con khỏe, giá thể thoát nước và vệ sinh khay ươm. Mốc chuyển trồng là ước tính; hãy dựa vào lá thật và sức cây.',
        'vegetative' => 'Theo dõi sinh trưởng thân lá, buộc đỡ khi cần và giữ độ ẩm ổn định. Kiểm tra mặt dưới lá định kỳ.',
        'flowering' => 'Theo dõi hoa, côn trùng và biến động ẩm; tránh để cây khô hạn rồi tưới dồn.',
        'fruiting' => 'Theo dõi quả non và giữ nước ổn định; kiểm tra sâu đục quả, nứt quả và dấu hiệu thối.',
        'harvest' => 'Hái theo độ chín phù hợp mục đích sử dụng, ghi ngày bắt đầu thu và sản lượng để so sánh vụ sau.',
    ];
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

    $watchSlugsByStage = [
        'soil_prep' => ['sau-xam','au-trung-bo-re-bo-dua','tuyen-trung-sung-re','benh-thoi-goc-moc-trang'],
        'nursery' => ['sau-xam','au-trung-bo-re-bo-dua','benh-thoi-goc-moc-trang'],
        'vegetative' => ['benh-suong-mai-som','benh-suong-mai-muon','bo-phan-trang','bo-nhay'],
        'flowering' => ['bo-tri','rep-moi','rung-hoa-sinh-ly'],
        'fruiting' => ['sau-duc-qua-ca-chua','thoi-dit-qua','nut-qua-xuyen-tam'],
        'harvest' => ['sau-duc-qua-ca-chua','thoi-dit-qua','nut-qua-xuyen-tam'],
    ];
    $phaseStarts = gp_base_starts($currentPlan);
    $phaseSlugs = ['soil_prep' => 'chuan-bi-dat', 'nursery' => 'gieo-uom', 'vegetative' => 'sinh-truong', 'flowering' => 'ra-hoa-dau-qua', 'fruiting' => 'ra-hoa-dau-qua', 'harvest' => 'thu-hoach'];
    $phaseData = [];
    $postsBySlug = [];
    $pestsBySlugs = [];
    foreach ($phaseStarts as $phase => $startDay) {
        $slug = $phaseSlugs[$phase];
        if (!isset($postsBySlug[$slug])) {
            $stageRow = q('SELECT id FROM growth_stages WHERE slug=?', [$slug])->fetch();
            $postsBySlug[$slug] = $stageRow ? q("SELECT id,title,slug,summary FROM posts WHERE status='published' AND growth_stage_id=? ORDER BY created_at DESC LIMIT 3", [(int)$stageRow['id']])->fetchAll() : [];
        }
        $watchSlugs = $watchSlugsByStage[$phase];
        $watchKey = implode(',', $watchSlugs);
        if (!isset($pestsBySlugs[$watchKey])) {
            $marks = implode(',', array_fill(0, count($watchSlugs), '?'));
            $pestsBySlugs[$watchKey] = q("SELECT id,name,slug,type,prevention,description FROM pests WHERE slug IN ($marks) ORDER BY FIELD(slug,$marks)", array_merge($watchSlugs, $watchSlugs))->fetchAll();
        }
        $phaseData[$phase] = ['start' => $startDay, 'posts' => $postsBySlug[$slug], 'pests' => $pestsBySlugs[$watchKey], 'tasks' => [], 'observations' => []];
    }
    // Giai đoạn theo lịch dự kiến, độc lập với giai đoạn người dùng quan sát.
    $phaseForDay = static function ($day) use ($phaseStarts) {
        $result = array_key_first($phaseStarts);
        foreach ($phaseStarts as $phase => $start) {
            if ($day >= $start) $result = $phase;
        }
        return $result;
    };
    $completedTasks = q('SELECT task_key FROM garden_plan_tasks WHERE plan_id=?', [(int)$currentPlan['id']])->fetchAll(PDO::FETCH_COLUMN);

    $timeline = $taskTemplates;
    $timeline[] = ['key' => 'first-harvest', 'day' => $harvestStartDay, 'title' => 'Bắt đầu cửa sổ thu hoạch ước tính', 'note' => 'Dự kiến trong khoảng ngày thứ ' . $harvestStartDay . ' đến ngày thứ ' . (25 + (int)$currentPlan['harvest_max_days_after_transplant']) . ' từ gieo. ' . $currentPlan['evidence_note']];
    $timeline[] = ['key' => 'harvest-review', 'day' => 25 + (int)$currentPlan['harvest_max_days_after_transplant'], 'title' => 'Đối chiếu giai đoạn thu hoạch', 'note' => 'Nếu cây chưa chín, hãy tiếp tục quan sát thực tế và ghi nhận lại; thời gian thay đổi theo điều kiện trồng.'];
    usort($timeline, fn ($a, $b) => $a['day'] <=> $b['day']);

    $gpAdjustment = gp_adjustment($currentPlan['id']);
    $gpSnapshots = gp_snapshots($currentPlan['id']);
    $gpCustomItems = gp_custom($currentPlan['id']);
    $gpJournalItems = gp_journal($currentPlan['id']);
    foreach ($timeline as $task) {
        $phaseData[$phaseForDay($task['day'])]['tasks'][] = $task;
    }
    $observations = q(
        'SELECT go.*, p.name AS pest_name, p.slug AS pest_slug, p.type AS pest_type
                       FROM garden_observations go LEFT JOIN pests p ON p.id=go.pest_id
                       WHERE go.plan_id=? AND go.user_id=? ORDER BY (go.resolved_at IS NULL) DESC, go.observed_at DESC, go.id DESC',
        [(int)$currentPlan['id'], $userId]
    )->fetchAll();
    foreach ($observations as $observation) {
        $phaseData[$phaseForDay(garden_days_since($currentPlan['sow_date'], $observation['observed_at']))]['observations'][] = $observation;
    }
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

<details class="garden-new-plan mb-4" aria-labelledby="new-plan-title" <?= (!$allPlans || ($error !== '' && ($_POST['action'] ?? '') === 'create_plan')) ? 'open' : '' ?>>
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
  <?php if($isHistoryView&&gp_ready()): ?><details class="garden-edit-details"><summary>Album hành trình của vụ (<?= count(array_filter($gpJournalItems,fn($j)=>$j['has_photo'])) ?> ảnh)</summary><div class="gp-album"><?php foreach(array_reverse($gpJournalItems) as $j): if(!$j['has_photo'])continue; ?><figure><a href="<?= e(url('public/garden_photo.php?id='.$j['id'])) ?>"><img loading="lazy" src="<?= e(url('public/garden_photo.php?id='.$j['id'])) ?>" alt="Ảnh cây ngày <?= e(fmt_date($j['entry_date'])) ?>"></a><figcaption><?= e(fmt_date($j['entry_date'])) ?> · <?= e(excerpt($j['note'],80)) ?></figcaption></figure><?php endforeach; ?></div><?php if(!array_filter($gpJournalItems,fn($j)=>$j['has_photo'])): ?><p class="gp-muted">Chưa có ảnh trong nhật ký.</p><?php endif; ?></details><?php endif; ?>
  <?php if (!$isHistoryView): ?>
    <details class="garden-edit-details" <?= $error !== '' && ($_POST['action'] ?? '') === 'update_plan' ? 'open' : '' ?>><summary>Chỉnh sửa thông tin vụ</summary><form method="post" class="row g-2 align-items-end"><?= csrf_field() ?><input type="hidden" name="action" value="update_plan"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><div class="col-md-3"><label class="form-label" for="edit-plan-title">Tên luống / chậu</label><input class="form-control" id="edit-plan-title" name="title" maxlength="100" value="<?= e($currentPlan['title']) ?>" required></div><div class="col-md-3"><label class="form-label" for="edit-plan-variety">Nhóm giống</label><select class="form-select" id="edit-plan-variety" name="variety_id"><?php foreach ($varieties as $v): ?><option value="<?= (int)$v['id'] ?>" <?= (int)$currentPlan['variety_id'] === (int)$v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><label class="form-label" for="edit-plan-date">Ngày gieo</label><div class="date-entry"><input class="form-control date-entry__text" type="text" id="edit-plan-date" name="sow_date" value="<?= e(garden_date_display($currentPlan['sow_date'])) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" pattern="(?:\d{1,2}[/.]\d{1,2}[/.]\d{4}|\d{4}-\d{2}-\d{2})" data-date-entry required><span class="date-entry__picker"><span aria-hidden="true">▦</span><input type="date" data-date-picker aria-label="Chọn ngày gieo từ lịch" value="<?= e($currentPlan['sow_date']) ?>"></span></div></div><div class="col-md-2"><label class="form-label" for="edit-plan-region">Vùng</label><select class="form-select" id="edit-plan-region" name="broad_region"><?php foreach (['north' => 'Miền Bắc','central' => 'Miền Trung','south' => 'Miền Nam','highlands' => 'Tây Nguyên','unspecified' => 'Chưa chọn'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $currentPlan['broad_region'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><label class="form-label" for="edit-plan-method">Cách trồng</label><select class="form-select" id="edit-plan-method" name="growing_method"><?php foreach (['field' => 'Ngoài trời','greenhouse' => 'Nhà màng','pot' => 'Chậu'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $currentPlan['growing_method'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><div class="col-12"><button class="btn btn-sm btn-outline-success">Lưu thay đổi</button></div></form></details>
  <?php else: ?>
    <div class="garden-history-details"><span>Ngày gieo: <strong><?= e(fmt_date($currentPlan['sow_date'])) ?></strong></span><?php if ($currentPlan['first_harvest_date']): ?><span>Thu hoạch đầu: <strong><?= e(fmt_date($currentPlan['first_harvest_date'])) ?></strong></span><?php endif; ?><?php if ($currentPlan['yield_kg'] !== null): ?><span>Sản lượng: <strong><?= e(number_format((float)$currentPlan['yield_kg'], 1, ',', '.')) ?> kg</strong></span><?php endif; ?></div>
  <?php endif; ?>

  <?php if(!gp_ready()):gp_migration_notice();else: ?>
    <div class="gp-actions my-3"><a class="btn btn-outline-success" href="<?= e(url('public/garden.php')) ?>">Hồ sơ & thống kê</a><a class="btn btn-outline-success" href="<?= e(url('public/quick_record.php')) ?>">Ghi nhận nhanh</a></div>
    <?php if(!$isHistoryView): ?><details class="garden-edit-details"><summary>Số cây trong vụ</summary><?= gp_form('plant_count',$currentPlan['id']) ?><label>Số cây <input class="form-control" type="number" min="1" max="1000000" name="plant_count" required value="<?= (int)(q('SELECT plant_count FROM garden_plan_details WHERE plan_id=?',[$currentPlan['id']])->fetchColumn()?:1) ?>"></label><button class="btn btn-outline-success mt-2">Lưu số cây</button></form></details><?php endif; ?>
  <?php endif; ?>
  <?php
    $requestedPhase = $_POST['phase'] ?? $_GET['phase'] ?? '';
    if (!in_array($requestedPhase, $validStages, true)) $requestedPhase = '';
    $openPhase = ($error !== '' && ($_POST['action'] ?? '') === 'set_stage') ? $currentStage : ($requestedPhase ?: $currentStage);
    $phaseKeys = array_keys($phaseData);
    $hasStarted = $currentPlan['sow_date'] <= $today;
  ?>
  <section class="garden-timeline-panel garden-phase-panel" aria-labelledby="timeline-title">
    <div class="garden-section-heading">
      <div><span class="eyebrow">MỐC THEO NGÀY GIEO</span><h2 id="timeline-title">Hành trình canh tác</h2><p>Ngày gieo: <?= e(fmt_date($currentPlan['sow_date'])) ?> · Chọn giai đoạn để xem công việc, hướng dẫn và nhật ký.</p></div>
      <span class="garden-day-badge"><?= !$hasStarted ? 'Chưa đến ngày gieo' : 'Ngày thứ ' . (int)$planDays ?></span>
    </div>
    <?php require __DIR__.'/../includes/garden_calendar_views.php'; ?>
    <div data-gp-panel="timeline">
    <nav class="garden-phase-nav" aria-label="Các giai đoạn canh tác">
      <?php foreach ($phaseData as $phase => $phaseInfo): ?>
        <a href="#phase-<?= e($phase) ?>" class="garden-phase-nav__item<?= $phase === $currentStage ? ' is-current' : '' ?>" <?= $phase === $currentStage ? 'aria-current="step"' : '' ?>>
          <span class="gp-phase-icon" aria-hidden="true"><?= gp_icons()[$phase] ?></span>
          <strong><?= e(garden_stage_label($phase)) ?></strong><small><?= (int)$phaseInfo['start'] < 0 ? 'Trước ngày gieo' : 'Ngày ' . (int)$phaseInfo['start'] . ($phase === 'harvest' ? '+' : '–' . ((int)$phaseData[$phaseKeys[array_search($phase, $phaseKeys, true) + 1]]['start'] - 1)) ?></small>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="garden-phase-list">
    <?php foreach ($phaseData as $phase => $phaseInfo):
      $phaseIndex = array_search($phase, $phaseKeys, true);
      $nextPhase = $phaseKeys[$phaseIndex + 1] ?? null;
      $endDay = $nextPhase ? $phaseData[$nextPhase]['start'] - 1 : null;
      $phaseStartDate = gp_day($currentPlan['sow_date'], $phaseInfo['start']);
      $phaseEndDate = $endDay !== null ? gp_day($currentPlan['sow_date'], $endDay) : null;
      $phaseObservationMax = $phaseEndDate ? min($today, $phaseEndDate) : $today;
      $phaseDone = count(array_intersect($completedTasks, array_column($phaseInfo['tasks'], 'key')));
      $isCurrentPhase = $phase === $currentStage;
    ?>
      <details id="phase-<?= e($phase) ?>" name="garden-phase-group" class="garden-phase<?= $isCurrentPhase ? ' is-current' : '' ?>" <?= $phase === $openPhase ? 'open' : '' ?>>
        <summary class="garden-phase__summary">
          <span class="garden-phase__number"><?= sprintf('%02d', $phaseIndex + 1) ?></span>
          <span class="garden-phase__heading"><strong><?= e(garden_stage_label($phase)) ?></strong><small><?= e(garden_date_display($phaseStartDate)) ?><?= $phaseEndDate ? ' – ' . e(garden_date_display($phaseEndDate)) : ' trở đi' ?></small></span>
          <span class="garden-phase__meta"><?php if ($isCurrentPhase): ?><span class="garden-phase__current"><?= $isHistoryView ? 'Khi lưu vụ' : (!$hasStarted ? 'Giai đoạn đầu' : ($currentPlan['stage_override'] ? 'Đang quan sát' : 'Hiện tại (ước tính)')) ?></span><?php endif; ?><span><?= $phaseDone ?>/<?= count($phaseInfo['tasks']) ?> mốc · <?= count($phaseInfo['observations']) ?> ghi nhận</span></span>
          <span class="garden-phase__chevron" aria-hidden="true">⌄</span>
        </summary>
        <div class="garden-phase__body">
          <div class="garden-phase-advice"><strong>Hướng dẫn chăm sóc</strong><p><?= e($stageAdviceByStage[$phase]) ?></p>
            <?php if ($isCurrentPhase): ?><p class="garden-context-advice"><?= e($contextAdvice) ?></p>
              <?php if ($currentPlan['stage_override'] && $phaseForDay($planDays) !== $phase): ?><p class="garden-context-advice">Mốc theo lịch hiện tại: <a href="#phase-<?= e($phaseForDay($planDays)) ?>"><?= e(garden_stage_label($phaseForDay($planDays))) ?></a>. Nhật ký vẫn được xếp theo ngày ghi nhận.</p><?php endif; ?>
              <details class="garden-phase-tool" <?= $error !== '' && ($_POST['action'] ?? '') === 'set_stage' ? 'open' : '' ?>><summary><?= $isHistoryView ? 'Giai đoạn khi lưu' : 'Điều chỉnh giai đoạn theo quan sát' ?></summary>
                <?php if (!$isHistoryView): ?><form method="post" class="stage-override-form"><?= csrf_field() ?><input type="hidden" name="action" value="set_stage"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><label class="visually-hidden" for="stage-override">Chỉnh giai đoạn theo quan sát</label><select class="form-select form-select-sm" id="stage-override" name="stage_override"><option value="">Tự ước tính từ ngày gieo</option><?php foreach ($validStages as $s): ?><option value="<?= e($s) ?>" <?= $currentPlan['stage_override'] === $s ? 'selected' : '' ?>><?= e(garden_stage_label($s)) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-success mt-2">Cập nhật giai đoạn</button></form><?php else: ?><div class="insight-meta">Giai đoạn khi lưu: <?= e(garden_stage_label($currentPlan['stage_override'] ?: $currentStage)) ?></div><?php endif; ?>
              </details>
              <?php if(gp_ready()&&!$isHistoryView&&($phase==='soil_prep'?($phaseStartDate<=$today&&$today<$currentPlan['sow_date']):$hasStarted)): ?><details class="garden-phase-tool"><summary>Điều chỉnh lịch theo ngày quan sát</summary><div class="garden-phase-tool__body"><p class="gp-muted">Giữ nguyên mốc gốc và các việc đã hoàn thành. Bạn xác nhận trước khi áp dụng ngày dự kiến mới. Các mốc giai đoạn vẫn theo lịch gốc để phân nhóm nhật ký.</p><?php if($gpAdjustment): ?><p>Đang điều chỉnh <?= (int)$gpAdjustment['shift_days'] ?> ngày từ <?= e(gp_stages()[$gpAdjustment['stage']]) ?>.</p><?php endif; ?><form class="gp-schedule-form" data-gp-adjust data-sow="<?= e($currentPlan['sow_date']) ?>" data-starts="<?= e(json_encode($phaseStarts)) ?>" method="post" action="<?= e(url('public/garden_action.php')) ?>"><?= csrf_field().gp_hidden('action','adjust_schedule').gp_hidden('plan_id',$currentPlan['id']) ?><div class="gp-fields"><label>Giai đoạn vừa quan sát<select class="form-select" name="stage"><?php foreach(gp_stages() as $k=>$v): ?><option value="<?= e($k) ?>" <?= $k===$currentStage?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label><label>Ngày bắt đầu giai đoạn<input type="date" class="form-control" name="observed_date" min="<?= e($phase==='soil_prep'?gp_day($currentPlan['sow_date'],-14):$currentPlan['sow_date']) ?>" max="<?= e($phase==='soil_prep'?min($today,gp_day($currentPlan['sow_date'],-1)):$today) ?>" value="<?= e($gpAdjustment['observed_date']??$today) ?>" required></label></div><p class="gp-muted mt-2" data-shift-preview></p><button class="btn btn-success" data-gp-confirm="Áp dụng lịch dự kiến điều chỉnh?">Xác nhận điều chỉnh</button></form><?= gp_form('reset_schedule',$currentPlan['id'],$phase) ?><button class="btn btn-sm btn-outline-secondary mt-2">Khôi phục lịch gốc</button></form></div></details><?php endif; ?>
            <?php endif; ?>
          </div>
          <h3 class="garden-phase-subtitle">Công việc theo ngày</h3>
      <ol class="garden-timeline<?= $isHistoryView ? ' garden-timeline--history' : '' ?>">
        <?php foreach ($phaseInfo['tasks'] as $item): $adjustedDay=gp_task_day($item,$phaseStarts,$gpAdjustment,$completedTasks,$gpSnapshots); $date = new DateTimeImmutable(gp_day($currentPlan['sow_date'],$adjustedDay));
            $done = in_array($item['key'], $completedTasks, true); ?>
          <li class="<?= $done ? 'is-done' : '' ?>"><div class="garden-task-date"><?= e($date->format('d/m/Y')) ?><small><?= $adjustedDay < 0 ? 'Trước ngày gieo ' . abs($adjustedDay) . ' ngày' : 'Ngày thứ ' . $adjustedDay ?><?= $adjustedDay!==(int)$item['day']?' · Gốc: '.((int)$item['day']<0?'trước ngày gieo '.abs((int)$item['day']).' ngày':'ngày thứ '.(int)$item['day']):'' ?></small></div><div class="garden-task-copy"><h3><?= e($item['title']) ?></h3><p><?= e($item['note']) ?></p><?php if ($item['key'] === 'first-harvest' && $currentPlan['source_url']): ?><p class="source-links"><a href="<?= e($currentPlan['source_url']) ?>" target="_blank" rel="noopener noreferrer">Nguồn tham khảo</a><?php if ($currentPlan['secondary_source_url']): ?><a href="<?= e($currentPlan['secondary_source_url']) ?>" target="_blank" rel="noopener noreferrer">Nguồn bổ sung</a><?php endif; ?></p><?php endif; ?></div><?php if (!$isHistoryView): ?><form method="post" class="garden-task-toggle"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_task"><input type="hidden" name="phase" value="<?= e($phase) ?>"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><input type="hidden" name="task_key" value="<?= e($item['key']) ?>"><input type="hidden" name="completed" value="<?= $done ? '0' : '1' ?>"><button class="task-state" aria-label="<?= $done ? 'Bỏ đánh dấu' : 'Đánh dấu hoàn thành' ?>: <?= e($item['title']) ?>" title="<?= $done ? 'Bỏ đánh dấu' : 'Đánh dấu hoàn thành' ?>"><?= $done ? '✓' : '○' ?></button></form><?php else: ?><span class="garden-task-record" aria-label="<?= $done ? 'Đã hoàn thành' : 'Chưa ghi nhận' ?>" title="<?= $done ? 'Đã hoàn thành' : 'Chưa ghi nhận' ?>"><?= $done ? '✓' : '—' ?></span><?php endif; ?></li>
        <?php endforeach; ?>
      </ol>

          <div class="garden-phase-tools">
            <?php if(gp_ready())require __DIR__.'/../includes/garden_phase_extra.php'; ?>
            <details class="garden-phase-tool"><summary>Bài viết hướng dẫn <span><?= count($phaseInfo['posts']) ?> bài</span></summary><div class="garden-phase-tool__body">
        <?php if ($phaseInfo['posts']): ?><ul class="smart-link-list"><?php foreach ($phaseInfo['posts'] as $post): ?><li><a href="<?= url('public/post.php?slug='.rawurlencode($post['slug'])) ?>"><?= e($post['title']) ?><span>↗</span></a></li><?php endforeach; ?></ul><?php else: ?><p class="small text-muted">Chưa có bài viết đã xuất bản cho giai đoạn này. Có thể xem <a href="<?= url('public/posts.php') ?>">toàn bộ cẩm nang</a>.</p><?php endif; ?>
            </div></details>
            <details class="garden-phase-tool"><summary>Sâu bệnh cần quan sát <span><?= count($phaseInfo['pests']) ?> hồ sơ</span></summary><div class="garden-phase-tool__body">
        <?php if ($phaseInfo['pests']): ?><ul class="watch-list"><?php foreach ($phaseInfo['pests'] as $pest): ?><li><a href="<?= url('public/pest.php?slug='.rawurlencode($pest['slug'])) ?>"><?= e($pest['name']) ?></a><p><?= e(excerpt($pest['prevention'] ?: $pest['description'], 120)) ?></p></li><?php endforeach; ?></ul><?php else: ?><p class="small text-muted">Chưa có hồ sơ phù hợp. Có thể <a href="<?= url('public/pests.php') ?>">mở bảng hỏi triệu chứng</a>.</p><?php endif; ?>
        <a class="text-link" href="<?= url('public/pests.php?variety='.rawurlencode($currentPlan['variety_code']).'&stage='.rawurlencode($phase)) ?>">Đối chiếu triệu chứng <b>→</b></a>
            </div></details>
            <details class="garden-phase-tool" <?= ($requestedPhase === $phase && in_array($_POST['action'] ?? '', ['add_observation','resolve_observation'], true)) || (isset($_GET['phase']) && $requestedPhase === $phase && $phaseInfo['observations']) ? 'open' : '' ?>><summary>Nhật ký sâu bệnh <span><?= count($phaseInfo['observations']) ?> ghi nhận</span></summary><div class="garden-phase-tool__body">
              <p class="small text-muted">Ghi nhận được xếp theo ngày quan sát tính từ ngày gieo, không theo giai đoạn điều chỉnh thủ công.</p>
              <?php $canRecordPhase = !$isHistoryView && $phaseStartDate <= $today; ?>
              <?php if (!$isHistoryView && !$canRecordPhase): ?><p class="garden-future-plan-note">Nhật ký giai đoạn này mở từ <?= e(garden_date_display($phaseStartDate)) ?>.</p><?php endif; ?>
              <div class="<?= $canRecordPhase ? 'monitoring-grid garden-phase-monitoring' : 'garden-phase-monitoring' ?>">
              <?php if ($canRecordPhase): ?>
      <form method="post" class="monitoring-form"><?= csrf_field() ?><input type="hidden" name="action" value="add_observation"><input type="hidden" name="phase" value="<?= e($phase) ?>"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>">
        <div class="mb-3"><label class="form-label" for="observation-pest-<?= e($phase) ?>">Hồ sơ gần giống (không bắt buộc)</label><select class="form-select" id="observation-pest-<?= e($phase) ?>" name="pest_id"><option value="0">Chưa rõ / không có trong danh sách</option><?php foreach ($pestChoices as $choice): ?><option value="<?= (int)$choice['id'] ?>"><?= e(pest_type_label($choice['type'])) ?> · <?= e($choice['name']) ?></option><?php endforeach; ?></select></div>
        <div class="row g-2 mb-3"><div class="col"><label class="form-label" for="observation-severity-<?= e($phase) ?>">Mức độ</label><select class="form-select" id="observation-severity-<?= e($phase) ?>" name="severity"><option value="low">Nhẹ</option><option value="medium">Vừa</option><option value="high">Nặng</option></select></div><div class="col"><label class="form-label" for="observation-date-<?= e($phase) ?>">Ngày thấy dấu hiệu</label><div class="date-entry"><input class="form-control date-entry__text" type="text" id="observation-date-<?= e($phase) ?>" name="observed_at" value="<?= e(garden_date_display($phaseObservationMax)) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" pattern="(?:\d{1,2}[/.]\d{1,2}[/.]\d{4}|\d{4}-\d{2}-\d{2})" data-date-entry data-min-date="<?= e($phaseStartDate) ?>" data-max-date="<?= e($phaseObservationMax) ?>" required><span class="date-entry__picker"><span aria-hidden="true">▦</span><input type="date" data-date-picker aria-label="Chọn ngày ghi nhận từ lịch" min="<?= e($phaseStartDate) ?>" max="<?= e($phaseObservationMax) ?>" value="<?= e($phaseObservationMax) ?>"></span></div></div></div>
        <div class="mb-3"><label class="form-label" for="observation-text-<?= e($phase) ?>">Mô tả dấu hiệu</label><textarea class="form-control" id="observation-text-<?= e($phase) ?>" name="observation" rows="3" maxlength="2000" placeholder="Ví dụ: đốm nâu ở lá già, xuất hiện sau mưa..." required></textarea></div>
        <button class="btn-forest" type="submit">Lưu ghi nhận <b>＋</b></button>
      </form>
              <?php endif; ?>
      <div class="observation-list">
        <?php if (!$phaseInfo['observations']): ?><p class="empty-state">Chưa có ghi nhận ở giai đoạn này.</p><?php endif; ?>
        <?php foreach ($phaseInfo['observations'] as $ob): $observationDay=garden_days_since($currentPlan['sow_date'],$ob['observed_at']); ?><article class="observation-item"><div><strong><?= e($ob['pest_name'] ?: 'Dấu hiệu chưa xác định') ?></strong><span class="severity-pill severity-pill--<?= e($ob['severity']) ?>"><?= ['low' => 'Nhẹ','medium' => 'Vừa','high' => 'Nặng'][$ob['severity']] ?></span></div><p><?= e($ob['observation']) ?></p><small><?= e(fmt_date($ob['observed_at'])) ?> · <?= $observationDay < 0 ? 'Trước ngày gieo ' . abs($observationDay) . ' ngày' : 'Ngày thứ ' . $observationDay ?><?= $ob['resolved_at'] ? ' · Đã đánh dấu xử lý' : ' · Đang theo dõi' ?></small><?php if (!$isHistoryView && !$ob['resolved_at']): ?><form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="resolve_observation"><input type="hidden" name="phase" value="<?= e($phase) ?>"><input type="hidden" name="observation_id" value="<?= (int)$ob['id'] ?>"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><button class="btn btn-sm btn-outline-success">Đánh dấu đã xử lý</button></form><?php endif; ?><?php if(gp_ready()): $fu=q('SELECT * FROM garden_followups WHERE observation_id=?',[$ob['id']])->fetch(); ?><div class="gp-followup"><small>Kiểm tra lại: <?= e(fmt_date($fu['due_date']??gp_day($ob['observed_at'],3))) ?> · <?= e(['pending'=>'Chưa đánh giá','improved'=>'Cải thiện','same'=>'Chưa thay đổi','worse'=>'Nặng hơn'][$fu['outcome']??'pending']) ?></small><?php if(!$isHistoryView&&!$ob['resolved_at']): ?><?= gp_form('followup',$currentPlan['id'],$phase) ?><?= gp_hidden('target_id',$ob['id']) ?><div class="gp-fields"><label>Lịch kiểm tra<input type="date" name="due_date" class="form-control" value="<?= e($fu['due_date']??gp_day($ob['observed_at'],3)) ?>" min="<?= e($ob['observed_at']) ?>" required></label><label>Kết quả<select name="outcome" class="form-select"><?php foreach(['pending'=>'Chưa đánh giá','improved'=>'Cải thiện','same'=>'Chưa thay đổi','worse'=>'Nặng hơn'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($fu['outcome']??'pending')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label></div><button class="btn btn-sm btn-outline-success mt-2">Cập nhật theo dõi</button></form><?php endif; ?><a class="gp-link-row" href="<?= e(url('public/community_new.php?observation='.$ob['id'])) ?>">Hỏi cộng đồng (xem trước nội dung chia sẻ) →</a></div><?php endif; ?></article><?php endforeach; ?>
      </div>
              </div>
            </div></details>
            <?php if ($phase === 'harvest'): ?>
              <details class="garden-phase-tool"><summary>Tham khảo vụ trước <span><?= count($sameVarietyHistory) ?> vụ</span></summary><div class="garden-phase-tool__body">
      <?php if ($sameVarietyHistory): ?><p><?= count($sameVarietyHistory) ?> vụ <?= e($currentPlan['variety_name']) ?> <?= $historyUsesSameContext ? 'cùng vùng và cách trồng' : 'đã hoàn thành' ?><?php if ($averageHarvestDays !== null): ?>; thu hoạch đầu trung bình vào ngày thứ <strong><?= (int)$averageHarvestDays ?></strong> từ khi gieo<?php endif; ?><?php if ($averageYield !== null): ?>; sản lượng trung bình <strong><?= number_format($averageYield, 1, ',', '.') ?> kg/vụ</strong><?php endif; ?>.</p><p class="small text-muted">Đây là số liệu từ nhật ký của bạn, dùng để so sánh chứ không đảm bảo kết quả vụ hiện tại.</p><?php else: ?><p>Khi lưu ngày thu đầu tiên và sản lượng ở cuối vụ, hệ thống sẽ so sánh mùa vụ, giống và cách trồng để gợi ý lịch gần với vườn của bạn hơn.</p><?php endif; ?>
      <div class="insight-meta">Đang dùng <?= e(garden_region_label($currentPlan['broad_region'])) ?> · <?= e(garden_method_label($currentPlan['growing_method'])) ?></div>
              </div></details>
              <?php if (!$isHistoryView): ?>
              <details class="garden-phase-tool garden-phase-tool--finish" <?= ($error !== '' && ($_POST['action'] ?? '') === 'complete_plan') ? 'open' : '' ?>><summary>Lưu kết quả thu hoạch</summary><div class="garden-phase-tool__body">
  <section class="garden-finish-card">
    <div><span class="eyebrow">KHÉP LẠI MỘT VỤ</span><h2>Lưu kết quả vào lịch sử</h2><p><?= $currentPlan['sow_date'] <= $today ? 'Nhật ký hoàn tất giúp hệ thống tính mốc thu hoạch và sản lượng trung bình cho giống này.' : 'Biểu mẫu hoàn tất sẽ mở sau ngày gieo ' . e(fmt_date($currentPlan['sow_date'])) . '.' ?></p></div>
    <?php if ($currentPlan['sow_date'] <= $today): ?><form method="post" class="garden-finish-form"><?= csrf_field() ?><input type="hidden" name="action" value="complete_plan"><input type="hidden" name="phase" value="harvest"><input type="hidden" name="plan_id" value="<?= (int)$currentPlan['id'] ?>"><div><label class="form-label" for="first-harvest-date">Ngày thu hoạch đầu</label><div class="date-entry"><input class="form-control date-entry__text" type="text" id="first-harvest-date" name="first_harvest_date" value="<?= e(garden_date_display($today)) ?>" placeholder="dd/mm/yyyy" inputmode="numeric" autocomplete="off" pattern="(?:\d{1,2}[/.]\d{1,2}[/.]\d{4}|\d{4}-\d{2}-\d{2})" data-date-entry data-min-date="<?= e($currentPlan['sow_date']) ?>" data-max-date="<?= e($today) ?>" required><span class="date-entry__picker"><span aria-hidden="true">▦</span><input type="date" data-date-picker aria-label="Chọn ngày thu hoạch từ lịch" min="<?= e($currentPlan['sow_date']) ?>" max="<?= e($today) ?>" value="<?= e($today) ?>"></span></div></div><div><label class="form-label" for="yield-kg">Sản lượng (kg, tùy chọn)</label><input class="form-control" type="number" id="yield-kg" name="yield_kg" min="0" step="0.1"></div><button class="btn-forest" type="submit">Hoàn tất và lưu vụ <b>✓</b></button></form><?php endif; ?>
  </section>

              </div></details>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </details>
    <?php endforeach; ?>
    </div>
    </div>
    <p class="calendar-note small text-muted"><span>i</span> Mốc chăm sóc và ngày thu hoạch là ước tính. Hãy điều chỉnh theo tình trạng cây, thời tiết và hướng dẫn địa phương.</p>
  </section>
  <script>
    // Mở đúng giai đoạn khi chọn trên thanh mốc, kể cả khi truy cập từ liên kết có #phase.
    (function () {
      function openPhase() {
        var id = window.location.hash.slice(1);
        if (!/^phase-(soil_prep|nursery|vegetative|flowering|fruiting|harvest)$/.test(id)) return;
        var phase = document.getElementById(id);
        if (phase) phase.open = true;
      }
      document.querySelectorAll('.garden-phase-panel a[href^="#phase-"]').forEach(function (link) {
        link.addEventListener('click', function () {
          var phase = document.getElementById(link.hash.slice(1));
          if (phase) phase.open = true;
        });
      });
      window.addEventListener('hashchange', openPhase);
      <?php if ($error === ''): ?>openPhase();<?php endif; ?>
    })();
  </script>
  <?php if (!$isHistoryView): ?>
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
