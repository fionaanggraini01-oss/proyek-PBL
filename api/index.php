<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();

function reply(array $data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function input(): array {
    $body = json_decode((string)file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}
function user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $q = db()->prepare('SELECT id,name,email,role,created_at FROM users WHERE id=?');
    $q->execute([$_SESSION['user_id']]);
    return $q->fetch() ?: null;
}
function needUser(): array {
    $u = user();
    if (!$u) reply(['ok'=>false,'error'=>'Sesi berakhir. Silakan masuk kembali.'], 401);
    return $u;
}
function needAdmin(): array {
    $u = needUser();
    if ($u['role'] !== 'admin') reply(['ok'=>false,'error'=>'Akses khusus admin.'], 403);
    return $u;
}
function publicUser(array $u): array {
    return ['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role'],'createdAt'=>substr((string)$u['created_at'],0,10)];
}
function textLength(string $value): int { return preg_match_all('/./us', $value, $m) ?: 0; }
function clipText(string $value, int $limit): string {
    $chars = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
    return $chars === false ? substr($value, 0, $limit) : implode('', array_slice($chars, 0, $limit));
}
function dataFor(int $id): array {
    $pdo = db();
    $state=$pdo->prepare('SELECT garden_initialized FROM users WHERE id=?'); $state->execute([$id]);
    $initialized=(bool)$state->fetchColumn();
    $q = $pdo->prepare('SELECT id,name,icon FROM categories WHERE user_id=? ORDER BY id'); $q->execute([$id]);
    $categories = array_map(fn($r)=>['id'=>$r['id'],'name'=>$r['name'],'icon'=>$r['icon']], $q->fetchAll());
    $q = $pdo->prepare('SELECT id,name,category_id,location,planted_at,condition_text,emoji FROM plants WHERE user_id=? ORDER BY id'); $q->execute([$id]);
    $plants = array_map(fn($r)=>['id'=>$r['id'],'name'=>$r['name'],'categoryId'=>$r['category_id'],'location'=>$r['location'],'plantedAt'=>$r['planted_at'],'condition'=>$r['condition_text'],'emoji'=>$r['emoji']], $q->fetchAll());
    $q = $pdo->prepare('SELECT id,name,description FROM care_types WHERE user_id=? ORDER BY id'); $q->execute([$id]);
    $careTypes = array_map(fn($r)=>['id'=>$r['id'],'name'=>$r['name'],'desc'=>$r['description']], $q->fetchAll());
    $q = $pdo->prepare('SELECT id,care_date,plant_id,type_id,note FROM care_logs WHERE user_id=? ORDER BY care_date DESC,id'); $q->execute([$id]);
    $logs = array_map(fn($r)=>['id'=>$r['id'],'date'=>$r['care_date'],'plantId'=>$r['plant_id'],'typeId'=>$r['type_id'],'note'=>$r['note']], $q->fetchAll());
    return ['categories'=>$categories,'plants'=>$plants,'careTypes'=>$careTypes,'logs'=>$logs,'_initialized'=>$initialized];
}
function saveGarden(int $id, array $d): void {
    foreach (['categories','plants','careTypes','logs'] as $key) if (!isset($d[$key]) || !is_array($d[$key])) throw new InvalidArgumentException('Format data kebun tidak valid.');
    $pdo=db(); $pdo->beginTransaction();
    try {
        foreach (['care_logs','plants','categories','care_types'] as $table) { $s=$pdo->prepare("DELETE FROM $table WHERE user_id=?"); $s->execute([$id]); }
        $s=$pdo->prepare('INSERT INTO categories(id,user_id,name,icon) VALUES(?,?,?,?)');
        foreach ($d['categories'] as $r) $s->execute([(string)$r['id'],$id,clipText(trim((string)$r['name']),60),clipText((string)($r['icon']??'🌱'),6)]);
        $s=$pdo->prepare('INSERT INTO care_types(id,user_id,name,description) VALUES(?,?,?,?)');
        foreach ($d['careTypes'] as $r) $s->execute([(string)$r['id'],$id,clipText(trim((string)$r['name']),60),clipText(trim((string)($r['desc']??'')),255)]);
        $s=$pdo->prepare('INSERT INTO plants(id,user_id,category_id,name,location,planted_at,condition_text,emoji) VALUES(?,?,?,?,?,?,?,?)');
        foreach ($d['plants'] as $r) $s->execute([(string)$r['id'],$id,(string)$r['categoryId'],clipText(trim((string)$r['name']),100),clipText(trim((string)$r['location']),120),(string)$r['plantedAt'],(string)$r['condition'],clipText((string)($r['emoji']??'🌱'),6)]);
        $s=$pdo->prepare('INSERT INTO care_logs(id,user_id,plant_id,type_id,care_date,note) VALUES(?,?,?,?,?,?)');
        foreach ($d['logs'] as $r) $s->execute([(string)$r['id'],$id,(string)$r['plantId'],(string)$r['typeId'],(string)$r['date'],clipText(trim((string)$r['note']),1000)]);
        $state=$pdo->prepare('UPDATE users SET garden_initialized=1 WHERE id=?'); $state->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

try {
    $in=input(); $action=(string)($in['action']??''); $pdo=db();
    switch ($action) {
        case 'session': $u=user(); reply(['ok'=>true,'data'=>$u?publicUser($u):null]);
        case 'login':
            $email=strtolower(trim((string)($in['email']??''))); $pass=(string)($in['password']??'');
            $q=$pdo->prepare('SELECT id,password_hash FROM users WHERE email=?'); $q->execute([$email]); $row=$q->fetch();
            if (!$row || !password_verify($pass,$row['password_hash'])) reply(['ok'=>false,'error'=>'Email atau kata sandi salah.'],401);
            session_regenerate_id(true); $_SESSION['user_id']=(int)$row['id']; reply(['ok'=>true,'data'=>publicUser(user())]);
        case 'logout': $_SESSION=[]; session_destroy(); reply(['ok'=>true]);
        case 'register':
            $v=$in['user']??[]; $name=trim((string)($v['name']??'')); $email=strtolower(trim((string)($v['email']??''))); $pass=(string)($v['password']??'');
            if (textLength($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<6) reply(['ok'=>false,'error'=>'Nama, email, atau kata sandi tidak valid.'],422);
            try { $s=$pdo->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'pengguna')"); $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]); }
            catch (PDOException $e) { if ($e->getCode()==='23000') reply(['ok'=>false,'error'=>'Email sudah terdaftar.'],409); throw $e; }
            $_SESSION['user_id']=(int)$pdo->lastInsertId(); reply(['ok'=>true,'data'=>publicUser(user())],201);
        case 'data_get': $u=needUser(); reply(['ok'=>true,'data'=>dataFor((int)$u['id'])]);
        case 'data_save': $u=needUser(); saveGarden((int)$u['id'],$in['data']??[]); reply(['ok'=>true]);
        case 'data_reset': $u=needUser(); saveGarden((int)$u['id'],$in['data']??[]); reply(['ok'=>true,'data'=>dataFor((int)$u['id'])]);
        case 'users': needAdmin(); $rows=$pdo->query('SELECT id,name,email,role,created_at FROM users ORDER BY created_at DESC')->fetchAll(); reply(['ok'=>true,'data'=>array_map('publicUser',$rows)]);
        case 'user_find': needAdmin(); $s=$pdo->prepare('SELECT id,name,email,role,created_at FROM users WHERE email=?'); $s->execute([strtolower(trim((string)($in['email']??'')))]); $r=$s->fetch(); reply(['ok'=>true,'data'=>$r?publicUser($r):null]);
        case 'user_add':
            needAdmin(); $v=$in['user']??[]; $name=trim((string)($v['name']??'')); $email=strtolower(trim((string)($v['email']??''))); $pass=(string)($v['password']??''); $role=($v['role']??'')==='admin'?'admin':'pengguna';
            if(textLength($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<6) reply(['ok'=>false,'error'=>'Data pengguna tidak valid.'],422);
            try{$s=$pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');$s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT),$role]);}
            catch(PDOException $e){if($e->getCode()==='23000')reply(['ok'=>false,'error'=>'Email sudah terdaftar.'],409);throw $e;} reply(['ok'=>true]);
        case 'user_update':
            needAdmin(); $email=strtolower(trim((string)($in['email']??''))); $p=$in['patch']??[]; if(!is_array($p))reply(['ok'=>false,'error'=>'Data pengguna tidak valid.'],422); $s=$pdo->prepare('SELECT id,role FROM users WHERE email=?');$s->execute([$email]);$old=$s->fetch(); if(!$old)reply(['ok'=>false,'error'=>'Pengguna tidak ditemukan.'],404);
            $name=trim((string)($p['name']??'')); $password=(string)($p['password']??''); if(textLength($name)<2 || ($password!=='' && strlen($password)<6))reply(['ok'=>false,'error'=>'Nama minimal 2 karakter dan kata sandi minimal 6 karakter.'],422);
            $role=($p['role']??$old['role'])==='admin'?'admin':'pengguna'; if($old['role']==='admin' && $role!=='admin' && (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()<=1)reply(['ok'=>false,'error'=>'Admin terakhir tidak dapat dihapus.'],409);
            $sets=['name=?','role=?'];$args=[$name,$role]; if($password!==''){$sets[]='password_hash=?';$args[]=password_hash($password,PASSWORD_DEFAULT);} $args[]=$old['id'];$s=$pdo->prepare('UPDATE users SET '.implode(',',$sets).' WHERE id=?');$s->execute($args);reply(['ok'=>true]);
        case 'user_delete':
            needAdmin();$email=strtolower(trim((string)($in['email']??'')));$s=$pdo->prepare('SELECT id,role FROM users WHERE email=?');$s->execute([$email]);$target=$s->fetch();if(!$target)reply(['ok'=>false,'error'=>'Pengguna tidak ditemukan.'],404);
            if((int)$target['id']===(int)$_SESSION['user_id'])reply(['ok'=>false,'error'=>'Akun yang sedang digunakan tidak dapat dihapus.'],409);
            if($target['role']==='admin'&&(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()<=1)reply(['ok'=>false,'error'=>'Admin terakhir tidak dapat dihapus.'],409);
            $s=$pdo->prepare('DELETE FROM users WHERE id=?');$s->execute([$target['id']]);reply(['ok'=>true]);
        default: reply(['ok'=>false,'error'=>'Aksi API tidak dikenal.'],404);
    }
} catch (InvalidArgumentException $e) { reply(['ok'=>false,'error'=>$e->getMessage()],422); }
catch (Throwable $e) { error_log((string)$e); reply(['ok'=>false,'error'=>'Terjadi kesalahan server. Periksa MySQL dan konfigurasi api/config.php.'],500); }
