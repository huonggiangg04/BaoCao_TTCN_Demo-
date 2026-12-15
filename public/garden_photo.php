<?php
require_once __DIR__.'/../includes/garden_plus.php';
$u=current_user();if(!$u||!gp_ready()){http_response_code(404);exit;}
$row=q('SELECT j.photo,j.photo_mime FROM garden_journal j JOIN garden_plans p ON p.id=j.plan_id WHERE j.id=? AND p.user_id=?',[(int)($_GET['id']??0),$u['id']])->fetch();
if(!$row||!$row['photo']||!in_array($row['photo_mime'],['image/jpeg','image/png','image/webp','image/gif'],true)){http_response_code(404);exit;}
header('Content-Type: '.$row['photo_mime']);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');echo $row['photo'];
