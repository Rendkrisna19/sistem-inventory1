<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

$title='Permintaan'; $active='permintaan';

if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token']??'')){
    set_flash('error','Sesi berakhir.');
    header('Location: /inventory2/admin/permintaan.php'); exit;
  }
  $act=$_POST['act'] ?? '';

  if ($act==='create'){
    $tgl = $_POST['tgl_permintaan'] ?? date('Y-m-d');
    $stmt=mysqli_prepare($koneksi,"INSERT INTO permintaan (tgl_permintaan,id_keluar) VALUES (?,NULL)");
    mysqli_stmt_bind_param($stmt,'s',$tgl);
    $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
    $ok ? set_flash('ok','Permintaan dibuat.')
        : set_flash('error','Gagal membuat: '.$err);
    header('Location: /inventory2/admin/permintaan.php'); exit;
  }

  if ($act==='delete'){
    $id=(int)($_POST['id_permintaan'] ?? 0);
    // Cek sudah ada barang_keluar?
    $q=mysqli_query($koneksi,"SELECT COUNT(*) FROM barang_keluar WHERE id_permintaan=$id");
    $ada=(int)mysqli_fetch_row($q)[0];
    if ($ada>0){
      set_flash('error','Sudah ada barang keluar. Tidak boleh dihapus.');
    }else{
      $stmt=mysqli_prepare($koneksi,"DELETE FROM permintaan WHERE id_permintaan=?");
      mysqli_stmt_bind_param($stmt,'i',$id);
      $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
      $ok ? set_flash('ok','Permintaan dihapus.')
          : set_flash('error','Gagal menghapus: '.$err);
    }
    header('Location: /inventory2/admin/permintaan.php'); exit;
  }
}

$rows=mysqli_query($koneksi,"
  SELECT p.id_permintaan, p.tgl_permintaan, COUNT(d.id_detail) items
  FROM permintaan p
  LEFT JOIN detail_permintaan d ON d.id_permintaan=p.id_permintaan
  GROUP BY p.id_permintaan
  ORDER BY p.id_permintaan DESC
");

/* flash untuk SweetAlert */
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
        <h3 class="font-bold mb-4">Buat Permintaan</h3>
        <form method="post" action="/inventory2/admin/permintaan.php" class="space-y-3" id="formCreatePermintaan">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="create">
          <div>
            <label class="text-sm text-slate-600">Tanggal</label>
            <input type="date" name="tgl_permintaan" value="<?= date('Y-m-d') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>
          <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Simpan</button>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4"><h3 class="font-bold">Daftar Permintaan</h3></div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">ID</th><th>Tanggal</th><th>Items</th><th class="text-right w-56">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($rows)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_permintaan'] ?></td>
                  <td><?= esc($r['tgl_permintaan']) ?></td>
                  <td><?= (int)$r['items'] ?></td>
                  <td class="text-right">
                    <!-- Detail = halaman untuk mengedit item; minta konfirmasi dulu -->
                    <a  href="/inventory2/admin/permintaan_detail.php?id=<?= (int)$r['id_permintaan'] ?>"
                        class="px-3 py-1 rounded-lg bg-blue-100 text-blue-700 btn-detail"
                        data-id="<?= (int)$r['id_permintaan'] ?>">
                      <i class="fa-solid fa-list"></i> Detail
                    </a>

                    <!-- Hapus -->
                    <form method="post" action="/inventory2/admin/permintaan.php" class="inline form-delete" data-id="<?= (int)$r['id_permintaan'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id_permintaan" value="<?= (int)$r['id_permintaan'] ?>">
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
  // Toast helper
  const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 2200,
    timerProgressBar: true
  });

  // Tampilkan flash -> Toast
  const flashOk  = <?= json_encode($flash_ok) ?>;
  const flashErr = <?= json_encode($flash_error) ?>;
  if (flashOk)  Toast.fire({ icon: 'success', title: flashOk });
  if (flashErr) Toast.fire({ icon: 'error',   title: flashErr });

  // Konfirmasi sebelum masuk halaman Detail (edit item)
  document.querySelectorAll('.btn-detail').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      const href = a.getAttribute('href');
      const id   = a.getAttribute('data-id');
      Swal.fire({
        title: 'Edit permintaan?',
        html: 'Anda akan membuka <b>Detail Permintaan #' + id + '</b> untuk mengelola item.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Lanjutkan',
        cancelButtonText: 'Batal'
      }).then(res => { if(res.isConfirmed) window.location.href = href; });
    });
  });

  // Konfirmasi HAPUS
  document.querySelectorAll('.form-delete').forEach(function(f){
    const btn = f.querySelector('.btn-delete');
    btn.addEventListener('click', function(){
      const id = f.getAttribute('data-id');
      Swal.fire({
        title: 'Hapus permintaan?',
        html: 'Pastikan belum ada <b>Barang Keluar</b> terkait.<br>Hapus Permintaan <b>#'+id+'</b>?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then(res => { if(res.isConfirmed) f.submit(); });
    });
  });
</script>
p