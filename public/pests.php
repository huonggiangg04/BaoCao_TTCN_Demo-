<?php
require_once __DIR__ . '/../includes/functions_public.php';
require_once __DIR__ . '/../includes/garden_ui.php';

$page_title = 'Tra cứu sâu bệnh';
$active = 'pests';
$page_layout = 'wide';
$partLabels = ['leaf' => 'Lá','stem' => 'Thân','flower' => 'Hoa','fruit' => 'Quả','root' => 'Rễ','whole_plant' => 'Toàn cây'];
$symptomRows = get_symptoms();
$groups = array_fill_keys(array_keys($partLabels), []);
foreach ($symptomRows as $symptom) {
    foreach ($symptom['body_parts'] as $bodyPart) {
        $groups[$bodyPart][] = $symptom;
    }
}
$symptomsById = [];
foreach ($symptomRows as $symptom) {
    $symptomsById[(int)$symptom['id']] = $symptom;
}

// Chỉ nhận mã triệu chứng và bộ phận cây hợp lệ từ yêu cầu.
$rawSymptoms = is_array($_GET['symptoms'] ?? null) ? $_GET['symptoms'] : [];
$selected = [];
foreach ($rawSymptoms as $value) {
    if (is_scalar($value) && isset($symptomsById[(int)$value])) {
        $selected[] = (int)$value;
    }
}
$selected = array_values(array_unique($selected));
$selectedSymptoms = array_map(fn ($id) => $symptomsById[$id], $selected);

$rawParts = $_GET['parts'] ?? [];
if (!is_array($rawParts)) {
    $rawParts = [];
}
$selectedParts = [];
foreach ($rawParts as $value) {
    if (is_string($value) && isset($groups[$value])) {
        $selectedParts[] = $value;
    }
}
if (!$selectedParts && $selected) {
    foreach ($selected as $symptomId) {
        foreach ($symptomsById[$symptomId]['body_parts'] as $bodyPart) {
            $selectedParts[] = $bodyPart;
        }
    }
}
$selectedParts = array_values(array_unique($selectedParts));
$activePartValue = $_GET['active_part'] ?? '';
$activePart = is_string($activePartValue) && isset($groups[$activePartValue]) ? $activePartValue : ($selectedParts[0] ?? '');
if ($activePart && !in_array($activePart, $selectedParts, true)) {
    $selectedParts[] = $activePart;
}

// Đối chiếu kết quả sau khi người dùng gửi các triệu chứng đã chọn.
$isDiagnosed = ($_GET['diagnose'] ?? '') === '1';
$pests = [];
$matchedSymptomCount = 0;
if ($isDiagnosed && $selected) {
    [$pests, $matchedSymptomCount] = search_pests(['symptoms' => $selected]);
}
$editQuery = ['parts' => $selectedParts, 'symptoms' => $selected, 'active_part' => $activePart];
$editUrl = url('public/pests.php?' . http_build_query($editQuery));
require __DIR__ . '/../includes/header.php';
?>
<?php if ($isDiagnosed): ?>
  <div class="diagnosis-results-page">
    <a class="diagnosis-back-link" href="<?= e($editUrl) ?>">← Điều chỉnh triệu chứng</a>
    <header class="diagnosis-results-heading">
      <span class="eyebrow">KẾT QUẢ ĐỐI CHIẾU</span>
      <h1>Kết quả chẩn đoán</h1>
      <p>Các hồ sơ dưới đây có triệu chứng trùng với dấu hiệu bạn đã chọn. Đây là gợi ý tham khảo, không thay thế việc kiểm tra cây tại vườn.</p>
    </header>
    <?php if ($selectedSymptoms): ?>
      <section class="diagnosis-result-symptoms" aria-label="Các triệu chứng đã chọn">
        <?php foreach ($selectedSymptoms as $symptom): ?>
          <span><?= e($symptom['name']) ?></span>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
    <p class="pest-results__count"><strong><?= count($pests) ?></strong> hồ sơ phù hợp<?= $matchedSymptomCount ? ' · đối chiếu '.$matchedSymptomCount.' triệu chứng' : '' ?></p>
    <?php if (!$pests): ?><p class="pest-empty">Chưa tìm thấy hồ sơ phù hợp với các triệu chứng đã chọn. Hãy điều chỉnh dấu hiệu hoặc nhờ cán bộ khuyến nông kiểm tra cây.</p><?php endif; ?>
    <?php if($selectedSymptoms)gp_diagnosis_form(null,'Triệu chứng đã chọn: '.implode(', ',array_column($selectedSymptoms,'name')).'. '); ?>
    <div class="pest-grid">
      <?php foreach ($pests as $pest): ?>
        <a class="pest-card" href="<?= url('public/pest.php?slug='.rawurlencode($pest['slug'])) ?>">
          <div class="pest-card__cover"><?php if ($pest['thumb']): ?><img class="pest-card__img" src="<?= e(upload_url($pest['thumb'])) ?>" alt="" loading="lazy"><?php else: ?><span class="pest-card__placeholder" aria-hidden="true"><?= $pest['type'] === 'pest' ? '🐛' : '🍂' ?></span><?php endif; ?></div>
          <div class="pest-card__body"><div class="pest-card__tags"><span class="pest-card__tag <?= $pest['type'] === 'pest' ? 'badge-pest' : 'badge-disease' ?>"><?= e(pest_type_label($pest['type'])) ?></span><span class="pest-card__tag pest-card__tag--match">Khớp <?= (int)$pest['matched'] ?>/<?= $matchedSymptomCount ?></span></div><h2 class="pest-card__title"><?= e($pest['name']) ?></h2><p class="pest-card__desc"><?= e(excerpt($pest['description'] ?? '', 150)) ?></p></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php else: ?>
  <div class="diagnosis-picker">
    <header class="diagnosis-picker__heading">
      <span class="eyebrow">QUAN SÁT · CHỌN DẤU HIỆU · TRA CỨU</span>
      <h1>Cây cà chua đang có biểu hiện gì?</h1>
      <p>Chọn một hoặc nhiều bộ phận trên cây, đánh dấu triệu chứng tương ứng rồi nhấn “Tra cứu” để xem kết quả.</p>
    </header>
    <form method="get" class="diagnosis-picker-form" id="diagnosisForm">
      <input type="hidden" name="diagnose" value="1">
      <input type="hidden" name="active_part" id="activePlantPart" value="<?= e($activePart) ?>">
      <div class="diagnosis-part-inputs" aria-hidden="true">
        <?php foreach ($groups as $bodyPart => $list): ?>
          <input type="checkbox" name="parts[]" value="<?= e($bodyPart) ?>" data-part-input="<?= e($bodyPart) ?>" <?= in_array($bodyPart, $selectedParts, true) ? 'checked' : '' ?> tabindex="-1">
        <?php endforeach; ?>
      </div>
      <div class="diagnosis-workspace">
        <section class="diagnosis-plant-panel" aria-labelledby="plant-map-title">
          <div class="diagnosis-section-heading"><span class="eyebrow">BƯỚC 1</span><h2 id="plant-map-title">Chọn bộ phận trên cây</h2><p>Nhấn trực tiếp vào thân, hoa, quả, lá hoặc rễ. Có thể chọn nhiều bộ phận.</p></div>
          <div class="tomato-plant-map">
            <img class="tomato-plant" src="<?= e(url('assets/img/Tomato_tree.png')) ?>" alt="Cây cà chua có thân, lá, hoa, quả và rễ">
            <svg class="tomato-plant-hotspots" viewBox="0 0 864 1152" preserveAspectRatio="none" role="group" aria-label="Vùng chọn các bộ phận của cây cà chua">
              <g class="plant-part plant-part--leaf" data-plant-part="leaf" role="button" tabindex="0" aria-label="Chọn lá" aria-pressed="false">
                <path class="plant-hit-area" d="M94 301
                    C97 263 109 237 132 219
                    C109 197 113 170 136 154
                    C149 122 181 114 207 131
                    C226 101 259 101 278 128
                    C309 109 340 121 346 150
                    C375 147 399 168 392 196
                    C414 218 401 245 379 252
                    C390 279 372 304 345 306
                    C332 335 302 339 279 320
                    C250 342 220 331 207 306
                    C178 322 152 307 152 283
                    C126 305 108 307 94 301
                    Z"/>
                <path class="plant-hit-area" d="M300 209
                    C287 173 299 143 327 128
                    C326 99 352 79 379 91
                    C401 64 432 72 444 98
                    C474 85 499 101 496 129
                    C525 126 543 151 531 177
                    C550 201 535 226 508 231
                    C498 258 468 265 446 248
                    C421 273 392 263 381 239
                    C351 250 327 234 330 211
                    C310 222 302 217 300 209
                    Z
                    M444 66
                    C450 39 477 27 498 45
                    C519 22 545 33 550 58
                    C576 52 595 71 586 95
                    C603 112 594 134 574 140
                    C569 164 543 174 523 160
                    C504 179 477 172 470 151
                    C444 157 424 141 431 118
                    C414 101 425 77 444 66
                    Z"/>
                <path class="plant-hit-area" d="M531 286
                    C524 252 543 228 572 220
                    C575 192 602 176 628 189
                    C650 163 680 171 692 197
                    C721 185 745 202 740 229
                    C768 226 785 251 773 276
                    C795 299 780 324 753 329
                    C742 356 713 364 691 347
                    C666 372 637 361 626 337
                    C596 348 572 332 574 309
                    C553 320 539 312 531 286
                    Z
                    M650 366
                    C643 334 660 310 687 301
                    C690 275 714 259 739 270
                    C761 247 790 254 800 278
                    C827 266 849 283 843 309
                    C864 306 878 329 867 353
                    C886 375 871 398 846 402
                    C836 427 808 434 788 419
                    C765 442 737 432 727 410
                    C699 421 676 406 678 385
                    C659 394 647 386 650 366
                    Z"/>
                <path class="plant-hit-area" d="M91 444
                    C99 409 120 387 151 379
                    C151 349 177 330 204 342
                    C226 315 257 323 268 350
                    C300 338 325 356 319 384
                    C347 381 365 407 353 432
                    C374 456 359 481 333 485
                    C323 512 293 520 271 503
                    C247 528 218 516 207 491
                    C177 501 153 485 156 459
                    C133 473 106 468 91 444
                    Z
                    M366 510
                    C359 479 375 456 402 448
                    C404 421 430 404 455 416
                    C477 392 506 400 518 424
                    C546 412 570 429 565 455
                    C592 453 609 476 598 501
                    C619 523 605 546 580 551
                    C570 576 542 584 521 568
                    C498 590 470 580 460 557
                    C432 568 409 552 411 530
                    C391 542 374 534 366 510
                    Z"/>
                <path class="plant-hit-area" d="M505 554
                    C498 523 515 501 542 493
                    C546 467 570 451 596 462
                    C617 438 647 446 658 470
                    C687 458 710 475 705 501
                    C732 498 749 522 738 547
                    C760 569 745 592 720 597
                    C710 622 682 630 660 614
                    C638 637 610 627 600 604
                    C572 615 549 599 551 577
                    C530 589 513 580 505 554
                    Z
                    M438 644
                    C432 616 446 595 470 587
                    C472 562 495 547 518 557
                    C538 535 565 542 576 564
                    C602 553 623 569 619 593
                    C644 591 659 612 649 635
                    C669 655 655 677 632 682
                    C622 705 597 712 577 698
                    C556 719 530 710 521 689
                    C496 699 475 684 477 665
                    C458 676 444 668 438 644
                    Z"/>
              </g>
              <g class="plant-part plant-part--stem" data-plant-part="stem" role="button" tabindex="0" aria-label="Chọn thân" aria-pressed="false">
                <path class="plant-hit-area" d="M420 51 C415 147 416 234 409 324 C402 408 405 498 405 590 C405 657 408 716 414 777" fill="none"/>
                <path class="plant-hit-area plant-hit-area--branch" d="M408 453
                    C360 408 309 353 230 293
                    M408 363
                    C455 326 508 279 588 224
                    M407 522
                    C355 490 301 459 224 414
                    M407 504
                    C475 461 535 424 624 373
                    M408 650
                    C365 618 326 582 281 549" fill="none"/>
              </g>
              <g class="plant-part plant-part--flower" data-plant-part="flower" role="button" tabindex="0" aria-label="Chọn hoa" aria-pressed="false">
                <ellipse class="plant-hit-area" cx="322" cy="151" rx="43" ry="42"/><ellipse class="plant-hit-area" cx="428" cy="178" rx="48" ry="45"/><ellipse class="plant-hit-area" cx="642" cy="220" rx="47" ry="46"/>
              </g>
              <g class="plant-part plant-part--fruit" data-plant-part="fruit" role="button" tabindex="0" aria-label="Chọn quả" aria-pressed="false">
                <ellipse class="plant-hit-area" cx="521" cy="367" rx="54" ry="52"/><ellipse class="plant-hit-area" cx="610" cy="340" rx="51" ry="52"/><ellipse class="plant-hit-area" cx="605" cy="414" rx="51" ry="52"/><ellipse class="plant-hit-area" cx="255" cy="515" rx="51" ry="50"/><ellipse class="plant-hit-area" cx="342" cy="559" rx="48" ry="50"/><ellipse class="plant-hit-area" cx="257" cy="636" rx="51" ry="41"/>
              </g>
              <g class="plant-part plant-part--root" data-plant-part="root" role="button" tabindex="0" aria-label="Chọn rễ" aria-pressed="false">
                <path class="plant-hit-area" d="M414 765
                    C393 817 349 851 311 878
                    C279 901 254 941 229 976
                    M418 773
                    C446 823 494 850 547 871
                    C589 888 620 929 646 970
                    M414 780
                    C395 858 395 936 379 1002
                    C370 1045 369 1093 372 1124
                    M422 780
                    C444 854 469 922 485 981
                    C500 1033 512 1079 529 1120
                    M407 793
                    C354 835 332 891 320 940
                    C307 984 290 1023 272 1051
                    M427 796
                    C485 837 538 883 563 933
                    C582 974 604 1005 627 1032" fill="none"/>
              </g>
            </svg>
          </div>
          <div class="plant-part-controls" aria-label="Chọn bộ phận cây">
            <?php foreach ($groups as $bodyPart => $list): ?>
              <button type="button" class="plant-part-control" data-part-control="<?= e($bodyPart) ?>" aria-pressed="<?= in_array($bodyPart, $selectedParts, true) ? 'true' : 'false' ?>"><span><?= e($partLabels[$bodyPart] ?? body_part_label($bodyPart)) ?></span><small><?= count($list) ?> triệu chứng</small></button>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="diagnosis-choice-panel" aria-labelledby="symptom-choice-title">
          <div class="diagnosis-section-heading">
            <span class="eyebrow">BƯỚC 2</span>
            <h2 id="symptom-choice-title">Chọn triệu chứng</h2>
            <p id="activePartHint" aria-live="polite">
              <?= $selectedParts ? 'Chỉ hiển thị triệu chứng của bộ phận đã chọn.' : 'Chọn một hoặc nhiều bộ phận để xem các dấu hiệu tương ứng.' ?>
            </p>
          </div>
          <div class="diagnosis-part-prompt" <?= $selectedParts ? 'hidden' : '' ?>><p>Chọn bộ phận trên cây hoặc trong danh sách để xem các dấu hiệu tương ứng.</p></div>
          <div class="diagnosis-symptom-groups">
            <?php foreach ($groups as $bodyPart => $list): ?>
              <details class="diagnosis-symptom-group" data-symptom-part="<?= e($bodyPart) ?>" <?= in_array($bodyPart, $selectedParts, true) ? '' : 'hidden' ?>>
                <summary>
                  <span><?= e($partLabels[$bodyPart] ?? body_part_label($bodyPart)) ?></span>
                  <small data-part-symptom-count>0 đã chọn · <?= count($list) ?> dấu hiệu</small>
                </summary>
                <div class="diagnosis-symptom-group__options">
                <?php if ($list): ?>
                  <?php foreach ($list as $symptom): ?>
                    <label class="diagnosis-symptom-option"><input type="checkbox" name="symptoms[]" value="<?= (int)$symptom['id'] ?>" data-symptom-name="<?= e($symptom['name']) ?>" data-symptom-description="<?= e($symptom['description'] ?? '') ?>" data-symptom-image="<?= e(!empty($symptom['image_path']) ? upload_url($symptom['image_path']) : '') ?>" data-symptom-part-label="<?= e($partLabels[$bodyPart] ?? body_part_label($bodyPart)) ?>" <?= in_array((int)$symptom['id'], $selected, true) ? 'checked' : '' ?>><span><?= e($symptom['name']) ?></span></label>
                  <?php endforeach; ?>
                <?php else: ?>
                  <p class="diagnosis-no-symptoms">Chưa có triệu chứng nào được nhập cho bộ phận này.</p>
                <?php endif; ?>
                </div>
              </details>
            <?php endforeach; ?>
          </div>
          <div id="symptomImagePreview" aria-live="polite">
            <?php if ($selectedSymptoms): ?>
              <section class="symptom-image-results" aria-labelledby="selected-symptoms-title">
                <div class="symptom-image-results__heading"><div><span class="eyebrow">HÌNH ẢNH ĐỐI CHIẾU</span><h2 id="selected-symptoms-title">Triệu chứng đã chọn</h2></div><span><?= count($selectedSymptoms) ?> dấu hiệu</span></div>
                <div class="symptom-image-grid">
                  <?php foreach ($selectedSymptoms as $symptom): ?>
                    <?php $symptomParts = array_values(array_intersect($symptom['body_parts'], $selectedParts)); ?>
                    <article class="symptom-image-card"><div class="symptom-image-card__visual"><?php if (!empty($symptom['image_path'])): ?><img src="<?= e(upload_url($symptom['image_path'])) ?>" alt="Ảnh minh họa triệu chứng: <?= e($symptom['name']) ?>" loading="lazy"><?php else: ?><span class="symptom-image-card__placeholder" aria-hidden="true">🍃</span><span class="symptom-image-card__missing">Chưa có ảnh minh họa</span><?php endif; ?></div><div class="symptom-image-card__body"><h3><?= e($symptom['name']) ?></h3><?php if ($symptomParts): ?><span><?= e(body_part_label($symptomParts)) ?></span><?php endif; ?><?php if (!empty($symptom['description'])): ?><p><?= e($symptom['description']) ?></p><?php endif; ?></div></article>
                  <?php endforeach; ?>
                </div>
              </section>
            <?php else: ?>
              <div class="symptom-image-empty"><span aria-hidden="true">⌕</span><h2>Hình minh họa triệu chứng</h2><p>Ảnh sẽ xuất hiện tại đây khi bạn chọn dấu hiệu.</p></div>
            <?php endif; ?>
          </div>
          <div class="diagnosis-submit-bar"><span data-selected-count><?= count($selected) ?> triệu chứng đã chọn</span><button class="filter-btn" type="submit">Tra cứu <b>→</b></button></div>
        </section>
      </div>
    </form>
  </div>
  <script src="<?= url('assets/js/diagnosis.js?v=' . filemtime(__DIR__ . '/../assets/js/diagnosis.js')) ?>"></script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
