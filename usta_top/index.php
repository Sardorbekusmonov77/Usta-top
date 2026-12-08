<?php
require_once "config.php";
$page = $_GET['page'] ?? 'home';
$me = user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $role = $_POST['role'] ?? 'customer';
        $name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $login = trim($_POST['login_name'] ?? $phone);
        $pass = $_POST['password'] ?? '';
        if (!in_array($role, ['customer','master']) || !$name || !$phone || strlen($pass) < 6) {
            notice("Ma'lumotlarni to'g'ri kiriting. Parol kamida 6 ta belgidan iborat bo'lsin.", "error");
            go('register');
        }
        $exists = $pdo->prepare("SELECT id FROM users WHERE phone=? OR login_name=?");
        $exists->execute([$phone,$login]);
        if ($exists->fetch()) { notice("Bu telefon yoki login oldin ro'yxatdan o'tgan.", "error"); go('register'); }
        $specialty = $role === 'master' ? trim($_POST['specialty'] ?? '') : null;
        $experience = $role === 'master' ? max(0,(int)($_POST['experience'] ?? 0)) : 0;
        $price = $role === 'master' ? max(0,(float)($_POST['price'] ?? 0)) : 0;
        $area = $role === 'master' ? trim($_POST['service_area'] ?? '') : null;
        $about = $role === 'master' ? trim($_POST['about'] ?? '') : null;
        if ($role === 'master' && (!$specialty || !$area)) { notice("Usta uchun kasb va xizmat hududini kiriting.", "error"); go('register'); }
        $approval = $role === 'master' ? 'pending' : null;
        $stmt = $pdo->prepare("INSERT INTO users(role,full_name,phone,login_name,password_hash,specialty,experience,price,service_area,about,approval) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$role,$name,$phone,$login,password_hash($pass,PASSWORD_DEFAULT),$specialty,$experience,$price,$area,$about,$approval]);
        notice($role === 'master' ? "Ro'yxatdan o'tdingiz. Admin tasdiqlashini kuting." : "Ro'yxatdan o'tish muvaffaqiyatli. Endi tizimga kiring.");
        go('login');
    }

    if ($action === 'login') {
        $identity = trim($_POST['identity'] ?? '');
        $pass = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone=? OR login_name=? LIMIT 1");
        $stmt->execute([$identity,$identity]);
        $found = $stmt->fetch();
        if (!$found || !password_verify($pass,$found['password_hash'])) {
            notice("Telefon/login yoki parol noto'g'ri.", "error"); go('login');
        }
        if ($found['role'] === 'master' && $found['approval'] !== 'approved') {
            notice($found['approval'] === 'rejected' ? "Arizangiz rad etilgan: " . ($found['rejection_reason'] ?: "Sabab ko'rsatilmagan") : "Hisobingiz admin tasdiqlashini kutmoqda.", "error");
            go('login');
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>$found['id'],'role'=>$found['role'],'name'=>$found['full_name'],'phone'=>$found['phone']];
        notice("Xush kelibsiz, " . $found['full_name'] . "!");
        go($found['role'] === 'admin' ? 'admin' : ($found['role'] === 'master' ? 'master' : 'customer'));
    }

    if ($action === 'create_order') {
        require_role('customer');
        $service = trim($_POST['service_type'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $master = (int)($_POST['master_id'] ?? 0);
        if (!$service || !$address) { notice("Xizmat turi va manzilni kiriting.", "error"); go('customer'); }
        if ($master) {
            $q = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='master' AND approval='approved'");
            $q->execute([$master]);
            if (!$q->fetch()) $master = 0;
        }
        $stmt = $pdo->prepare("INSERT INTO orders(customer_id,master_id,service_type,description,address) VALUES(?,?,?,?,?)");
        $stmt->execute([$me['id'],$master ?: null,$service,$desc,$address]);
        notice("Buyurtma yuborildi. Usta javobini kuting.");
        go('customer');
    }

    if ($action === 'order_status') {
        require_login();
        $id = (int)($_POST['order_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $q = $pdo->prepare("SELECT * FROM orders WHERE id=?");
        $q->execute([$id]); $order = $q->fetch();
        if (!$order) { notice("Buyurtma topilmadi.","error"); go('home'); }
        $allowed = false;
        if ($me['role']==='master' && (int)$order['master_id']===$me['id'] && in_array($status,['accepted','in_progress','completed'])) {
            $allowed = true;
            if ($status==='accepted' && $order['status']!=='pending') $allowed=false;
            if ($status==='in_progress' && $order['status']!=='accepted') $allowed=false;
            if ($status==='completed' && $order['status']!=='in_progress') $allowed=false;
        }
        if ($me['role']==='customer' && (int)$order['customer_id']===$me['id'] && $status==='cancelled' && $order['status']==='pending') $allowed=true;
        if ($me['role']==='admin' && in_array($status,['accepted','in_progress','completed','cancelled'])) $allowed=true;
        if ($allowed) {
            $u=$pdo->prepare("UPDATE orders SET status=? WHERE id=?"); $u->execute([$status,$id]);
            notice("Buyurtma holati yangilandi.");
        } else notice("Bu amalni bajarishga ruxsat yo'q.","error");
        go($me['role']==='master'?'master':($me['role']==='admin'?'admin':'customer'));
    }

    if ($action === 'approval') {
        require_role('admin');
        $id=(int)$_POST['master_id']; $status=$_POST['approval'];
        if (!in_array($status,['approved','rejected'])) $status='pending';
        $reason=trim($_POST['reason']??'');
        $q=$pdo->prepare("UPDATE users SET approval=?,rejection_reason=? WHERE id=? AND role='master'");
        $q->execute([$status,$status==='rejected'?$reason:null,$id]);
        notice("Usta arizasi yangilandi.");
        go('admin');
    }

    if ($action === 'message') {
        require_login();
        $orderId=(int)$_POST['order_id']; $message=trim($_POST['message']??'');
        $q=$pdo->prepare("SELECT * FROM orders WHERE id=?"); $q->execute([$orderId]); $o=$q->fetch();
        $allowed=$o && ($me['role']==='admin' || (int)$o['customer_id']===$me['id'] || (int)$o['master_id']===$me['id']);
        if ($allowed && $message!=='') {
            $s=$pdo->prepare("INSERT INTO messages(order_id,sender_id,message) VALUES(?,?,?)");
            $s->execute([$orderId,$me['id'],$message]); notice("Xabar yuborildi.");
        } else notice("Xabar yuborilmadi.","error");
        go('chat&id='.$orderId);
    }

    if ($action === 'review') {
        require_role('customer');
        $orderId=(int)$_POST['order_id']; $rating=max(1,min(5,(int)$_POST['rating'])); $comment=trim($_POST['comment']??'');
        $q=$pdo->prepare("SELECT * FROM orders WHERE id=? AND customer_id=? AND status='completed' AND master_id IS NOT NULL");
        $q->execute([$orderId,$me['id']]); $o=$q->fetch();
        if ($o) {
            try {
                $s=$pdo->prepare("INSERT INTO reviews(order_id,customer_id,master_id,rating,comment) VALUES(?,?,?,?,?)");
                $s->execute([$orderId,$me['id'],$o['master_id'],$rating,$comment]); notice("Bahoyingiz saqlandi.");
            } catch (PDOException $e) { notice("Bu buyurtmaga avval baho berilgansiz.","error"); }
        } else notice("Faqat yakunlangan buyurtmaga baho berish mumkin.","error");
        go('customer');
    }
}

function status_text($s) {
    return ['pending'=>'Kutilmoqda','accepted'=>'Qabul qilindi','in_progress'=>'Bajarilmoqda','completed'=>'Yakunlandi','cancelled'=>'Bekor qilindi'][$s] ?? $s;
}
function order_card($o, $role) {
    global $pdo;
    $id=(int)$o['id'];
    echo '<article class="order-card"><div class="row-between"><b>#'.$id.' · '.e($o['service_type']).'</b><span class="status">'.e(status_text($o['status'])).'</span></div>';
    echo '<p>'.e($o['description']).'</p><small>Manzil: '.e($o['address']).' · '.e($o['created_at']).'</small>';
    if (!empty($o['master_name'])) echo '<p>Usta: <b>'.e($o['master_name']).'</b></p>';
    if (!empty($o['customer_name'])) echo '<p>Mijoz: <b>'.e($o['customer_name']).'</b></p>';
    echo '<div class="actions"><a class="btn btn-light" href="index.php?page=chat&id='.$id.'">Chat</a>';
    if ($role==='customer' && $o['status']==='pending') {
        echo '<form method="post">'.csrf_field_hidden().'<input type="hidden" name="action" value="order_status"><input type="hidden" name="order_id" value="'.$id.'"><input type="hidden" name="status" value="cancelled"><button class="btn btn-danger">Bekor qilish</button></form>';
    }
    if ($role==='master') {
        $next=['pending'=>['accepted','Qabul qilish'],'accepted'=>['in_progress','Ishni boshlash'],'in_progress'=>['completed','Yakunlash']];
        if (isset($next[$o['status']])) echo '<form method="post"><input type="hidden" name="csrf" value="'.e($_SESSION['csrf']??'').'"><input type="hidden" name="action" value="order_status"><input type="hidden" name="order_id" value="'.$id.'"><input type="hidden" name="status" value="'.$next[$o['status']][0].'"><button class="btn">'.$next[$o['status']][1].'</button></form>';
    }
    echo '</div>';
    if ($role==='customer' && $o['status']==='completed') {
        $r=$pdo->prepare("SELECT id FROM reviews WHERE order_id=?"); $r->execute([$id]);
        if (!$r->fetch()) echo '<form method="post" class="review-form"><input type="hidden" name="csrf" value="'.e($_SESSION['csrf']??'').'"><input type="hidden" name="action" value="review"><input type="hidden" name="order_id" value="'.$id.'"><label>Baho</label><select name="rating"><option>5</option><option>4</option><option>3</option><option>2</option><option>1</option></select><input name="comment" placeholder="Fikringiz"><button class="btn btn-light">Baholash</button></form>';
    }
    echo '</article>';
}
function csrf_field_hidden() {
    return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']??'').'">';
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usta Top — Ishonchli ustalar</title><link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="logo">UT</span><span>USTA <b>TOP</b></span></a>
<nav><a href="index.php">Bosh sahifa</a><?php if($me): ?><a href="index.php?page=<?=e($me['role']==='admin'?'admin':($me['role']==='master'?'master':'customer'))?>">Kabinet</a><a href="index.php?page=logout">Chiqish</a><?php else: ?><a href="index.php?page=login">Kirish</a><a class="nav-button" href="index.php?page=register">Ro'yxatdan o'tish</a><?php endif; ?>
<select id="language" aria-label="Til"><option value="uz">UZ</option><option value="uzc">ЎЗ</option><option value="ru">RU</option></select></nav></header>
<main class="container">
<?php if(!empty($_SESSION['notice'])): $n=$_SESSION['notice']; unset($_SESSION['notice']); ?>
<div class="notice <?=e($n['type'])?>"><?=e($n['text'])?></div><?php endif; ?>

<?php if($page==='home'): ?>
<section class="hero"><div><span class="eyebrow">USTA TOP — XIZMATLAR BIR JOYDA</span><h1>Usta kerakmi?<br><em>Tez va ishonchli toping.</em></h1><p>Uy va ofis uchun malakali ustalarni toping, buyurtma bering va xizmat sifatini baholang.</p><div class="actions"><a class="btn" href="index.php?page=register">Buyurtma berish</a><a class="btn btn-light" href="index.php?page=masters">Ustalarni ko'rish</a></div></div><div class="hero-art"><div class="hero-circle">UT</div><div class="floating-card">✓ Tekshirilgan ustalar</div></div></section>
<section><div class="section-head"><div><span class="eyebrow">XIZMAT YO'NALISHLARI</span><h2>Qanday xizmat kerak?</h2></div></div><div class="service-grid">
<?php foreach(['Santexnik','Elektrik','Konditsioner','Maishiy texnika','Tozalash','Mebel ta\'miri','Payvandlash','Qurilish'] as $s): ?><a class="service" href="index.php?page=masters&service=<?=urlencode($s)?>"><span><?=['Santexnik'=>'🚿','Elektrik'=>'💡','Konditsioner'=>'❄️','Maishiy texnika'=>'🧺','Tozalash'=>'🧹','Mebel ta\'miri'=>'🪑','Payvandlash'=>'🛠️','Qurilish'=>'🏠'][$s]?></span><b><?=e($s)?></b><small>Ustalarni ko'rish →</small></a><?php endforeach; ?>
</div></section>
<section class="steps"><span class="eyebrow">QANDAY ISHLAYDI?</span><h2>Uchta oddiy qadam</h2><div class="step-grid"><div><b>01</b><h3>Xizmatni tanlang</h3><p>Kerakli yo'nalish va manzilni kiriting.</p></div><div><b>02</b><h3>Ustani tanlang</h3><p>Reyting, tajriba va narxlarni solishtiring.</p></div><div><b>03</b><h3>Ishni yakunlang</h3><p>Xizmatdan so'ng naqd to'lang va baholang.</p></div></div></section>
<section class="join"><div><h2>Usta bo'lib ishlamoqchimisiz?</h2><p>Ro'yxatdan o'ting. Admin tasdiqlagach buyurtmalarni qabul qiling.</p></div><a class="btn btn-white" href="index.php?page=register&role=master">Usta sifatida qo'shilish</a></section>

<?php elseif($page==='register'): ?>
<div class="form-wrap"><div class="form-heading"><span class="eyebrow">USTA TOP HISOBI</span><h1>Ro'yxatdan o'tish</h1><p>Mijoz yoki usta sifatida hisob yarating.</p></div>
<form method="post" class="panel"><input type="hidden" name="action" value="register"><?php csrf_field(); ?>
<label>Hisob turi</label><select name="role" id="role"><option value="customer">Mijoz</option><option value="master" <?=($_GET['role']??'')==='master'?'selected':''?>>Usta</option></select>
<label>F.I.Sh.</label><input name="full_name" required placeholder="Ism familiyangiz">
<label>Telefon raqam</label><input name="phone" required placeholder="+998 90 123 45 67">
<label>Login</label><input name="login_name" placeholder="Ixtiyoriy login (bo'sh bo'lsa telefon)">
<label>Parol</label><input type="password" name="password" minlength="6" required placeholder="Kamida 6 ta belgi">
<div id="master-fields" class="hidden"><hr><h3>Usta ma'lumotlari</h3><label>Mutaxassislik</label><input name="specialty" placeholder="Masalan: Santexnik"><label>Tajriba (yil)</label><input type="number" min="0" name="experience" value="0"><label>Xizmat narxi (so'mdan)</label><input type="number" min="0" name="price" value="0"><label>Xizmat ko'rsatadigan hudud</label><input name="service_area" placeholder="Masalan: Farg'ona shahri"><label>O'zingiz haqingizda</label><textarea name="about" placeholder="Tajriba va xizmatlaringiz"></textarea></div>
<button class="btn full">Hisob yaratish</button><p class="muted">Hisobingiz bormi? <a href="index.php?page=login">Kirish</a></p></form></div>

<?php elseif($page==='login'): ?>
<div class="form-wrap"><div class="form-heading"><span class="eyebrow">XUSH KELIBSIZ</span><h1>Tizimga kirish</h1><p>Telefon raqam yoki login orqali kiring.</p></div><form method="post" class="panel"><input type="hidden" name="action" value="login"><?php csrf_field(); ?><label>Telefon yoki login</label><input name="identity" required><label>Parol</label><input type="password" name="password" required><button class="btn full">Kirish</button><p class="muted">Hisobingiz yo'qmi? <a href="index.php?page=register">Ro'yxatdan o'ting</a></p><small>Admin demo: login <b>admin</b>, parol <b>Admin123!</b></small></form></div>

<?php elseif($page==='masters'): ?>
<section class="page-heading"><span class="eyebrow">USTALAR</span><h1>Ustalarni tanlang</h1><p>Faqat admin tasdiqlagan ustalar ro'yxati.</p></section><div class="master-grid">
<?php $service=trim($_GET['service']??''); $sql="SELECT u.*, (SELECT AVG(rating) FROM reviews r WHERE r.master_id=u.id) avg_rating, (SELECT COUNT(*) FROM reviews r WHERE r.master_id=u.id) review_count FROM users u WHERE u.role='master' AND u.approval='approved'"; $args=[]; if($service){$sql.=" AND u.specialty LIKE ?";$args[]="%$service%";} $sql.=" ORDER BY avg_rating DESC, experience DESC"; $q=$pdo->prepare($sql);$q->execute($args);$masters=$q->fetchAll(); ?>
<?php foreach($masters as $m): ?><article class="master-card"><div class="avatar"><?=e(mb_substr($m['full_name'],0,1))?></div><h3><?=e($m['full_name'])?></h3><p class="specialty"><?=e($m['specialty'])?></p><p>⭐ <?=number_format((float)$m['avg_rating'],1)?> (<?=e($m['review_count'])?>) · <?=e($m['experience'])?> yil tajriba</p><p><?=e($m['service_area'])?></p><b><?=number_format((float)$m['price'],0,'.',' ')?> so'mdan</b><?php if($me && $me['role']==='customer'): ?><a class="btn full" href="index.php?page=customer&master=<?=e($m['id'])?>">Buyurtma berish</a><?php else: ?><a class="btn full" href="index.php?page=login">Buyurtma berish</a><?php endif; ?></article><?php endforeach; ?>
<?php if(!$masters): ?><p>Hozircha mos usta topilmadi.</p><?php endif; ?></div>

<?php elseif($page==='customer'): require_role('customer'); ?>
<section class="page-heading"><span class="eyebrow">MIJOZ KABINETI</span><h1>Salom, <?=e($me['name'])?>!</h1><p>Buyurtma yarating va uning holatini kuzating.</p></section>
<div class="dashboard-grid"><form method="post" class="panel"><h2>Yangi buyurtma</h2><input type="hidden" name="action" value="create_order"><?php csrf_field(); ?><label>Xizmat turi</label><select name="service_type" required><?php foreach(['Santexnik','Elektrik','Konditsioner','Maishiy texnika','Tozalash','Mebel ta\'miri','Boshqa'] as $s): ?><option><?=e($s)?></option><?php endforeach; ?></select><label>Usta tanlash</label><select name="master_id"><option value="0">Tavsiya etilgan usta (avtomatik)</option><?php $ms=$pdo->query("SELECT id,full_name,specialty FROM users WHERE role='master' AND approval='approved' ORDER BY full_name")->fetchAll(); foreach($ms as $m): ?><option value="<?=e($m['id'])?>" <?=((int)($_GET['master']??0)===(int)$m['id'])?'selected':''?>><?=e($m['full_name'].' — '.$m['specialty'])?></option><?php endforeach; ?></select><label>Manzil</label><input name="address" required placeholder="Tuman, ko'cha, uy"><label>Muammo haqida</label><textarea name="description" placeholder="Nima xizmat kerak?"></textarea><button class="btn full">Buyurtma yuborish</button><p class="muted">To'lov xizmat tugagach ustaga naqd pulda amalga oshiriladi.</p></form><div><h2>Mening buyurtmalarim</h2><?php $q=$pdo->prepare("SELECT o.*,u.full_name master_name FROM orders o LEFT JOIN users u ON u.id=o.master_id WHERE o.customer_id=? ORDER BY o.id DESC");$q->execute([$me['id']]);$orders=$q->fetchAll(); foreach($orders as $o) order_card($o,'customer'); if(!$orders) echo '<p class="muted">Hozircha buyurtmalar yo‘q.</p>'; ?></div></div>

<?php elseif($page==='master'): require_role('master'); ?>
<?php $q=$pdo->prepare("SELECT * FROM users WHERE id=?");$q->execute([$me['id']]);$profile=$q->fetch(); ?>
<section class="page-heading"><span class="eyebrow">USTA KABINETI</span><h1>Salom, <?=e($me['name'])?>!</h1><p><?=e($profile['specialty'])?> · <?=e($profile['service_area'])?></p></section><h2>Menga kelgan buyurtmalar</h2>
<?php $q=$pdo->prepare("SELECT o.*,u.full_name customer_name FROM orders o JOIN users u ON u.id=o.customer_id WHERE o.master_id=? ORDER BY o.id DESC");$q->execute([$me['id']]);$orders=$q->fetchAll(); foreach($orders as $o) order_card($o,'master'); if(!$orders) echo '<p class="muted">Hozircha sizga biriktirilgan buyurtma yo‘q.</p>'; ?>
<div class="panel"><h3>Profil ma'lumotlari</h3><p>Telefon: <?=e($profile['phone'])?></p><p>Mutaxassislik: <?=e($profile['specialty'])?></p><p>Tajriba: <?=e($profile['experience'])?> yil</p><p>Narx: <?=e($profile['price'])?> so'mdan</p></div>

<?php elseif($page==='admin'): require_role('admin'); ?>
<section class="page-heading"><span class="eyebrow">BOSHQARUV</span><h1>Admin panel</h1><p>Ustalar va buyurtmalarni boshqaring.</p></section><h2>Usta arizalari</h2>
<div class="master-grid"><?php $pending=$pdo->query("SELECT * FROM users WHERE role='master' AND approval IN ('pending','rejected') ORDER BY created_at DESC")->fetchAll(); foreach($pending as $m): ?><article class="master-card"><h3><?=e($m['full_name'])?></h3><p><?=e($m['specialty'])?> · <?=e($m['experience'])?> yil</p><p><?=e($m['phone'])?> · <?=e($m['service_area'])?></p><p>Holat: <?=e($m['approval'])?> <?=e($m['rejection_reason'])?></p><form method="post"><input type="hidden" name="action" value="approval"><?php csrf_field(); ?><input type="hidden" name="master_id" value="<?=e($m['id'])?>"><input name="reason" placeholder="Rad etish sababi (ixtiyoriy)"><div class="actions"><button class="btn" name="approval" value="approved">Tasdiqlash</button><button class="btn btn-danger" name="approval" value="rejected">Rad etish</button></div></form></article><?php endforeach; if(!$pending) echo '<p>Yangi arizalar yo‘q.</p>'; ?></div>
<h2>Barcha buyurtmalar</h2><?php $all=$pdo->query("SELECT o.*,c.full_name customer_name,m.full_name master_name FROM orders o JOIN users c ON c.id=o.customer_id LEFT JOIN users m ON m.id=o.master_id ORDER BY o.id DESC")->fetchAll(); foreach($all as $o) order_card($o,'admin'); ?>

<?php elseif($page==='chat'): require_login(); $id=(int)($_GET['id']??0); $q=$pdo->prepare("SELECT o.*,c.full_name customer_name,m.full_name master_name FROM orders o JOIN users c ON c.id=o.customer_id LEFT JOIN users m ON m.id=o.master_id WHERE o.id=?");$q->execute([$id]);$o=$q->fetch(); $allowed=$o && ($me['role']==='admin'||(int)$o['customer_id']===$me['id']||(int)$o['master_id']===$me['id']); ?>
<?php if(!$allowed): ?><div class="panel">Bu chatga kirish huquqingiz yo'q.</div><?php else: ?><section class="page-heading"><span class="eyebrow">BUYURTMA #<?=e($id)?></span><h1>Buyurtma chati</h1><p><?=e($o['customer_name'])?> ↔ <?=e($o['master_name']??'Usta tanlanmoqda')?></p></section><div class="chat-box"><?php $q=$pdo->prepare("SELECT m.*,u.full_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE order_id=? ORDER BY m.id");$q->execute([$id]);foreach($q->fetchAll() as $msg): ?><div class="message <?=((int)$msg['sender_id']===$me['id'])?'mine':''?>"><b><?=e($msg['full_name'])?></b><p><?=nl2br(e($msg['message']))?></p><small><?=e($msg['created_at'])?></small></div><?php endforeach; ?></div><form method="post" class="chat-send"><input type="hidden" name="action" value="message"><input type="hidden" name="order_id" value="<?=e($id)?>"><?php csrf_field(); ?><input name="message" required placeholder="Xabaringizni yozing..."><button class="btn">Yuborish</button></form><?php endif; ?>

<?php elseif($page==='logout'): session_destroy(); header("Location: index.php"); exit; ?>
<?php else: ?><div class="panel"><h1>Sahifa topilmadi</h1><a href="index.php">Bosh sahifa</a></div><?php endif; ?>
</main>
<footer><div class="footer-inner"><a class="brand" href="index.php"><span class="logo">UT</span><span>USTA <b>TOP</b></span></a><p>Usta topish endi oson. To'lov xizmat tugagach naqd pulda.</p><small>© <?=date('Y')?> Usta Top</small></div></footer>
<script src="assets/app.js"></script>
</body></html>
