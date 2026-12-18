<?php
require_once __DIR__ . '/auth.php';
function gp_ready() : bool {
    static $ok = null;
    if ($ok === null) {
        try {
            foreach (['garden_preferences',
                    'garden_schedule_adjustments',
                    'garden_journal',
                    'garden_plan_details',
                    'garden_followups',
                    'garden_custom_tasks',
                    'garden_saved_posts',
                    'garden_read_posts',
                    'garden_forum_follows',
                    'garden_reply_votes',
                    'garden_notice_reads',
                    'garden_completed_schedule'
                ] as $table) q('SELECT 1 FROM ' . $table . ' LIMIT 0');
            $ok = true;
        } catch (PDOException $e) {
            $ok = false;
        }
    }
    return $ok;
}

function gp_date($v) : bool {
    return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/D',
        $v
    ) && ($d = DateTimeImmutable::createFromFormat('!Y-m-d',
            $v
        )) && $d->format('Y-m-d') === $v;
}

function gp_day($date,
    $offset
) : string {
    return (new DateTimeImmutable($date))->modify(sprintf('%+d days',
            (int) $offset
        ))->format('Y-m-d');
}

function gp_age($sow,
    $date = null
) : int {
    return (int)(new DateTimeImmutable($sow))->diff(new DateTimeImmutable($date ?? date('Y-m-d')))->format('%r%a');
}

function gp_stages() : array {
    return ['soil_prep' => 'Chuẩn bị đất',
        'nursery' => 'Ươm cây con',
        'vegetative' => 'Sinh trưởng thân lá',
        'flowering' => 'Ra hoa',
        'fruiting' => 'Đậu quả',
        'harvest' => 'Thu hoạch'
    ];
}

function gp_icons() : array {
    return ['soil_prep' => '🪴',
        'nursery' => '🌱',
        'vegetative' => '🌿',
        'flowering' => '🌼',
        'fruiting' => '🟢',
        'harvest' => '🍅'
    ];
}

function gp_base_starts($p) : array {
    return ['soil_prep' => - 14,
        'nursery' => 0,
        'vegetative' => 25,
        'flowering' => 48,
        'fruiting' => 62,
        'harvest' => max(63,
            25 + (int) $p['harvest_min_days_after_transplant']
        )
    ];
}

function gp_phase_at($starts,
    $day
) : string {
    $s = array_key_first($starts);
    foreach ($starts as $k => $v) if ($day >= $v) $s = $k;
    return $s;
}

function gp_stage($p,
    $date = null
) : string {
    return isset(gp_stages()[$p['stage_override'] ?? '']) ? $p['stage_override'] : gp_phase_at(gp_base_starts($p),
        gp_age($p['sow_date'],
            $date
        )
    );
}

function gp_adjustment($id) {
    return gp_ready() ? q('SELECT * FROM garden_schedule_adjustments WHERE plan_id=?',
        [$id]
    )->fetch() : false;
}
// Mốc gốc không đổi. Chỉ dịch các công việc chưa hoàn thành thuộc giai đoạn xác nhận trở đi.
function gp_task_day($task,
    $starts,
    $adj,
    $done = [],
    $snapshots = []
) : int {
    $day = (int) $task['day'];
    if (in_array($task['key'],
            $done,
            true
        )) return (int)($snapshots[$task['key']] ?? $day);
    if (!$adj || !isset($starts[$adj['stage']]) || $day < $starts[$adj['stage']]) return $day;
    $minimum = $adj['stage'] === 'soil_prep' ? (int) $starts['soil_prep'] : 0;
    $shifted = $day + (int) $adj['shift_days'];
    return $adj['stage'] === 'soil_prep' && $day < 0 ? min( - 1,
        max($minimum,
            $shifted
        )
    ) : max($minimum,
        $shifted
    );
}

function gp_snapshots($id) : array {
    return gp_ready() ? q('SELECT task_key,scheduled_day FROM garden_completed_schedule WHERE plan_id=?',
        [$id]
    )->fetchAll(PDO::FETCH_KEY_PAIR) : [];
}

function gp_mark_task($p,
    $key,
    $complete
) : void {
    $id = $p['id'];
    db()->beginTransaction();
    try {
        if ($complete) {
            $already = q('SELECT 1 FROM garden_plan_tasks WHERE plan_id=? AND task_key=?',
                [$id,
                    $key
                ]
            )->fetchColumn();
            if (!$already) {
                if (gp_ready()) {
                    foreach (gp_templates($p) as $t) if ($t['key'] === $key) {
                        $day = gp_task_day($t,
                            gp_base_starts($p),
                            gp_adjustment($id)
                        );
                        q('INSERT INTO garden_completed_schedule(plan_id,task_key,scheduled_day) VALUES(?,?,?) ON DUPLICATE KEY UPDATE scheduled_day=VALUES(scheduled_day)',
                            [$id,
                                $key,
                                $day
                            ]
                        );
                        break;
                    }
                }
                q('INSERT INTO garden_plan_tasks(plan_id,task_key,completed_at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE completed_at=NOW()',
                    [$id,
                        $key
                    ]
                );
            }
        } else {
            q('DELETE FROM garden_plan_tasks WHERE plan_id=? AND task_key=?',
                [$id,
                    $key
                ]
            );
            if (gp_ready()) q('DELETE FROM garden_completed_schedule WHERE plan_id=? AND task_key=?',
                [$id,
                    $key
                ]
            );
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}

function gp_templates($p) : array {
    $rows = [['soil-prep',
            - 14,
            'Chuẩn bị đất và luống trồng'
        ],
        ['soil-check',
            - 3,
            'Kiểm tra đất hoặc giá thể'
        ],
        ['sow',
            0,
            'Gieo hạt'
        ],
        ['germination',
            7,
            'Kiểm tra hạt nảy mầm'
        ],
        ['true-leaves',
            14,
            'Kiểm tra lá thật và cây con'
        ],
        ['harden',
            23,
            'Làm quen cây với nắng và gió'
        ],
        ['transplant',
            25,
            'Dự kiến chuyển cây ra vị trí trồng'
        ],
        ['support',
            38,
            'Chuẩn bị cọc hoặc giàn'
        ],
        ['flowering',
            52,
            'Theo dõi ra hoa và độ ẩm'
        ],
        ['fruit-set',
            67,
            'Theo dõi đậu quả'
        ],
        ['first-harvest',
            gp_base_starts($p)['harvest'],
            'Bắt đầu cửa sổ thu hoạch ước tính'
        ],
        ['harvest-review',
            max(gp_base_starts($p)['harvest'],
                25 + (int) $p['harvest_max_days_after_transplant']
            ),
            'Đối chiếu giai đoạn thu hoạch'
        ]
    ];
    return array_map(fn($x) => ['key' => $x[0],
            'day' => $x[1],
            'title' => $x[2]
        ],
        $rows
    );
}

function gp_plans($uid,
    $active = true
) : array {
    return q('SELECT gp.*,v.name AS variety_name,v.harvest_min_days_after_transplant,v.harvest_max_days_after_transplant FROM garden_plans gp JOIN tomato_varieties v ON v.id=gp.variety_id WHERE gp.user_id=?' . ($active ? " AND gp.status='active'" : '') . ' ORDER BY gp.created_at DESC,gp.id DESC',
        [$uid]
    )->fetchAll();
}

function gp_owned($id,
    $uid
) {
    return q('SELECT gp.*,v.name AS variety_name,v.harvest_min_days_after_transplant,v.harvest_max_days_after_transplant FROM garden_plans gp JOIN tomato_varieties v ON v.id=gp.variety_id WHERE gp.id=? AND gp.user_id=?',
        [$id,
            $uid
        ]
    )->fetch();
}

function gp_prefs($uid) : array {
    $default = ['experience' => 'new',
        'purpose' => 'home',
        'minutes_per_day' => 15,
        'city' => '',
        'notify_tasks' => 1,
        'notify_health' => 1,
        'notify_forum' => 1
    ];
    return gp_ready() ? array_replace($default,
        q('SELECT * FROM garden_preferences WHERE user_id=?',
            [$uid]
        )->fetch() ? : []
    ) : $default;
}

function gp_tasks($p) : array {
    $done = q('SELECT task_key FROM garden_plan_tasks WHERE plan_id=?',
        [$p['id']]
    )->fetchAll(PDO::FETCH_COLUMN);
    $adj = gp_adjustment($p['id']);
    $snapshots = gp_snapshots($p['id']);
    $starts = gp_base_starts($p);
    $out = [];
    foreach (gp_templates($p) as $t) {
        $t['phase'] = gp_phase_at($starts,
            $t['day']
        );
        $t['date'] = gp_day($p['sow_date'],
            gp_task_day($t,
                $starts,
                $adj,
                $done,
                $snapshots
            )
        );
        $t['original'] = gp_day($p['sow_date'],
            $t['day']
        );
        $t['done'] = in_array($t['key'],
            $done,
            true
        );
        $out[] = $t;
    }
    return $out;
}

function gp_custom($id) : array {
    return gp_ready() ? q('SELECT * FROM garden_custom_tasks WHERE plan_id=? ORDER BY due_date,id',
        [$id]
    )->fetchAll() : [];
}

function gp_journal($id) : array {
    return gp_ready() ? q('SELECT id,entry_date,kind,note,height_cm,flowers,fruits,(photo IS NOT NULL) AS has_photo FROM garden_journal WHERE plan_id=? ORDER BY entry_date DESC,id DESC',
        [$id]
    )->fetchAll() : [];
}

function gp_kinds() : array {
    return ['growth' => 'Sinh trưởng',
        'water' => 'Tưới nước',
        'fertilizer' => 'Dinh dưỡng',
        'health' => 'Sức khỏe',
        'harvest' => 'Thu hoạch',
        'other' => 'Khác'
    ];
}

function gp_cities() : array {
    return ['hanoi' => ['Hà Nội',
            21.0285,
            105.8542
        ],
        'haiphong' => ['Hải Phòng',
            20.8449,
            106.6881
        ],
        'hue' => ['Huế',
            16.4637,
            107.5909
        ],
        'danang' => ['Đà Nẵng',
            16.0544,
            108.2022
        ],
        'dalat' => ['Đà Lạt',
            11.9404,
            108.4583
        ],
        'hcm' => ['TP. Hồ Chí Minh',
            10.8231,
            106.6297
        ],
        'cantho' => ['Cần Thơ',
            10.0452,
            105.7469
        ]
    ];
}

function gp_calendar_link($id,
    $phase = ''
) : string {
    return 'public/calendar.php?plan=' . (int) $id . ($phase ? '&phase=' . rawurlencode($phase) . '#phase-' . rawurlencode($phase) : '');
}

function gp_recommend($p) : array {
    $slug = ['soil_prep' => 'chuan-bi-dat',
        'nursery' => 'gieo-uom',
        'vegetative' => 'sinh-truong',
        'flowering' => 'ra-hoa-dau-qua',
        'fruiting' => 'ra-hoa-dau-qua',
        'harvest' => 'thu-hoach'
    ][gp_stage($p)];
    return q("SELECT p.title,p.slug,p.summary FROM posts p JOIN growth_stages s ON s.id=p.growth_stage_id WHERE p.status='published' AND s.slug=? ORDER BY p.created_at DESC LIMIT 3",
        [$slug]
    )->fetchAll();
}

function gp_notices($uid) : array {
    if (!gp_ready()) return [];
    $pref = gp_prefs($uid);
    $today = date('Y-m-d');
    $out = [];
    foreach (gp_plans($uid) as $p) {
        if ($pref['notify_tasks']) {
            $tasks = array_filter(gp_tasks($p),
                fn($t) =>!$t['done'] && $t['date'] <= $today
            );
            $custom = array_filter(gp_custom($p['id']),
                fn($t) =>!$t['completed'] && $t['due_date'] <= $today
            );
            if ($tasks || $custom) $out[] = ['key' => 'task-' . $p['id'] . '-' . $today,
                'title' => count($tasks) + count($custom) . ' công việc đến hạn hoặc quá hạn',
                'detail' => $p['title'],
                'link' => gp_calendar_link($p['id'])
            ];
            $recommended = gp_recommend($p);
            if ($recommended) {
                $r = $recommended[0];
                $out[] = ['key' => 'guide-' . $p['id'] . '-' . substr(hash('sha256',
                            $r['slug']
                        ),
                        0,
                        24
                    ),
                    'title' => 'Bài viết phù hợp giai đoạn hiện tại',
                    'detail' => $p['title'] . ' · ' . $r['title'],
                    'link' => 'public/post.php?slug=' . rawurlencode($r['slug'])
                ];
            }
        }
        if ($pref['notify_health']) foreach (q('SELECT o.id,o.observed_at,o.observation,f.due_date,f.outcome FROM garden_observations o LEFT JOIN garden_followups f ON f.observation_id=o.id WHERE o.plan_id=? AND o.user_id=? AND o.resolved_at IS NULL',
                [$p['id'],
                    $uid
                ]
            )->fetchAll() as $o) {
            $due = $o['due_date'] ?? gp_day($o['observed_at'],
                3
            );
            if ($due <= $today) $out[] = ['key' => 'health-' . $o['id'] . '-' . $due,
                'title' => 'Đến lịch kiểm tra lại dấu hiệu',
                'detail' => $p['title'] . ' · ' . excerpt($o['observation'],
                    80
                ),
                'link' => gp_calendar_link($p['id'],
                    gp_phase_at(gp_base_starts($p),
                        gp_age($p['sow_date'],
                            $o['observed_at']
                        )
                    )
                )
            ];
        }
    }
    if ($pref['notify_forum']) foreach (q('SELECT r.id,r.thread_id,t.title FROM forum_replies r JOIN forum_threads t ON t.id=r.thread_id LEFT JOIN garden_forum_follows f ON f.thread_id=t.id AND f.user_id=? WHERE r.user_id<>? AND (t.user_id=? OR (f.user_id IS NOT NULL AND r.created_at>=f.created_at)) ORDER BY r.id DESC LIMIT 50',
            [$uid,
                $uid,
                $uid
            ]
        )->fetchAll() as $r) $out[] = ['key' => 'reply-' . $r['id'],
        'title' => 'Có phản hồi cộng đồng',
        'detail' => $r['title'],
        'link' => 'public/community_thread.php?id=' . $r['thread_id'] . '#reply-' . $r['id']
    ];
    $read = q('SELECT notice_key FROM garden_notice_reads WHERE user_id=?',
        [$uid]
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($out as & $n) $n['read'] = in_array($n['key'],
        $read,
        true
    );
    unset($n);
    return $out;
}