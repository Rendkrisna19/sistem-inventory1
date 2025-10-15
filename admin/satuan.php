<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

$title = 'Data Satuan';
$active = 'satuan';

/* ====== ACTIONS ====== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    set_flash('error','Sesi berakhir. Coba lagi.');
    header('Location: /inventory2/admin/satuan.php'); exit;
  }

  $act = $_POST['act'] ?? '';
  if ($act === 'create') {
    $nama = trim($_POST['nama_satuan'] ?? '');
    if ($nama === '') {
      set_flash('error','Nama satuan wajib diisi.');
    } else {
      $stmt = mysqli_prepare($koneksi, "INSERT INTO satuan (nama_satuan) VALUES (?)");
      mysqli_stmt_bind_param($stmt,'s',$nama);
      $ok = mysqli_stmt_execute($stmt); $err = mysqli_stmt_error($stmt);
      mysqli_stmt_close($stmt);
      $ok ? set_flash('ok','Satuan ditambahkan.')
          : set_flash('error','Gagal menambah: '.$err);
    }
    header('Location: /inventory2/admin/satuan.php'); exit;
  }

  if ($act === 'update') {
    $id = (int)($_POST['id_satuan'] ?? 0);
    $nama = trim($_POST['nama_satuan'] ?? '');
    if ($id<=0 || $nama==='') {
      set_flash('error','Data tidak valid.');
    } else {
      $stmt = mysqli_prepare($koneksi, "UPDATE satuan SET nama_satuan=? WHERE id_satuan=?");
      mysqli_stmt_bind_param($stmt,'si',$nama,$id);
      $ok = mysqli_stmt_execute($stmt); $err = mysqli_stmt_error($stmt);
      mysqli_stmt_close($stmt);
      $ok ? set_flash('ok','Satuan diperbarui.')
          : set_flash('error','Gagal memperbarui: '.$err);
    }
    header('Location: /inventory2/admin/satuan.php'); exit;
  }

  if ($act === 'delete') {
    $id = (int)($_POST['id_satuan'] ?? 0);
    if ($id<=0) {
      set_flash('error','ID tidak valid.');
    } else {
      $stmt = mysqli_prepare($koneksi, "DELETE FROM satuan WHERE id_satuan=?");
      mysqli_stmt_bind_param($stmt,'i',$id);
      $ok = mysqli_stmt_execute($stmt); $err = mysqli_stmt_error($stmt);
      mysqli_stmt_close($stmt);
      $ok ? set_flash('ok','Satuan dihapus. Barang terkait akan id_satuan=NULL.')
          : set_flash('error','Gagal menghapus: '.$err);
    }
    header('Location: /inventory2/admin/satuan.php'); exit;
  }
}

/* ====== DATA ====== */
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editRow = null;
if ($editId>0){
  $rs = mysqli_query($koneksi,"SELECT * FROM satuan WHERE id_satuan=".$editId." LIMIT 1");
  $editRow = mysqli_fetch_assoc($rs);
}
$list = mysqli_query($koneksi,"SELECT * FROM satuan ORDER BY id_satuan DESC");

/* Flash utk SweetAlert */
$flash_error = get_flash('error');
$flash_ok    = get_flash('ok');

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar.php';
?>
<div class="flex-1 flex flex-col w-full">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a class="text-sm text-red-600" href="/inventory2/auth/logout.php">Logout</a>
  </header>

  <main class="p-6 grid lg:grid-cols-3 gap-6">
    <section class="lg:col-span-1">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <h3 class="font-bold mb-4"><?= $editRow?'Edit Satuan':'Tambah Satuan' ?></h3>

        <form method="post" action="/inventory2/admin/satuan.php" class="space-y-3" id="formSatuan">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <?php if($editRow): ?><input type="hidden" name="id_satuan" value="<?= (int)$editRow['id_satuan'] ?>"><?php endif; ?>
          <input type="hidden" name="act" value="<?= $editRow?'update':'create' ?>">

          <div>
            <label class="text-sm text-slate-600">Nama Satuan</label>
            <input name="nama_satuan" value="<?= esc($editRow['nama_satuan'] ?? '') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-blue-600" required>
          </div>

          <div class="flex gap-2">
            <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold"><?= $editRow?'Simpan':'Tambah' ?></button>
            <?php if($editRow): ?>
              <a href="/inventory2/admin/satuan.php" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-bold">Daftar Satuan</h3>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="text-left text-slate-500">
              <tr><th class="py-2">ID</th><th>Nama Satuan</th><th class="w-40 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($list)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_satuan'] ?></td>
                  <td><?= esc($r['nama_satuan']) ?></td>
                  <td class="text-right">
                    <!-- EDIT: tambah konfirmasi SweetAlert -->
                    <a href="/inventory2/admin/satuan.php?edit=<?= (int)$r['id_satuan'] ?>"
                       class="px-3 py-1 rounded-lg bg-amber-100 text-amber-700 btn-edit"
                       data-name="<?= esc($r['nama_satuan']) ?>">
                      <i class="fa-solid fa-pen"></i>
                    </a>

                    <!-- DELETE -->
                    <form action="/inventory2/admin/satuan.php" method="post" class="inline form-delete" data-name="<?= esc($r['nama_satuan']) ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id_satuan" value="<?= (int)$r['id_satuan'] ?>">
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

  // Konfirmasi EDIT
  document.querySelectorAll('.btn-edit').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      const href = a.getAttribute('href');
      const name = a.getAttribute('data-name') || 'satuan ini';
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

  // Konfirmasi HAPUS
  document.querySelectorAll('.form-delete').forEach(function(f){
    const btn = f.querySelector('.btn-delete');
    btn.addEventListener('click', function(){
      const name = f.getAttribute('data-name') || 'satuan ini';
      Swal.fire({
        title: 'Hapus?',
        html: 'Anda akan menghapus <b>'+name+'</b>.<br><small>Barang terkait akan otomatis id_satuan = NULL.</small>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then((res)=>{ if(res.isConfirmed) f.submit(); });
    });
  });
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
