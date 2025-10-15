<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

$title='Barang Keluar'; $active='barang_keluar';

/* ===========================
   Helper: cek stok saja (tanpa update)
   =========================== */
function checkStock($koneksi,$id_barang,$qty){
  $id=(int)$id_barang; $q=max(0,(int)$qty);
  if ($q <= 0) return ['ok'=>false,'msg'=>'Qty tidak valid'];
  $res = mysqli_query($koneksi,"SELECT IFNULL(stok,0) FROM barang WHERE id_barang=$id");
  if (!$res) return ['ok'=>false,'msg'=>'Gagal cek stok.'];
  $stok = (int)mysqli_fetch_row($res)[0];
  if ($stok < $q) return ['ok'=>false,'msg'=>'Stok tidak mencukupi (stok: '.$stok.')'];
  return ['ok'=>true,'stok'=>$stok];
}

/* ===========================
   INSERT / DELETE (with TX)
   =========================== */
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token']??'')){
    set_flash('error','Sesi berakhir.');
    header('Location: /inventory2/admin/barang_keluar.php'); exit;
  }
  $act=$_POST['act'] ?? '';

  if ($act==='create'){
    $id_permintaan=(int)($_POST['id_permintaan'] ?? 0);
    $id_barang=(int)($_POST['id_barang'] ?? 0);
    $qty=max(0,(int)($_POST['qty'] ?? 0));

    if ($id_permintaan<=0||$id_barang<=0||$qty<=0){
      set_flash('error','Semua field wajib.'); header('Location: /inventory2/admin/barang_keluar.php'); exit;
    }

    // Cek stok terlebih dahulu
    $cek = checkStock($koneksi,$id_barang,$qty);
    if (!$cek['ok']){ set_flash('error',$cek['msg']); header('Location: /inventory2/admin/barang_keluar.php'); exit; }

    // TX: upsert + kurangi stok
    mysqli_begin_transaction($koneksi);
    try{
      // Upsert (unik: id_permintaan,id_barang)
      $stmt=mysqli_prepare($koneksi,"
        INSERT INTO barang_keluar (id_permintaan,id_barang,qty)
        VALUES (?,?,?)
        ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)
      ");
      mysqli_stmt_bind_param($stmt,'iii',$id_permintaan,$id_barang,$qty);
      if (!mysqli_stmt_execute($stmt)) throw new Exception('Insert gagal: '.mysqli_stmt_error($stmt));
      mysqli_stmt_close($stmt);

      // Kurangi stok
      $stmt2=mysqli_prepare($koneksi,"UPDATE barang SET stok = stok - ? WHERE id_barang=?");
      mysqli_stmt_bind_param($stmt2,'ii',$qty,$id_barang);
      if (!mysqli_stmt_execute($stmt2)) throw new Exception('Update stok gagal: '.mysqli_stmt_error($stmt2));
      mysqli_stmt_close($stmt2);

      mysqli_commit($koneksi);
      set_flash('ok','Barang keluar dicatat & stok berkurang.');
    } catch (Exception $e){
      mysqli_rollback($koneksi);
      set_flash('error',$e->getMessage());
    }
    header('Location: /inventory2/admin/barang_keluar.php'); exit;
  }

  if ($act==='delete'){
    $id=(int)($_POST['id_keluar'] ?? 0);

    mysqli_begin_transaction($koneksi);
    try{
      // Ambil baris target
      $stmt = mysqli_prepare($koneksi,"SELECT id_barang, qty FROM barang_keluar WHERE id_keluar=? FOR UPDATE");
      mysqli_stmt_bind_param($stmt,'i',$id);
      if (!mysqli_stmt_execute($stmt)) throw new Exception('Gagal ambil data: '.mysqli_stmt_error($stmt));
      $res = mysqli_stmt_get_result($stmt);
      $row = mysqli_fetch_assoc($res);
      mysqli_stmt_close($stmt);

      if (!$row) throw new Exception('Data tidak ditemukan.');

      // Hapus baris
      $stmt2 = mysqli_prepare($koneksi,"DELETE FROM barang_keluar WHERE id_keluar=?");
      mysqli_stmt_bind_param($stmt2,'i',$id);
      if (!mysqli_stmt_execute($stmt2)) throw new Exception('Gagal menghapus: '.mysqli_stmt_error($stmt2));
      mysqli_stmt_close($stmt2);

      // Kembalikan stok
      $stmt3 = mysqli_prepare($koneksi,"UPDATE barang SET stok = IFNULL(stok,0) + ? WHERE id_barang=?");
      $q=(int)$row['qty']; $bid=(int)$row['id_barang'];
      mysqli_stmt_bind_param($stmt3,'ii',$q,$bid);
      if (!mysqli_stmt_execute($stmt3)) throw new Exception('Gagal mengembalikan stok: '.mysqli_stmt_error($stmt3));
      mysqli_stmt_close($stmt3);

      mysqli_commit($koneksi);
      set_flash('ok','Entri dihapus & stok dikembalikan.');
    } catch (Exception $e){
      mysqli_rollback($koneksi);
      set_flash('error',$e->getMessage());
    }
    header('Location: /inventory2/admin/barang_keluar.php'); exit;
  }
}

/* ===========================
   DATA untuk tampilan
   =========================== */
$perm   = mysqli_query($koneksi,"SELECT id_permintaan,tgl_permintaan FROM permintaan ORDER BY id_permintaan DESC");
$barang = mysqli_query($koneksi,"SELECT id_barang,nama_barang,stok FROM barang ORDER BY nama_barang ASC");
$pref   = isset($_GET['permintaan']) ? (int)$_GET['permintaan'] : 0;

$rows = mysqli_query($koneksi,"
  SELECT k.id_keluar, k.id_permintaan, b.nama_barang, k.qty
  FROM barang_keluar k
  LEFT JOIN barang b ON b.id_barang=k.id_barang
  ORDER BY k.id_keluar DESC
");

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
        <h3 class="font-bold mb-4">Catat Barang Keluar</h3>

        <form method="post" action="/inventory2/admin/barang_keluar.php" class="space-y-3" id="formKeluar">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="create">

          <div>
            <label class="text-sm text-slate-600">Permintaan</label>
            <select name="id_permintaan" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
              <option value="">— Pilih —</option>
              <?php while($p=mysqli_fetch_assoc($perm)): ?>
                <option value="<?= (int)$p['id_permintaan'] ?>" <?= $pref===(int)$p['id_permintaan']?'selected':'' ?>>
                  #<?= (int)$p['id_permintaan'] ?> — <?= esc($p['tgl_permintaan']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div>
            <label class="text-sm text-slate-600">Barang</label>
            <select name="id_barang" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
              <option value="">— Pilih —</option>
              <?php while($b=mysqli_fetch_assoc($barang)): ?>
                <option value="<?= (int)$b['id_barang'] ?>">[Stok: <?= (int)$b['stok'] ?>] <?= esc($b['nama_barang']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div>
            <label class="text-sm text-slate-600">Qty Keluar</label>
            <input type="number" min="1" name="qty" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>

          <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Simpan</button>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4"><h3 class="font-bold">Riwayat Barang Keluar</h3></div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">ID</th><th>ID Permintaan</th><th>Barang</th><th>Qty</th><th class="text-right w-32">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($rows)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_keluar'] ?></td>
                  <td>#<?= (int)$r['id_permintaan'] ?></td>
                  <td><?= esc($r['nama_barang']) ?></td>
                  <td><?= (int)$r['qty'] ?></td>
                  <td class="text-right">
                    <form method="post" action="/inventory2/admin/barang_keluar.php" class="inline form-delete" data-id="<?= (int)$r['id_keluar'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id_keluar" value="<?= (int)$r['id_keluar'] ?>">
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

  // Flash -> Toast
  const flashOk  = <?= json_encode($flash_ok) ?>;
  const flashErr = <?= json_encode($flash_error) ?>;
  if (flashOk)  Toast.fire({ icon: 'success', title: flashOk });
  if (flashErr) Toast.fire({ icon: 'error',   title: flashErr });

  // Konfirmasi HAPUS
  document.querySelectorAll('.form-delete').forEach(function(f){
    const btn = f.querySelector('.btn-delete');
    btn.addEventListener('click', function(){
      const id = f.getAttribute('data-id');
      Swal.fire({
        title: 'Hapus entri?',
        html: 'Entri <b>#'+id+'</b> akan dihapus dan stok akan <b>dikembalikan</b>.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then(res => { if(res.isConfirmed) f.submit(); });
    });
  });
</script>
