<?php
// Chạy CLI: php tests/garden_logic_test.php (không cần kết nối CSDL).
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../includes/garden_plus.php';
$n=0;function check($v,$message){global $n;if(!$v){fwrite(STDERR,"FAIL: $message\n");exit(1);}$n++;}
$p=['sow_date'=>'2026-01-01','harvest_min_days_after_transplant'=>60,'harvest_max_days_after_transplant'=>85,'stage_override'=>null];
check(gp_date('2024-02-29'),'leap date');check(!gp_date('2026-02-29'),'invalid date');check(!gp_date('2026-01-01x'),'strict date');check(gp_age('2026-01-01','2025-12-31')===-1,'future sowing');check(gp_day('2026-01-01',-1)==='2025-12-31','negative shift');
$starts=gp_base_starts($p);foreach([0=>'nursery',24=>'nursery',25=>'vegetative',47=>'vegetative',48=>'flowering',61=>'flowering',62=>'fruiting',84=>'fruiting',85=>'harvest'] as $day=>$phase)check(gp_stage($p,gp_day($p['sow_date'],$day))===$phase,'phase boundary '.$day);
$p['stage_override']='fruiting';check(gp_stage($p,'2026-01-10')==='fruiting','manual override');$tasks=gp_templates($p);check(count($tasks)===10&&count(array_unique(array_column($tasks,'key')))===10,'10 distinct milestones');
$t=$tasks[6];$adj=['stage'=>'flowering','shift_days'=>7];check(gp_task_day($t,$starts,$adj)===59,'adjust upcoming milestone');check(gp_task_day($tasks[5],$starts,$adj)===38,'earlier stage unchanged');check(gp_task_day($t,$starts,$adj,['flowering'])===52,'legacy completed milestone unchanged');check(gp_task_day($t,$starts,['stage'=>'flowering','shift_days'=>20],['flowering'],['flowering'=>59])===59,'snapshot preserved on second adjustment');check(gp_task_day($t,$starts,['stage'=>'flowering','shift_days'=>-10])===42,'early stage shift');check(gp_task_day($tasks[0],$starts,['stage'=>'nursery','shift_days'=>-10])===0,'never before sow');echo "PASS: $n logic checks\n";
