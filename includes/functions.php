<?php require_once __DIR__.'/../config/database.php';
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function go($p){header('Location: '.BASE_URL.'/'.$p);exit;}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function check_csrf(){if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('CSRF token tidak valid');}}
function me(){return $_SESSION['user']??null;}
function login_required(){if(!me())go('login.php');}
function role_required(...$r){login_required();if(!in_array(me()['role'],$r,true)){http_response_code(403);exit('Akses ditolak');}}
function home(){return match(me()['role']??''){ 'admin'=>'admin/dashboard.php','dosen'=>'dosen/dashboard.php','mahasiswa'=>'mahasiswa/dashboard.php',default=>'login.php'};}
function notice($m){$_SESSION['notice']=$m;}
function audit($action,$table=null,$id=null){global $pdo;$s=$pdo->prepare('INSERT INTO audit_log(user_id,aktivitas,tabel_referensi,record_id,ip_address) VALUES(?,?,?,?,?)');$s->execute([me()['id']??null,$action,$table,$id,$_SERVER['REMOTE_ADDR']??null]);}
