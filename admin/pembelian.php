<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

$title='Pembelian (PO)'; $active='pembelian';

/* CREATE / DELETE PO */
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token']??'')){
    set_flash('error','Sesi berakhir.');
    header('Location: /inventory2/admin/pembelian.php'); exit;
  }
  $act = $_POST['act'] ?? '';

  if ($act==='create'){
    $nomor = trim($_POST['nomor_PO'] ?? '');
    $id_supplier = (int)($_POST['id_supplier'] ?? 0);

    if ($nomor==='' || $id_supplier<=0){
      set_flash('error','Nomor PO & Supplier wajib.');
      header('Location: /inventory2/admin/pembelian.php'); exit;
    }

    $stmt = mysqli_prepare($koneksi,"INSERT INTO pembelian (nomor_PO,id_supplier,id_user) VALUES (?,?,?)");
    $uid = (int)($_SESSION['user']['id'] ?? 0);
    mysqli_stmt_bind_param($stmt,'sii',$nomor,$id_supplier,$uid);
    $ok=mysqli_stmt_execute($stmt); 
    $err=mysqli_stmt_error($stmt);
    $errno=mysqli_errno($koneksi);
    mysqli_stmt_close($stmt);

    if ($ok){
      set_flash('ok','PO dibuat.');
    }else{
      // 1062 = duplicate key
      if ($errno==1062){
        set_flash('error','Nomor PO sudah ada. Gunakan nomor lain.');
      } else {
        set_flash('error','Gagal membuat PO: '.$err);
      }
    }
    header('Location: /inventory2/admin/pembelian.php'); exit;
  }

  if ($act==='delete'){
    $nomor = $_POST['nomor_PO'] ?? '';
    // Cegah hapus jika sudah ada barang_masuk
    $safe = mysqli_real_escape_string($koneksi,$nomor);
    $cek = mysqli_query($koneksi,"SELECT COUNT(*) FROM barang_masuk WHERE nomor_PO='$safe'");
    $ada = (int)mysqli_fetch_row($cek)[0];
    if ($ada>0){
      set_flash('error','PO sudah memiliki Barang Masuk. Tidak boleh dihapus.');
    } else {
      $stmt=mysqli_prepare($koneksi,"DELETE FROM pembelian WHERE nomor_PO=?");
      mysqli_stmt_bind_param($stmt,'s',$nomor);
      $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt);
      mysqli_stmt_close($stmt);
      $ok? set_flash('ok','PO dihapus.') : set_flash('error','Gagal menghapus: '.$err);
    }
    header('Location: /inventory2/admin/pembelian.php'); exit;
  }
}

/* DATA */
$sup = mysqli_query($koneksi,"SELECT id_supplier,nama_supplier FROM supplier ORDER BY nama_supplier ASC");
$rows = mysqli_query($koneksi,"
  SELECT p.nomor_PO, s.nama_supplier, p.id_user,
         COALESCE(SUM(d.qty),0) AS total_item
  FROM pembelian p
  LEFT JOIN supplier s ON p.id_supplier=s.id_supplier
  LEFT JOIN detail_pembelian d ON d.nomor_PO=p.nomor_PO
  GROUP BY p.nomor_PO
  ORDER BY p.nomor_PO DESC
");

/* Flash utk SweetAlert Toast */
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
        <h3 class="font-bold mb-4">Buat PO</h3>
        <form method="post" action="/inventory2/admin/pembelian.php" class="space-y-3" id="formCreatePO" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="create">
          <div>
            <label class="text-sm text-slate-600">Nomor PO</label>
            <input name="nomor_PO" placeholder="PO-2025-0001" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>
          <div>
            <label class="text-sm text-slate-600">Supplier</label>
            <select name="id_supplier" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
              <option value="">— Pilih —</option>
              <?php while($s=mysqli_fetch_assoc($sup)): ?>
                <option value="<?= (int)$s['id_supplier'] ?>"><?= esc($s['nama_supplier']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Simpan</button>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-bold">Daftar PO</h3>
        </div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">Nomor PO</th><th>Supplier</th><th>Total Qty</th><th class="text-right w-56">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($rows)): ?>
                <tr>
                  <td class="py-2"><?= esc($r['nomor_PO']) ?></td>
                  <td><?= esc($r['nama_supplier'] ?? '-') ?></td>
                  <td><?= (int)$r['total_item'] ?></td>
                  <td class="text-right">
                    <!-- Detail (konfirmasi dulu karena ini proses "edit" item PO) -->
                    <a  href="/inventory2/admin/pembelian_detail.php?po=<?= urlencode($r['nomor_PO']) ?>"
                        class="px-3 py-1 rounded-lg bg-blue-100 text-blue-700 btn-detail"
                        data-po="<?= esc($r['nomor_PO']) ?>">
                      <i class="fa-solid fa-list"></i> Detail
                    </a>

                    <!-- Hapus (SweetAlert confirm) -->
                    <form action="/inventory2/admin/pembelian.php" class="inline form-delete" method="post" data-po="<?= esc($r['nomor_PO']) ?>">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="nomor_PO" value="<?= esc($r['nomor_PO']) ?>">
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

  // Konfirmasi sebelum masuk halaman DETAIL (edit item PO)
  document.querySelectorAll('.btn-detail').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      const href = a.getAttribute('href');
      const po   = a.getAttribute('data-po');
      Swal.fire({
        title: 'Buka Detail PO?',
        html: 'Anda akan mengelola item untuk <b>'+po+'</b>.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Lanjutkan',
        cancelButtonText: 'Batal'
      }).then((res)=>{ if(res.isConfirmed) window.location.href = href; });
    });
  });

  // Konfirmasi HAPUS PO
  document.querySelectorAll('.form-delete').forEach(function(f){
    const btn = f.querySelector('.btn-delete');
    btn.addEventListener('click', function(){
      const po = f.getAttribute('data-po') || 'PO ini';
      Swal.fire({
        title: 'Hapus PO?',
        html: 'Hapus <b>'+po+'</b>?<br><small>Pastikan belum ada Barang Masuk terkait PO ini.</small>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626'
      }).then((res)=>{ if(res.isConfirmed) f.submit(); });
    });
  });
</script>
