<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

$title='Data Barang'; $active='barang';

/* ====== ACTIONS ====== */
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token'] ?? '')){
    set_flash('error','Sesi berakhir.'); header('Location: /inventory2/admin/barang.php'); exit;
  }
  $act = $_POST['act'] ?? '';
  if ($act==='create' || $act==='update'){
    $nama = trim($_POST['nama_barang'] ?? '');
    $stok = (int)($_POST['stok'] ?? 0);
    if ($stok < 0) $stok = 0;
    $ket  = trim($_POST['keterangan'] ?? '');
    $id_satuan = ($_POST['id_satuan'] === '' ? null : (int)$_POST['id_satuan']);

    if ($nama===''){
      set_flash('error','Nama barang wajib diisi.');
      header('Location: /inventory2/admin/barang.php'); exit;
    }

    if ($act==='create'){
      if ($id_satuan === null){
        $stmt = mysqli_prepare($koneksi,"INSERT INTO barang (nama_barang, stok, keterangan, id_satuan) VALUES (?,?,?,NULL)");
        mysqli_stmt_bind_param($stmt,'sis',$nama,$stok,$ket);
      } else {
        $stmt = mysqli_prepare($koneksi,"INSERT INTO barang (nama_barang, stok, keterangan, id_satuan) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($stmt,'sisi',$nama,$stok,$ket,$id_satuan);
      }
    } else {
      $id=(int)($_POST['id_barang'] ?? 0);
      if ($id_satuan === null){
        $stmt = mysqli_prepare($koneksi,"UPDATE barang SET nama_barang=?, stok=?, keterangan=?, id_satuan=NULL WHERE id_barang=?");
        mysqli_stmt_bind_param($stmt,'sisi',$nama,$stok,$ket,$id);
      } else {
        $stmt = mysqli_prepare($koneksi,"UPDATE barang SET nama_barang=?, stok=?, keterangan=?, id_satuan=? WHERE id_barang=?");
        mysqli_stmt_bind_param($stmt,'sisii',$nama,$stok,$ket,$id_satuan,$id);
      }
    }

    $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
    $ok ? set_flash('ok', ($act==='create'?'Berhasil menambah':'Berhasil memperbarui').' barang.')
        : set_flash('error','Gagal menyimpan: '.$err);
    header('Location: /inventory2/admin/barang.php'); exit;
  }

  if ($act==='delete'){
    $id=(int)($_POST['id_barang'] ?? 0);
    $stmt=mysqli_prepare($koneksi,"DELETE FROM barang WHERE id_barang=?");
    mysqli_stmt_bind_param($stmt,'i',$id);
    $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
    $ok ? set_flash('ok','Barang dihapus.')
        : set_flash('error','Gagal menghapus: '.$err);
    header('Location: /inventory2/admin/barang.php'); exit;
  }
}

/* ====== DATA ====== */
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit = null;
if ($editId>0){
  $rs = mysqli_query($koneksi,"SELECT * FROM barang WHERE id_barang=".$editId." LIMIT 1");
  $edit = mysqli_fetch_assoc($rs);
}
$satuan = mysqli_query($koneksi,"SELECT * FROM satuan ORDER BY nama_satuan ASC");
$list = mysqli_query($koneksi,"SELECT b.*, s.nama_satuan FROM barang b LEFT JOIN satuan s ON b.id_satuan=s.id_satuan ORDER BY b.id_barang DESC");

/* Ambil flash untuk SweetAlert (jangan ditampilkan inline) */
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
        <h3 class="font-bold mb-4"><?= $edit?'Edit Barang':'Tambah Barang' ?></h3>

        <form method="post" action="/inventory2/admin/barang.php" class="space-y-3" id="formBarang">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="<?= $edit?'update':'create' ?>">
          <?php if($edit): ?><input type="hidden" name="id_barang" value="<?= (int)$edit['id_barang'] ?>"><?php endif; ?>

          <div>
            <label class="text-sm text-slate-600">Nama Barang</label>
            <input name="nama_barang" value="<?= esc($edit['nama_barang'] ?? '') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-blue-600" required>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="text-sm text-slate-600">Stok</label>
              <input type="number" min="0" name="stok" value="<?= esc($edit['stok'] ?? 0) ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
              <label class="text-sm text-slate-600">Satuan</label>
              <select name="id_satuan" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2">
                <option value="">— Pilih —</option>
                <?php while($s=mysqli_fetch_assoc($satuan)): ?>
                  <option value="<?= (int)$s['id_satuan'] ?>" <?= (isset($edit['id_satuan']) && (int)$edit['id_satuan']===(int)$s['id_satuan'])?'selected':'' ?>>
                    <?= esc($s['nama_satuan']) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>
          </div>

          <div>
            <label class="text-sm text-slate-600">Keterangan</label>
            <textarea name="keterangan" rows="3" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2"><?= esc($edit['keterangan'] ?? '') ?></textarea>
          </div>

          <div class="flex gap-2">
            <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold"><?= $edit?'Simpan':'Tambah' ?></button>
            <?php if($edit): ?><a href="/inventory2/admin/barang.php" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700">Batal</a><?php endif; ?>
          </div>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-bold">Daftar Barang</h3>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="text-left text-slate-500">
              <tr>
                <th class="py-2">ID</th><th>Nama</th><th>Satuan</th><th>Stok</th><th>Keterangan</th><th class="w-40 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($list)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_barang'] ?></td>
                  <td><?= esc($r['nama_barang']) ?></td>
                  <td><?= esc($r['nama_satuan'] ?? '-') ?></td>
                  <td><?= (int)$r['stok'] ?></td>
                  <td class="max-w-[280px] truncate" title="<?= esc($r['keterangan']) ?>"><?= esc($r['keterangan']) ?></td>
                  <td class="text-right">
                    <!-- EDIT: konfirmasi dulu -->
                    <a href="/inventory2/admin/barang.php?edit=<?= (int)$r['id_barang'] ?>"
                       class="px-3 py-1 rounded-lg bg-amber-100 text-amber-700 btn-edit"
                       data-name="<?= esc($r['nama_barang']) ?>">
                      <i class="fa-solid fa-pen"></i>
                    </a>

                    <!-- DELETE: sweetalert konfirmasi -->
                    <form action="/inventory2/admin/barang.php" method="post" class="inline form-delete" data-name="<?= esc($r['nama_barang']) ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id_barang" value="<?= (int)$r['id_barang'] ?>">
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

<?php require_once __DIR__ . '/../templates/footer.php'; ?>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  // Toast setup
  const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 2200,
    timerProgressBar: true
  });

  // Flash -> Toast
  const flashOk   = <?= json_encode($flash_ok) ?>;
  const flashErr  = <?= json_encode($flash_error) ?>;
  if (flashOk)  Toast.fire({ icon: 'success', title: flashOk });
  if (flashErr) Toast.fire({ icon: 'error',   title: flashErr });

  // Konfirmasi EDIT
  document.querySelectorAll('.btn-edit').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      const href = a.getAttribute('href');
      const name = a.getAttribute('data-name') || 'barang ini';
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
      const name = f.getAttribute('data-name') || 'item ini';
      Swal.fire({
        title: 'Hapus?',
        html: 'Anda akan menghapus <b>'+name+'</b>.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then((res)=>{ if(res.isConfirmed) f.submit(); });
    });
  });
</script>
