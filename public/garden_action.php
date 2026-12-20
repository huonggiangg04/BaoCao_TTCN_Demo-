<?php
require_once __DIR__ . '/../includes/garden_plus.php';
$u = current_user();
if (!$u) {
    redirect('public/account.php?return=calendar');
}
$uid = (int) $u['id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
csrf_verify();
if (!gp_ready()) {
    flash('error',
        'Cần chạy bản nâng cấp cơ sở dữ liệu.'
    );
    redirect('public/index.php');
}
$a = $_POST['action'] ?? '';
$id = (int)($_POST['plan_id'] ?? 0);
$p = $id ? gp_owned($id,
    $uid
) : null;
$back = 'public/garden.php';
function gp_text($k) : string {
    return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
}

function gp_check($test,
    $msg
) {
    if (!$test) throw new InvalidArgumentException($msg);
}

function gp_num($k,
    $max,
    $float = false
) {
    $v = gp_text($k);
    if ($v === '') return null;
    $n = filter_var($v,
        $float ? FILTER_VALIDATE_FLOAT : FILTER_VALIDATE_INT
    );
    gp_check($n !== false && $n >= 0 && $n <= $max,
        'Số liệu không hợp lệ.'
    );
    return $n;
}
try {
    if ($a === 'preferences') {
        $exp = gp_text('experience');
        $purpose = gp_text('purpose');
        $city = gp_text('city');
        $minutes = gp_num('minutes_per_day',
            1440
        );
        gp_check(in_array($exp,
                ['new',
                    'intermediate',
                    'advanced'
                ],
                true
            ) && in_array($purpose,
                ['home',
                    'business',
                    'learning'
                ],
                true
            ) && ($city === '' || isset(gp_cities()[$city])) && $minutes >= 1,
            'Thông tin hồ sơ chưa hợp lệ.'
        );
        q('INSERT INTO garden_preferences(user_id,experience,purpose,minutes_per_day,city,notify_tasks,notify_health,notify_forum) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE experience=VALUES(experience),purpose=VALUES(purpose),minutes_per_day=VALUES(minutes_per_day),city=VALUES(city),notify_tasks=VALUES(notify_tasks),notify_health=VALUES(notify_health),notify_forum=VALUES(notify_forum)',
            [$uid,
                $exp,
                $purpose,
                $minutes,
                $city,
                isset($_POST['notify_tasks']) ? 1 : 0,
                isset($_POST['notify_health']) ? 1 : 0,
                isset($_POST['notify_forum']) ? 1 : 0
            ]
        );
    } elseif ($a === 'notice_read') {
        $back = 'public/notifications.php';
        $key = gp_text('notice_key');
        foreach (gp_notices($uid) as $n) if ($key === 'all' || $key === $n['key']) q('INSERT IGNORE INTO garden_notice_reads(user_id,notice_key) VALUES(?,?)',
            [$uid,
                $n['key']
            ]
        );
    } elseif (in_array($a,
            ['save_post',
                'follow_thread',
                'vote_reply'
            ],
            true
        )) {
        $target = (int)($_POST['target_id'] ?? 0);
        if ($a === 'save_post') {
            $row = q("SELECT slug FROM posts WHERE id=? AND status='published'",
                [$target]
            )->fetch();
            gp_check($row,
                'Không tìm thấy bài viết.'
            );
            $back = 'public/post.php?slug=' . rawurlencode($row['slug']);
            $table = 'garden_saved_posts';
            $column = 'post_id';
        } elseif ($a === 'follow_thread') {
            gp_check(q('SELECT id FROM forum_threads WHERE id=?',
                    [$target]
                )->fetchColumn(),
                'Không tìm thấy chủ đề.'
            );
            $back = 'public/community_thread.php?id=' . $target;
            $table = 'garden_forum_follows';
            $column = 'thread_id';
        } else {
            $row = q('SELECT thread_id,user_id FROM forum_replies WHERE id=?',
                [$target]
            )->fetch();
            gp_check($row && (int) $row['user_id'] !== $uid,
                'Không thể đánh dấu phản hồi này.'
            );
            $back = 'public/community_thread.php?id=' . $row['thread_id'] . '#reply-' . $target;
            $table = 'garden_reply_votes';
            $column = 'reply_id';
        }
        if (gp_text('enabled') === '1') q("INSERT IGNORE INTO $table (user_id, $column ) VALUES(?,?)",
            [$uid,
                $target
            ]
        );
        else q("DELETE FROM $table  WHERE user_id=? AND $column =?",
            [$uid,
                $target
            ]
        );
    } else {
        gp_check($p,
            'Không tìm thấy vụ của bạn.'
        );
        $back = gp_calendar_link($id);
        $phase = gp_text('phase');
        if (isset(gp_stages()[$phase])) $back = gp_calendar_link($id,
            $phase
        );
        gp_check($p['status'] === 'active' || $a === 'journal_delete',
            'Chỉ có thể thay đổi vụ đang theo dõi.'
        );
        if ($a === 'task_toggle') {
            $key = gp_text('task_key');
            gp_check(in_array($key,
                    array_column(gp_templates($p),
                        'key'
                    ),
                    true
                ),
                'Mốc không hợp lệ.'
            );
            gp_mark_task($p,
                $key,
                gp_text('enabled') === '1'
            );
            if (gp_text('from') === 'home') $back = 'public/index.php?plan=' . $id;
        } elseif ($a === 'adjust_schedule') {
            $stage = gp_text('stage');
            $date = gp_text('observed_date');
            $dateStart = $stage === 'soil_prep' ? gp_day($p['sow_date'],
                - 14
            ) : $p['sow_date'];
            $dateEnd = $stage === 'soil_prep' ? gp_day($p['sow_date'],
                - 1
            ) : date('Y-m-d');
            gp_check(isset(gp_stages()[$stage]) && gp_date($date) && $date >= $dateStart && $date <= $dateEnd && $date <= date('Y-m-d'),
                'Ngày quan sát hoặc giai đoạn không hợp lệ.'
            );
            $shift = gp_age($p['sow_date'],
                $date
            ) - gp_base_starts($p)[$stage];
            gp_check(abs($shift) <= 365,
                'Độ lệch vượt quá 365 ngày.'
            );
            db()->beginTransaction();
            q('INSERT INTO garden_schedule_adjustments(plan_id,stage,observed_date,shift_days) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE stage=VALUES(stage),observed_date=VALUES(observed_date),shift_days=VALUES(shift_days)',
                [$id,
                    $stage,
                    $date,
                    $shift
                ]
            );
            q('UPDATE garden_plans SET stage_override=? WHERE id=? AND user_id=?',
                [$stage,
                    $id,
                    $uid
                ]
            );
            db()->commit();
            $back = gp_calendar_link($id,
                $stage
            );
        } elseif ($a === 'reset_schedule') {
            db()->beginTransaction();
            q('DELETE FROM garden_schedule_adjustments WHERE plan_id=?',
                [$id]
            );
            q('UPDATE garden_plans SET stage_override=NULL WHERE id=? AND user_id=?',
                [$id,
                    $uid
                ]
            );
            db()->commit();
        } elseif ($a === 'plant_count') {
            $count = gp_num('plant_count',
                1000000
            );
            gp_check($count >= 1,
                'Số cây phải lớn hơn 0.'
            );
            q('INSERT INTO garden_plan_details(plan_id,plant_count) VALUES(?,?) ON DUPLICATE KEY UPDATE plant_count=VALUES(plant_count)',
                [$id,
                    $count
                ]
            );
        } elseif ($a === 'custom_add') {
            $title = gp_text('title');
            $date = gp_text('due_date');
            $dateStart = $phase === 'soil_prep' ? gp_day($p['sow_date'],
                - 14
            ) : $p['sow_date'];
            $dateEnd = $phase === 'soil_prep' ? gp_day($p['sow_date'],
                - 1
            ) : null;
            gp_check($title !== '' && mb_strlen($title) <= 150 && gp_date($date) && $date >= $dateStart && ($dateEnd === null || $date <= $dateEnd),
                'Tên hoặc ngày công việc không hợp lệ.'
            );
            q('INSERT INTO garden_custom_tasks(plan_id,title,due_date) VALUES(?,?,?)',
                [$id,
                    $title,
                    $date
                ]
            );
            $back = gp_calendar_link($id,
                gp_phase_at(gp_base_starts($p),
                    gp_age($p['sow_date'],
                        $date
                    )
                )
            );
        } elseif (in_array($a,
                ['custom_toggle',
                    'custom_delete'
                ],
                true
            )) {
            $target = (int)($_POST['target_id'] ?? 0);
            if ($a === 'custom_toggle') q('UPDATE garden_custom_tasks SET completed=? WHERE id=? AND plan_id=?',
                [gp_text('enabled') === '1' ? 1 : 0,
                    $target,
                    $id
                ]
            );
            else q('DELETE FROM garden_custom_tasks WHERE id=? AND plan_id=?',
                [$target,
                    $id
                ]
            );
            if (gp_text('from') === 'home') $back = 'public/index.php?plan=' . $id;
        } elseif ($a === 'journal_add') {
            $date = gp_text('entry_date');
            $kind = gp_text('kind');
            $note = gp_text('note');
            $dateStart = $phase === 'soil_prep' ? gp_day($p['sow_date'],
                - 14
            ) : $p['sow_date'];
            $dateEnd = $phase === 'soil_prep' ? gp_day($p['sow_date'],
                - 1
            ) : date('Y-m-d');
            gp_check(gp_date($date) && $date >= $dateStart && $date <= $dateEnd && $date <= date('Y-m-d') && isset(gp_kinds()[$kind]) && $note !== '' && mb_strlen($note) <= 2000,
                'Ngày, loại hoặc nội dung nhật ký không hợp lệ.'
            );
            $height = gp_num('height_cm',
                9999,
                true
            );
            $flowers = gp_num('flowers',
                1000000
            );
            $fruits = gp_num('fruits',
                1000000
            );
            $photo = null;
            $mime = null;
            $file = $_FILES['photo'] ?? null;
            if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                gp_check($file['error'] === UPLOAD_ERR_OK && $file['size'] <= config()['upload_max_bytes'] && is_uploaded_file($file['tmp_name']),
                    'Ảnh vượt quá giới hạn kích thước cho phép.'
                );
                $info = @getimagesize($file['tmp_name']);
                gp_check($info && in_array($info['mime'],
                        ['image/jpeg',
                            'image/png',
                            'image/webp',
                            'image/gif'
                        ],
                        true
                    ) && $info[0] * $info[1] <= 40000000,
                    'Định dạng hoặc kích thước ảnh không hợp lệ.'
                );
                $photo = file_get_contents($file['tmp_name']);
                $mime = $info['mime'];
            }
            q('INSERT INTO garden_journal(plan_id,entry_date,kind,note,height_cm,flowers,fruits,photo,photo_mime) VALUES(?,?,?,?,?,?,?,?,?)',
                [$id,
                    $date,
                    $kind,
                    $note,
                    $height,
                    $flowers,
                    $fruits,
                    $photo,
                    $mime
                ]
            );
            $back = gp_calendar_link($id,
                gp_phase_at(gp_base_starts($p),
                    gp_age($p['sow_date'],
                        $date
                    )
                )
            );
        } elseif ($a === 'journal_delete') {
            q('DELETE FROM garden_journal WHERE id=? AND plan_id=?',
                [(int)($_POST['target_id'] ?? 0),
                    $id
                ]
            );
        } elseif ($a === 'diagnosis_save') {
            $pest = (int)($_POST['pest_id'] ?? 0);
            $note = gp_text('note');
            $severity = gp_text('severity');
            $date = gp_text('observed_at');
            $due = gp_text('due_date');
            $dateStart = $phase === 'soil_prep' ? gp_day($p['sow_date'],
                - 14
            ) : $p['sow_date'];
            $dateEnd = $phase === 'soil_prep' ? gp_day($p['sow_date'],
                - 1
            ) : date('Y-m-d');
            gp_check((!$pest || q('SELECT id FROM pests WHERE id=?',
                        [$pest]
                    )->fetchColumn()) && $note !== '' && mb_strlen($note) <= 2000 && in_array($severity,
                    ['low',
                        'medium',
                        'high'
                    ],
                    true
                ) && gp_date($date) && $date >= $dateStart && $date <= $dateEnd && $date <= date('Y-m-d') && gp_date($due) && $due >= $date,
                'Thông tin ghi nhận hoặc lịch kiểm tra chưa hợp lệ.'
            );
            db()->beginTransaction();
            q('INSERT INTO garden_observations(plan_id,user_id,pest_id,severity,observation,observed_at) VALUES(?,?,?,?,?,?)',
                [$id,
                    $uid,
                    $pest ? : null,
                    $severity,
                    $note,
                    $date
                ]
            );
            $obs = db()->lastInsertId();
            q('INSERT INTO garden_followups(observation_id,due_date) VALUES(?,?)',
                [$obs,
                    $due
                ]
            );
            db()->commit();
            $back = gp_calendar_link($id,
                gp_phase_at(gp_base_starts($p),
                    gp_age($p['sow_date'],
                        $date
                    )
                )
            );
        } elseif ($a === 'followup') {
            $obs = (int)($_POST['target_id'] ?? 0);
            $due = gp_text('due_date');
            $outcome = gp_text('outcome');
            $o = q('SELECT observed_at FROM garden_observations WHERE id=? AND plan_id=? AND user_id=?',
                [$obs,
                    $id,
                    $uid
                ]
            )->fetch();
            gp_check($o && gp_date($due) && $due >= $o['observed_at'] && in_array($outcome,
                    ['pending',
                        'improved',
                        'same',
                        'worse'
                    ],
                    true
                ),
                'Ghi nhận kiểm tra lại không hợp lệ.'
            );
            q('INSERT INTO garden_followups(observation_id,due_date,outcome) VALUES(?,?,?) ON DUPLICATE KEY UPDATE due_date=VALUES(due_date),outcome=VALUES(outcome)',
                [$obs,
                    $due,
                    $outcome
                ]
            );
        } else throw new InvalidArgumentException('Thao tác không hợp lệ.');
    }
    if ($a !== 'notice_read') flash('success',
        'Đã lưu cập nhật.'
    );
} catch (InvalidArgumentException $e) {
    if (db()->inTransaction()) db()->rollBack();
    flash('error',
        $e->getMessage()
    );
} catch (Throwable $e) {
    if (db()->inTransaction()) db()->rollBack();
    error_log($e->getMessage());
    flash('error',
        'Không lưu được dữ liệu. Kiểm tra cấu hình hoặc bản nâng cấp CSDL.'
    );
}
redirect($back);
