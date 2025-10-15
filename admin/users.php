<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

$title = 'Manajemen User';
$active = 'users';

/* === Helper hash sesuai kolom VARCHAR(30) === */
function hash30($plain){ return substr(md5($plain), 0, 30); }

/* === Unik username === */
function username_exists($koneksi, $username, $exclude_id = 0){
  $sql = "SELECT COUNT(*) FROM user WHERE username = ?" . ($exclude_id>0 ? " AND id_user<>?" : "");
  $stmt = mysqli_prepare($koneksi, $sql);
  if ($exclude_id>0) mysqli_stmt_bind_param($stmt,'si',$username,$exclude_id);
  else               mysqli_stmt_bind_param($stmt,'s',$username);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  $cnt = (int)mysqli_fetch_row($res)[0];
  mysqli_stmt_close($stmt);
  return $cnt > 0;
}

/* === Actions === */
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
  if (!csrf_verify($_POST['csrf_token'] ?? '')){
    set_flash('error','Sesi berakhir. Coba lagi.'); header('Location: /inventory2/admin/users.php'); exit;
  }

  $act = $_POST['act'] ?? '';

  if ($act === 'create'){
    $nama = trim($_POST['nama_user'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';

    if ($nama==='' || $username==='' || $password===''){
      set_flash('error','Nama, username, dan password wajib diisi.');
      header('Location: /inventory2/admin/users.php'); exit;
    }
    if (username_exists($koneksi, $username)){
      set_flash('error','Username sudah digunakan.');
      header('Location: /inventory2/admin/users.php'); exit;
    }

    $pwd = hash30($password);
    $stmt = mysqli_prepare($koneksi, "INSERT INTO user (nama_user, username, password, role) VALUES (?,?,?,?)");
    mysqli_stmt_bind_param($stmt, 'ssss', $nama, $username, $pwd, $role);
    $ok = mysqli_stmt_execute($stmt); $err = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    $ok ? set_flash('ok','User berhasil dibuat.') : set_flash('error','Gagal: '.$err);
    header('Location: /inventory2/admin/users.php'); exit;
  }

  if ($act === 'update'){
    $id = (int)($_POST['id_user'] ?? 0);
    $nama = trim($_POST['nama_user'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';

    if ($id<=0 || $nama==='' || $username===''){
      set_flash('error','Data tidak valid.'); header('Location: /inventory2/admin/users.php'); exit;
    }
    if (username_exists($koneksi, $username, $id)){
      set_flash('error','Username sudah digunakan user lain.');
      header('Location: /inventory2/admin/users.php?edit='.$id); exit;
    }

    if ($password !== ''){
      $pwd = hash30($password);
      $stmt = mysqli_prepare($koneksi, "UPDATE user SET nama_user=?, username=?, password=?, role=? WHERE id_user=?");
      mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $username, $pwd, $role, $id);
    } else {
      $stmt = mysqli_prepare($koneksi, "UPDATE user SET nama_user=?, username=?, role=? WHERE id_user=?");
      mysqli_stmt_bind_param($stmt, 'sssi', $nama, $username, $role, $id);
    }
    $ok = mysqli_stmt_execute($stmt); $err = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    $ok ? set_flash('ok','User diperbarui.') : set_flash('error','Gagal: '.$err);
    header('Location: /inventory2/admin/users.php'); exit;
  }

  if ($act === 'delete'){
    $id = (int)($_POST['id_user'] ?? 0);
    if ($id === (int)($_SESSION['user']['id'] ?? 0)){
      set_flash('error','Tidak bisa menghapus akun sendiri.');
      header('Location: /inventory2/admin/users.php'); exit;
    }
    // Cegah menghapus admin terakhir
    $q = mysqli_query($koneksi, "SELECT role FROM user WHERE id_user=$id");
    $row = mysqli_fetch_assoc($q);
    if ($row && $row['role']==='admin'){
      $c = mysqli_query($koneksi, "SELECT COUNT(*) FROM user WHERE role='admin'");
      $n = (int)mysqli_fetch_row($c)[0];
      if ($n <= 1){
        set_flash('error','Tidak bisa menghapus admin terakhir.');
        header('Location: /inventory2/admin/users.php'); exit;
      }
    }
    $stmt = mysqli_prepare($koneksi, "DELETE FROM user WHERE id_user=?");
    mysqli_stmt_bind_param($stmt,'i',$id);
    $ok = mysqli_stmt_execute($stmt); $err = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    $ok ? set_flash('ok','User dihapus.') : set_flash('error','Gagal: '.$err);
    header('Location: /inventory2/admin/users.php'); exit;
  }
}

/* === Data untuk tampilan === */
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editRow = null;
if ($editId>0){
  $rs = mysqli_query($koneksi, "SELECT * FROM user WHERE id_user=$editId LIMIT 1");
  $editRow = mysqli_fetch_assoc($rs);
}
$list = mysqli_query($koneksi, "SELECT id_user,nama_user,username,role FROM user ORDER BY id_user DESC");

/* Flash utk SweetAlert */
$flash_error = get_flash('error');
$flash_ok    = get_flash('ok');

/* === View === */
require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar.php';
?>
<div class="flex-1 flex flex-col w-full">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a href="/inventory2/auth/logout.php" class="text-sm text-red-600">Logout</a>
  </header>

  <main class="p-6 grid lg:grid-cols-3 gap-6">
    <!-- Form -->
    <section class="lg:col-span-1">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <h3 class="font-bold mb-4"><?= $editRow ? 'Edit User' : 'Tambah User' ?></h3>

        <form method="post" action="/inventory2/admin/users.php" class="space-y-3" autocomplete="off" id="formUser">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="<?= $editRow ? 'update' : 'create' ?>">
          <?php if($editRow): ?><input type="hidden" name="id_user" value="<?= (int)$editRow['id_user'] ?>"><?php endif; ?>

          <div>
            <label class="text-sm text-slate-600">Nama</label>
            <input name="nama_user" value="<?= esc($editRow['nama_user'] ?? '') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>
          <div>
            <label class="text-sm text-slate-600">Username</label>
            <input name="username" value="<?= esc($editRow['username'] ?? '') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>
          <div>
            <label class="text-sm text-slate-600"><?= $editRow ? 'Password (kosongkan jika tidak diganti)' : 'Password' ?></label>
            <input type="password" name="password" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" <?= $editRow ? '' : 'required' ?>>
          </div>
          <div>
            <label class="text-sm text-slate-600">Role</label>
            <select name="role" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2">
              <option value="staff" <?= ($editRow['role'] ?? '')==='staff'?'selected':'' ?>>Staff</option>
              <option value="admin" <?= ($editRow['role'] ?? '')==='admin'?'selected':'' ?>>Admin</option>
            </select>
          </div>
          <div class="flex gap-2">
            <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold"><?= $editRow?'Simpan':'Tambah' ?></button>
            <?php if($editRow): ?><a href="/inventory2/admin/users.php" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700">Batal</a><?php endif; ?>
          </div>
        </form>
      </div>
    </section>

    <!-- List -->
    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-bold">Daftar User</h3>
        </div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500">
              <tr><th class="py-2">ID</th><th>Nama</th><th>Username</th><th>Role</th><th class="text-right w-48">Aksi</th></tr>
            </thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($list)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_user'] ?></td>
                  <td><?= esc($r['nama_user']) ?></td>
                  <td><?= esc($r['username']) ?></td>
                  <td><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs <?= $r['role']==='admin'?'bg-indigo-100 text-indigo-700':'bg-emerald-100 text-emerald-700' ?>">
                    <?= esc(ucfirst($r['role'])) ?></span></td>
                  <td class="text-right">
                    <a href="/inventory2/admin/users.php?edit=<?= (int)$r['id_user'] ?>"
                       class="px-3 py-1 rounded-lg bg-amber-100 text-amber-700 btn-edit"
                       data-name="<?= esc($r['nama_user']) ?>">
                      <i class="fa-solid fa-pen"></i>
                    </a>

                    <form action="/inventory2/admin/users.php" method="post" class="inline form-delete" data-name="<?= esc($r['nama_user']) ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id_user" value="<?= (int)$r['id_user'] ?>">
                      <button type="button" class="px-3 py-1 rounded-lg bg-rose-100 text-rose-700 btn-delete">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>
</div>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // Toast helper
  const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 2200,
    timerProgressBar: true
  });

  // Flash -> Toast
  const flashOk  = <?= json_encode($flash_ok) ?>;
  const flashErr = <?= json_encode($flash_error) ?>;
  if (flashOk)  Toast.fire({ icon: 'success', title: flashOk });
  if (flashErr) Toast.fire({ icon: 'error',   title: flashErr });

  // Konfirmasi HAPUS
  document.querySelectorAll('.form-delete').forEach(function(f){
    const btn = f.querySelector('.btn-delete');
    btn.addEventListener('click', function(){
      const name = f.getAttribute('data-name') || 'user ini';
      Swal.fire({
        title: 'Hapus user?',
        html: 'Anda akan menghapus <b>'+name+'</b>.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then((res)=>{ if(res.isConfirmed) f.submit(); });
    });
  });

  // Konfirmasi sebelum EDIT
  document.querySelectorAll('.btn-edit').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      const href = a.getAttribute('href');
      const name = a.getAttribute('data-name') || 'user ini';
      Swal.fire({
        title: 'Edit data?',
        html: 'Anda akan mengedit <b>'+name+'</b>.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Lanjutkan',
        cancelButtonText: 'Batal'
      }).then((res)=>{ if(res.isConfirmed) window.location.href = href; });
    });
  });
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
