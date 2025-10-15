<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

$title='Data Supplier'; $active='supplier';

/* ACTIONS */
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token'] ?? '')){
    set_flash('error','Sesi berakhir.'); header('Location: /inventory2/admin/supplier.php'); exit;
  }
  $act = $_POST['act'] ?? '';
  if ($act==='create' || $act==='update'){
    $nama = trim($_POST['nama_supplier'] ?? '');
    $email= trim($_POST['email'] ?? '');
    $telp = trim($_POST['no_telp'] ?? '');

    if ($nama===''){
      set_flash('error','Nama supplier wajib diisi.');
      header('Location: /inventory2/admin/supplier.php'); exit;
    }
    if ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)){
      set_flash('error','Email tidak valid.');
      header('Location: /inventory2/admin/supplier.php'); exit;
    }
    if ($telp!=='' && !preg_match('/^[0-9+]{6,13}$/',$telp)){
      set_flash('error','No. telp harus angka/+, 6–13 digit.');
      header('Location: /inventory2/admin/supplier.php'); exit;
    }

    if ($act==='create'){
      $stmt = mysqli_prepare($koneksi,"INSERT INTO supplier (nama_supplier,email,no_telp) VALUES (?,?,?)");
      mysqli_stmt_bind_param($stmt,'sss',$nama,$email,$telp);
    } else {
      $id=(int)($_POST['id_supplier'] ?? 0);
      $stmt = mysqli_prepare($koneksi,"UPDATE supplier SET nama_supplier=?, email=?, no_telp=? WHERE id_supplier=?");
      mysqli_stmt_bind_param($stmt,'sssi',$nama,$email,$telp,$id);
    }
    $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
    $ok? set_flash('ok', $act==='create'?'Supplier ditambahkan.':'Supplier diperbarui.')
       : set_flash('error','Gagal menyimpan: '.$err);
    header('Location: /inventory2/admin/supplier.php'); exit;
  }

  if ($act==='delete'){
    $id=(int)($_POST['id_supplier'] ?? 0);
    $stmt=mysqli_prepare($koneksi,"DELETE FROM supplier WHERE id_supplier=?");
    mysqli_stmt_bind_param($stmt,'i',$id);
    $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
    $ok? set_flash('ok','Supplier dihapus. (PO terkait ikut terhapus karena ON DELETE CASCADE)')
       : set_flash('error','Gagal menghapus: '.$err);
    header('Location: /inventory2/admin/supplier.php'); exit;
  }
}

/* DATA */
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit = null;
if ($editId>0){
  $rs = mysqli_query($koneksi,"SELECT * FROM supplier WHERE id_supplier=".$editId." LIMIT 1");
  $edit = mysqli_fetch_assoc($rs);
}
$list = mysqli_query($koneksi,"SELECT * FROM supplier ORDER BY id_supplier DESC");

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
        <h3 class="font-bold mb-4"><?= $edit?'Edit Supplier':'Tambah Supplier' ?></h3>

        <form method="post" action="/inventory2/admin/supplier.php" class="space-y-3" id="formSupplier">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="<?= $edit?'update':'create' ?>">
          <?php if($edit): ?><input type="hidden" name="id_supplier" value="<?= (int)$edit['id_supplier'] ?>"><?php endif; ?>

          <div>
            <label class="text-sm text-slate-600">Nama Supplier</label>
            <input name="nama_supplier" value="<?= esc($edit['nama_supplier'] ?? '') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-blue-600" required>
          </div>

          <div>
            <label class="text-sm text-slate-600">Email</label>
            <input name="email" type="email" value="<?= esc($edit['email'] ?? '') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2">
          </div>

          <div>
            <label class="text-sm text-slate-600">No. Telp</label>
            <input name="no_telp" value="<?= esc($edit['no_telp'] ?? '') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" maxlength="13" pattern="[0-9+]{6,13}" title="Hanya angka atau +, 6–13 digit">
          </div>

          <div class="flex gap-2">
            <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold"><?= $edit?'Simpan':'Tambah' ?></button>
            <?php if($edit): ?>
              <a href="/inventory2/admin/supplier.php" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4"><h3 class="font-bold">Daftar Supplier</h3></div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">ID</th><th>Nama</th><th>Email</th><th>Telp</th><th class="w-44 text-right">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($list)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_supplier'] ?></td>
                  <td><?= esc($r['nama_supplier']) ?></td>
                  <td><?= esc($r['email']) ?></td>
                  <td><?= esc($r['no_telp']) ?></td>
                  <td class="text-right">
                    <a href="/inventory2/admin/supplier.php?edit=<?= (int)$r['id_supplier'] ?>"
                       class="px-3 py-1 rounded-lg bg-amber-100 text-amber-700 btn-edit"
                       data-name="<?= esc($r['nama_supplier']) ?>">
                      <i class="fa-solid fa-pen"></i>
                    </a>

                    <form action="/inventory2/admin/supplier.php" method="post" class="inline form-delete" data-name="<?= esc($r['nama_supplier']) ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id_supplier" value="<?= (int)$r['id_supplier'] ?>">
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
      const name = f.getAttribute('data-name') || 'supplier ini';
      Swal.fire({
        title: 'Hapus?',
        html: 'Anda akan menghapus <b>'+name+'</b>.<br><small>PO terkait akan ikut terhapus (ON DELETE CASCADE).</small>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then((res)=>{
        if(res.isConfirmed){ f.submit(); }
      });
    });
  });

  // Konfirmasi sebelum EDIT
  document.querySelectorAll('.btn-edit').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      const href = a.getAttribute('href');
      const name = a.getAttribute('data-name') || 'supplier ini';
      Swal.fire({
        title: 'Edit data?',
        html: 'Anda akan mengedit <b>'+name+'</b>.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Lanjutkan',
        cancelButtonText: 'Batal'
      }).then((res)=>{
        if(res.isConfirmed){ window.location.href = href; }
      });
    });
  });
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
