<?php
require_once __DIR__ . '/config/db.php';

$cek = mysqli_query($koneksi, "SELECT 1 FROM user WHERE username='admin' LIMIT 1");
if ($cek && mysqli_num_rows($cek) > 0) {
  echo "<h3>✅ Admin sudah ada.</h3><p><a href='".esc(url('auth/login.php'))."'>→ Ke halaman login</a></p>";
  exit;
}

$nama='Administrator'; $username='admin'; $role='admin';
$pwd = substr(md5('admin123'), 0, 30); // muat di VARCHAR(30)

$stmt = mysqli_prepare($koneksi, "INSERT INTO user (nama_user, username, password, role) VALUES (?,?,?,?)");
mysqli_stmt_bind_param($stmt, 'ssss', $nama, $username, $pwd, $role);
$ok = mysqli_stmt_execute($stmt); $err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

if($ok){
  echo "<h3>🎉 Admin dibuat.</h3><p><b>Username:</b> admin<br><b>Password:</b> admin123</p>";
  echo "<p><a href='".esc(url('auth/login.php'))."'>→ Login sekarang</a></p>";
}else{
  echo "<h3>❌ Gagal:</h3><pre>".esc($err)."</pre>";
}
