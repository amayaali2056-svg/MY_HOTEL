<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    return $pdo;
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path=''): string {
    $base = rtrim(BASE_URL, '/');
    if ($base === '') return $path ? '/'.ltrim($path,'/') : '/';
    return $base.($path ? '/'.ltrim($path,'/') : '');
}
function redirect(string $path): never { header('Location: '.url($path)); exit; }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Invalid security token. Refresh and try again.');
    }
}
function flash(string $key, ?string $value=null): ?string {
    if ($value !== null) { $_SESSION['flash'][$key]=$value; return null; }
    $v=$_SESSION['flash'][$key] ?? null; unset($_SESSION['flash'][$key]); return $v;
}
function require_login(): void { if (empty($_SESSION['user'])) redirect('login.php'); }
function money($n): string { return APP_CURRENCY.' '.number_format((float)$n,2); }
function tr(string $key): string {
    $lang=$_SESSION['lang'] ?? 'en';
    $dict = [
      'en'=>['dashboard'=>'Dashboard','rooms'=>'Rooms','guests'=>'Guests','bookings'=>'Bookings','payments'=>'Payments','logout'=>'Logout','welcome'=>'Welcome back','total_rooms'=>'Total rooms','available'=>'Available rooms','occupied'=>'Occupied rooms','revenue'=>'Revenue','recent'=>'Recent bookings','add'=>'Add new','save'=>'Save','cancel'=>'Cancel','actions'=>'Actions','room_no'=>'Room number','type'=>'Room type','price'=>'Price / night','status'=>'Status','name'=>'Full name','phone'=>'Phone','email'=>'Email','checkin'=>'Check-in','checkout'=>'Check-out','guest'=>'Guest','room'=>'Room','amount'=>'Amount','paid'=>'Paid','balance'=>'Balance','language'=>'Language','login'=>'Sign in','password'=>'Password','no_records'=>'No records found','create_booking'=>'Create booking','record_payment'=>'Record payment','cleaning'=>'Cleaning','maintenance'=>'Maintenance','reserved'=>'Reserved','available_status'=>'Available','occupied_status'=>'Occupied','confirmed'=>'Confirmed','checked_in'=>'Checked in','checked_out'=>'Checked out','cancelled'=>'Cancelled','actions_done'=>'Action completed successfully.'],
      'so'=>['dashboard'=>'Bogga guud','rooms'=>'Qolalka','guests'=>'Martida','bookings'=>'Boos celinnada','payments'=>'Lacag-bixinta','logout'=>'Ka bax','welcome'=>'Soo dhowow','total_rooms'=>'Wadarta qolalka','available'=>'Qolal bannaan','occupied'=>'Qolal deggen','revenue'=>'Dakhliga','recent'=>'Boos celinnadii u dambeeyay','add'=>'Ku dar','save'=>'Kaydi','cancel'=>'Jooji','actions'=>'Hawlaha','room_no'=>'Lambarka qolka','type'=>'Nooca qolka','price'=>'Qiimaha / habeen','status'=>'Xaaladda','name'=>'Magaca oo buuxa','phone'=>'Telefoon','email'=>'Iimayl','checkin'=>'Soo gelid','checkout'=>'Ka bixid','guest'=>'Marti','room'=>'Qol','amount'=>'Lacagta','paid'=>'La bixiyay','balance'=>'Haraaga','language'=>'Luqad','login'=>'Gal','password'=>'Furaha sirta','no_records'=>'Wax xog ah lama helin','create_booking'=>'Samee boos celin','record_payment'=>'Diiwaangeli lacag','cleaning'=>'Nadiifin','maintenance'=>'Dayactir','reserved'=>'La sii qabsaday','available_status'=>'Bannaan','occupied_status'=>'Deggen','confirmed'=>'La xaqiijiyay','checked_in'=>'Wuu soo galay','checked_out'=>'Wuu baxay','cancelled'=>'La joojiyay','actions_done'=>'Hawsha si guul leh ayaa loo dhammeeyay.']
    ];
    return $dict[$lang][$key] ?? $key;
}
function status_label(string $s): string { return tr($s) !== $s ? tr($s) : ucfirst(str_replace('_',' ',$s)); }
