<?php
require_once __DIR__.'/../app/bootstrap.php';
if (!empty($_SESSION['user'])) redirect('dashboard.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $name=trim($_POST['name']??'');
    $email=strtolower(trim($_POST['email']??''));
    $password=$_POST['password']??'';
    $confirm=$_POST['confirm_password']??'';
    if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
        $error='Please enter your name and a valid email address. / Geli magacaaga iyo iimayl sax ah.';
    } elseif (strlen($password)<8) {
        $error='Password must be at least 8 characters. / Furaha sirta waa inuu ahaadaa ugu yaraan 8 xaraf.';
    } elseif ($password!==$confirm) {
        $error='Passwords do not match. / Furayaasha sirta isma laha.';
    } else {
        $check=$pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error='This email already has an account. / Iimaylkan akoon ayaa horay loogu sameeyay.';
        } else {
            $hash=password_hash($password,PASSWORD_DEFAULT);
            $stmt=$pdo->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'staff')");
            $stmt->execute([$name,$email,$hash]);
            session_regenerate_id(true);
            $_SESSION['user']=['id'=>(int)$pdo->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'staff'];
            redirect('dashboard.php');
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create account | Bakka Hotel</title><link rel="stylesheet" href="<?=url('assets/style.css')?>"></head><body class="login-page bakka-login"><main class="login-shell"><section class="login-visual"><div class="visual-shade"></div><div class="visual-brand"><span class="visual-mark">BH</span><div><strong>BAKKA HOTEL</strong><small>ADMIN SUITE</small></div></div><div class="visual-copy"><span class="visual-rule"></span><p>BAKKA HOTEL</p><h1>Luxury begins<br>with the <em>details.</em></h1></div><div class="visual-footer"><span>EST. 2026</span><span>Mogadishu · Somalia</span></div></section><section class="login-form-panel"><div class="login-card register-card"><div class="form-brand"><span class="brand-mark">BH</span><div><strong>BAKKA HOTEL</strong><small>ADMIN SUITE</small></div></div><p class="eyebrow">NEW ACCOUNT</p><h1>Create your account</h1><p class="muted">Join the Bakka Hotel management team.</p><?php if($error):?><div class="alert danger"><?=e($error)?></div><?php endif?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Full name</label><div class="input-wrap"><span>♙</span><input name="name" required maxlength="120" value="<?=e($_POST['name']??'')?>"></div><label>Email address</label><div class="input-wrap"><span>@</span><input type="email" name="email" required maxlength="190" value="<?=e($_POST['email']??'')?>"></div><label>Password</label><div class="input-wrap"><span>⌑</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></div><label>Confirm password</label><div class="input-wrap"><span>⌑</span><input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></div><button class="btn primary full login-submit">Create account <span>→</span></button></form><p class="muted account-link">Already registered? <a href="<?=url('login.php')?>">Sign in</a></p></div></section></main></body></html>
