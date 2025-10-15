<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$title='Barang Masuk'; $active='barang_masuk';

/* ===========================
   Helper stok aman (cek sebelum menurunkan stok)
   =========================== */
function canDecreaseStock($koneksi, $id_barang, $amount){
  $id = (int)$id_barang; $a = max(0,(int)$amount);
  $res = mysqli_query($koneksi,"SELECT IFNULL(stok,0) FROM barang WHERE id_barang=$id FOR UPDATE");
  if(!$res) return [false, 'Gagal membaca stok.'];
  $stok = (int)mysqli_fetch_row($res)[0];
  if ($stok < $a) return [false, 'Stok saat ini tidak mencukupi (stok: '.$stok.').'];
  return [true, $stok];
}

/* ===========================
   INSERT / UPDATE / DELETE (pakai transaksi)
   =========================== */
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token']??'')){
    set_flash('error','Sesi berakhir.'); header('Location: /inventory2/admin/barang_masuk.php'); exit;
  }
  $act = $_POST['act'] ?? '';

  if ($act==='create'){
    $po = trim($_POST['nomor_PO'] ?? '');
    $id_barang=(int)($_POST['id_barang'] ?? 0);
    $qty=max(0,(int)($_POST['qty'] ?? 0));

    if ($po===''||$id_barang<=0||$qty<=0){
      set_flash('error','PO, Barang, dan Qty wajib diisi.');
      header('Location: /inventory2/admin/barang_masuk.php'); exit;
    }

    mysqli_begin_transaction($koneksi);
    try{
      // Insert entri barang masuk
      $stmt=mysqli_prepare($koneksi,"INSERT INTO barang_masuk (nomor_PO,qty,id_barang) VALUES (?,?,?)");
      mysqli_stmt_bind_param($stmt,'sii',$po,$qty,$id_barang);
      if (!mysqli_stmt_execute($stmt)){
        $errno = mysqli_errno($koneksi);
        $err   = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        if ($errno==1062){
          throw new Exception('Nomor PO atau Barang sudah tercatat (terkena UNIQUE). Gunakan fitur Edit di tabel untuk mengubah qty.');
        }
        throw new Exception('Gagal mencatat barang masuk: '.$err);
      }
      mysqli_stmt_close($stmt);

      // Tambah stok
      $stmt2=mysqli_prepare($koneksi,"UPDATE barang SET stok = IFNULL(stok,0) + ? WHERE id_barang=?");
      mysqli_stmt_bind_param($stmt2,'ii',$qty,$id_barang);
      if (!mysqli_stmt_execute($stmt2)) throw new Exception('Gagal menambah stok: '.mysqli_stmt_error($stmt2));
      mysqli_stmt_close($stmt2);

      mysqli_commit($koneksi);
      set_flash('ok','Barang masuk dicatat & stok bertambah.');
    } catch(Exception $e){
      mysqli_rollback($koneksi);
      set_flash('error',$e->getMessage());
    }
    header('Location: /inventory2/admin/barang_masuk.php'); exit;
  }

  if ($act==='update'){
    $id=(int)($_POST['id_masuk'] ?? 0);
    $new_qty=max(0,(int)($_POST['new_qty'] ?? 0));
    if ($id<=0 || $new_qty<=0){
      set_flash('error','ID & Qty baru wajib diisi.');
      header('Location: /inventory2/admin/barang_masuk.php'); exit;
    }

    mysqli_begin_transaction($koneksi);
    try{
      // Ambil baris target (lock)
      $stmt = mysqli_prepare($koneksi,"SELECT id_barang, qty FROM barang_masuk WHERE id_masuk=? FOR UPDATE");
      mysqli_stmt_bind_param($stmt,'i',$id);
      if (!mysqli_stmt_execute($stmt)) throw new Exception('Gagal baca entri: '.mysqli_stmt_error($stmt));
      $res = mysqli_stmt_get_result($stmt);
      $row = mysqli_fetch_assoc($res);
      mysqli_stmt_close($stmt);
      if (!$row) throw new Exception('Entri tidak ditemukan.');

      $id_barang = (int)$row['id_barang'];
      $old_qty   = (int)$row['qty'];
      $delta     = $new_qty - $old_qty;

      if ($delta === 0){
        mysqli_commit($koneksi);
        set_flash('ok','Tidak ada perubahan qty.');
        header('Location: /inventory2/admin/barang_masuk.php'); exit;
      }

      // Lock stok barang
      // Jika delta < 0 berarti mengurangi stok yang sudah sempat ditambah sebelumnya
      if ($delta < 0){
        list($ok,$msg) = canDecreaseStock($koneksi,$id_barang, -$delta);
        if(!$ok) throw new Exception($msg);
      } else {
        // delta > 0, cukup tambah stok
        mysqli_query($koneksi,"SELECT 1 FROM barang WHERE id_barang=".$id_barang." FOR UPDATE");
      }

      // Update entri
      $stmt2 = mysqli_prepare($koneksi,"UPDATE barang_masuk SET qty=? WHERE id_masuk=?");
      mysqli_stmt_bind_param($stmt2,'ii',$new_qty,$id);
      if (!mysqli_stmt_execute($stmt2)) throw new Exception('Gagal update entri: '.mysqli_stmt_error($stmt2));
      mysqli_stmt_close($stmt2);

      // Update stok sesuai delta
      if ($delta > 0){
        $stmt3 = mysqli_prepare($koneksi,"UPDATE barang SET stok = IFNULL(stok,0) + ? WHERE id_barang=?");
        mysqli_stmt_bind_param($stmt3,'ii',$delta,$id_barang);
      } else {
        $neg = -$delta;
        $stmt3 = mysqli_prepare($koneksi,"UPDATE barang SET stok = IFNULL(stok,0) - ? WHERE id_barang=?");
        mysqli_stmt_bind_param($stmt3,'ii',$neg,$id_barang);
      }
      if (!mysqli_stmt_execute($stmt3)) throw new Exception('Gagal menyesuaikan stok: '.mysqli_stmt_error($stmt3));
      mysqli_stmt_close($stmt3);

      mysqli_commit($koneksi);
      set_flash('ok','Qty barang masuk diperbarui & stok disesuaikan.');
    } catch(Exception $e){
      mysqli_rollback($koneksi);
      set_flash('error',$e->getMessage());
    }
    header('Location: /inventory2/admin/barang_masuk.php'); exit;
  }

  if ($act==='delete'){
    $id=(int)($_POST['id_masuk'] ?? 0);

    mysqli_begin_transaction($koneksi);
    try{
      // Ambil data target
      $stmt = mysqli_prepare($koneksi,"SELECT id_barang, qty FROM barang_masuk WHERE id_masuk=? FOR UPDATE");
      mysqli_stmt_bind_param($stmt,'i',$id);
      if (!mysqli_stmt_execute($stmt)) throw new Exception('Gagal baca entri: '.mysqli_stmt_error($stmt));
      $res = mysqli_stmt_get_result($stmt);
      $row = mysqli_fetch_assoc($res);
      mysqli_stmt_close($stmt);
      if (!$row) throw new Exception('Data tidak ditemukan.');

      $id_barang=(int)$row['id_barang']; $qty=(int)$row['qty'];

      // Pastikan stok cukup untuk dikurangi balik
      list($ok,$msg) = canDecreaseStock($koneksi,$id_barang,$qty);
      if(!$ok) throw new Exception($msg.' Tidak bisa menghapus entri ini.');

      // Hapus entri
      $stmt2=mysqli_prepare($koneksi,"DELETE FROM barang_masuk WHERE id_masuk=?");
      mysqli_stmt_bind_param($stmt2,'i',$id);
      if (!mysqli_stmt_execute($stmt2)) throw new Exception('Gagal menghapus: '.mysqli_stmt_error($stmt2));
      mysqli_stmt_close($stmt2);

      // Kembalikan stok (kurangi)
      $stmt3=mysqli_prepare($koneksi,"UPDATE barang SET stok = IFNULL(stok,0) - ? WHERE id_barang=?");
      mysqli_stmt_bind_param($stmt3,'ii',$qty,$id_barang);
      if (!mysqli_stmt_execute($stmt3)) throw new Exception('Gagal mengurangi stok: '.mysqli_stmt_error($stmt3));
      mysqli_stmt_close($stmt3);

      mysqli_commit($koneksi);
      set_flash('ok','Entri dihapus & stok dikembalikan.');
    } catch(Exception $e){
      mysqli_rollback($koneksi);
      set_flash('error',$e->getMessage());
    }
    header('Location: /inventory2/admin/barang_masuk.php'); exit;
  }
}

/* ===========================
   DATA FILTER
   =========================== */
$po_filter = $_GET['po'] ?? '';
$poList = mysqli_query($koneksi,"SELECT nomor_PO FROM pembelian ORDER BY nomor_PO DESC");
$barang = mysqli_query($koneksi,"SELECT id_barang,nama_barang FROM barang ORDER BY nama_barang ASC");

$rows = mysqli_query($koneksi,"
  SELECT m.id_masuk, m.nomor_PO, b.nama_barang, m.qty
  FROM barang_masuk m
  LEFT JOIN barang b ON b.id_barang=m.id_barang
  ".($po_filter!==''? "WHERE m.nomor_PO='".mysqli_real_escape_string($koneksi,$po_filter)."'" : "")."
  ORDER BY m.id_masuk DESC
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
        <h3 class="font-bold mb-4">Catat Barang Masuk</h3>
        <form method="post" action="/inventory2/admin/barang_masuk.php" class="space-y-3" id="formCreateMasuk">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="create">
          <div>
            <label class="text-sm text-slate-600">Nomor PO</label>
            <select name="nomor_PO" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
              <option value="">— Pilih —</option>
              <?php while($p=mysqli_fetch_assoc($poList)): ?>
                <option value="<?= esc($p['nomor_PO']) ?>" <?= $po_filter===$p['nomor_PO']?'selected':'' ?>><?= esc($p['nomor_PO']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div>
            <label class="text-sm text-slate-600">Barang</label>
            <select name="id_barang" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
              <option value="">— Pilih —</option>
              <?php while($b=mysqli_fetch_assoc($barang)): ?>
                <option value="<?= (int)$b['id_barang'] ?>"><?= esc($b['nama_barang']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div>
            <label class="text-sm text-slate-600">Qty</label>
            <input type="number" min="1" name="qty" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>
          <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Simpan</button>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-bold">Riwayat Barang Masuk</h3>
          <form class="flex items-center gap-2" method="get">
            <select name="po" class="border border-slate-200 rounded-xl px-3 py-2">
              <option value="">Semua PO</option>
              <?php mysqli_data_seek($poList,0); while($p=mysqli_fetch_assoc($poList)): ?>
                <option value="<?= esc($p['nomor_PO']) ?>" <?= $po_filter===$p['nomor_PO']?'selected':'' ?>><?= esc($p['nomor_PO']) ?></option>
              <?php endwhile; ?>
            </select>
            <button class="px-3 py-2 rounded-xl bg-slate-100">Filter</button>
          </form>
        </div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">ID</th><th>PO</th><th>Barang</th><th>Qty</th><th class="text-right w-40">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($rows)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_masuk'] ?></td>
                  <td><?= esc($r['nomor_PO']) ?></td>
                  <td><?= esc($r['nama_barang']) ?></td>
                  <td><?= (int)$r['qty'] ?></td>
                  <td class="text-right">
                    <!-- Edit qty -->
                    <form action="/inventory2/admin/barang_masuk.php" method="post" class="inline form-edit" data-id="<?= (int)$r['id_masuk'] ?>" data-qty="<?= (int)$r['qty'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="update">
                      <input type="hidden" name="id_masuk" value="<?= (int)$r['id_masuk'] ?>">
                      <input type="hidden" name="new_qty" value="">
                      <button type="button" class="px-3 py-1 rounded-lg bg-amber-100 text-amber-700 btn-edit">
                        <i class="fa-solid fa-pen"></i>
                      </button>
                    </form>

                    <!-- Hapus -->
                    <form action="/inventory2/admin/barang_masuk.php" method="post" class="inline form-delete" data-id="<?= (int)$r['id_masuk'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id_masuk" value="<?= (int)$r['id_masuk'] ?>">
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

  // Konfirmasi EDIT (input qty baru)
  document.querySelectorAll('.form-edit').forEach(function(f){
    const btn = f.querySelector('.btn-edit');
    btn.addEventListener('click', function(){
      const id  = f.getAttribute('data-id');
      const qty = f.getAttribute('data-qty');
      Swal.fire({
        title: 'Edit Qty Barang Masuk',
        html: 'ID Entri: <b>#'+id+'</b>',
        input: 'number',
        inputValue: qty,
        inputAttributes: { min: 1 },
        showCancelButton: true,
        confirmButtonText: 'Simpan',
        cancelButtonText: 'Batal',
        preConfirm: (value)=>{
          const v = parseInt(value,10);
          if (isNaN(v) || v < 1) {
            Swal.showValidationMessage('Qty baru harus angka ≥ 1');
            return false;
          }
          return v;
        }
      }).then((res)=>{
        if(res.isConfirmed){
          f.querySelector('input[name="new_qty"]').value = res.value;
          f.submit();
        }
      });
    });
  });

  // Konfirmasi HAPUS
  document.querySelectorAll('.form-delete').forEach(function(f){
    const btn = f.querySelector('.btn-delete');
    btn.addEventListener('click', function(){
      const id = f.getAttribute('data-id');
      Swal.fire({
        title: 'Hapus entri?',
        html: 'Entri <b>#'+id+'</b> akan dihapus dan stok akan dikurangi kembali.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then((res)=>{ if(res.isConfirmed) f.submit(); });
    });
  });
</script>
