<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: '.url('auth/login.php')); exit;
}
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
  set_flash('error','Sesi berakhir. Silakan coba lagi.');
  header('Location: '.url('auth/login.php')); exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username==='' || $password===''){
  set_flash('error','Username dan password wajib diisi.');
  header('Location: '.url('auth/login.php')); exit;
}

$sql = "SELECT id_user, nama_user, username, password, role FROM user WHERE username = ? LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$hashInput = substr(md5($password), 0, 30); // cocok dengan kolom VARCHAR(30)
$ok = $user && hash_equals(strtolower($user['password']), strtolower($hashInput));

if(!$ok){
  set_flash('error','Username atau password salah.');
  header('Location: '.url('auth/login.php')); exit;
}

/* Normalisasi role:
   - 'kasir' lama -> dianggap 'staff'
   - hanya izinkan 'admin' atau 'staff' */
$role = strtolower(trim($user['role'] ?? ''));
if ($role === 'kasir') { $role = 'staff'; }
if (!in_array($role, ['admin','staff'], true)) {
  set_flash('error','Role pengguna tidak dikenal.');
  header('Location: '.url('auth/login.php')); exit;
}

$_SESSION['user'] = [
  'id'       => (int)$user['id_user'],
  'name'     => $user['nama_user'],
  'username' => $user['username'],
  'role'     => $role,
];

$target = $role === 'admin' ? 'admin/index.php' : 'staff/index.php';
header('Location: '.url($target));
exit;
