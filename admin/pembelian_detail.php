<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$po = $_GET['po'] ?? '';
if ($po===''){ header('Location: /inventory2/admin/pembelian.php'); exit; }
$title='Detail PO '.$po; $active='pembelian';

/* ADD / DELETE detail (UNIQUE(nomor_PO,id_barang) → upsert) */
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token']??'')){ set_flash('error','Sesi berakhir.'); header('Location: /inventory2/admin/pembelian_detail.php?po='.urlencode($po)); exit; }
  $act = $_POST['act'] ?? '';
  if ($act==='add'){
    $id_barang = (int)($_POST['id_barang'] ?? 0);
    $qty = max(0, (int)($_POST['qty'] ?? 0));
    if ($id_barang<=0 || $qty<=0){ set_flash('error','Barang & qty wajib.'); }
    else {
      $stmt = mysqli_prepare($koneksi,"INSERT INTO detail_pembelian (nomor_PO,id_barang,qty) VALUES (?,?,?)
        ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty)");
      mysqli_stmt_bind_param($stmt,'sii',$po,$id_barang,$qty);
      $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
      $ok? set_flash('ok','Item ditambahkan/diperbarui.') : set_flash('error','Gagal: '.$err);
    }
    header('Location: /inventory2/admin/pembelian_detail.php?po='.urlencode($po)); exit;
  }
  if ($act==='del'){
    $id = (int)($_POST['id_detail'] ?? 0);
    $stmt=mysqli_prepare($koneksi,"DELETE FROM detail_pembelian WHERE id_detail=?");
    mysqli_stmt_bind_param($stmt,'i',$id);
    $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
    $ok? set_flash('ok','Item dihapus.') : set_flash('error','Gagal: '.$err);
    header('Location: /inventory2/admin/pembelian_detail.php?po='.urlencode($po)); exit;
  }
}

/* DATA */
$barang = mysqli_query($koneksi,"SELECT id_barang,nama_barang FROM barang ORDER BY nama_barang ASC");
$rows = mysqli_query($koneksi,"
  SELECT d.id_detail, d.id_barang, b.nama_barang, d.qty
  FROM detail_pembelian d
  LEFT JOIN barang b ON b.id_barang=d.id_barang
  WHERE d.nomor_PO='".mysqli_real_escape_string($koneksi,$po)."'
  ORDER BY d.id_detail DESC
");

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar.php';
?>
<div class="flex-1 flex flex-col w-full">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <div class="flex items-center gap-2">
      <a class="px-3 py-2 rounded-lg bg-slate-100" href="/inventory2/admin/pembelian.php"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
      <a class="px-3 py-2 rounded-lg bg-emerald-100 text-emerald-700" href="/inventory2/admin/barang_masuk.php?po=<?= urlencode($po) ?>"><i class="fa-solid fa-boxes-packing"></i> Terima Barang</a>
    </div>
  </header>

  <main class="p-6 grid lg:grid-cols-3 gap-6">
    <section class="lg:col-span-1">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <h3 class="font-bold mb-4">Tambah Item</h3>
        <?php if($m=get_flash('error')): ?><div class="mb-3 p-3 rounded bg-red-50 text-red-700 text-sm"><?= esc($m) ?></div><?php endif; ?>
        <?php if($m=get_flash('ok')): ?><div class="mb-3 p-3 rounded bg-emerald-50 text-emerald-700 text-sm"><?= esc($m) ?></div><?php endif; ?>
        <form method="post" action="/inventory2/admin/pembelian_detail.php?po=<?= urlencode($po) ?>" class="space-y-3">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="add">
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
          <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Tambah</button>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4"><h3 class="font-bold">Detail PO</h3></div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">ID</th><th>Barang</th><th>Qty</th><th class="text-right w-40">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($rows)): ?>
                <tr>
                  <td class="py-2"><?= (int)$r['id_detail'] ?></td>
                  <td><?= esc($r['nama_barang']) ?></td>
                  <td><?= (int)$r['qty'] ?></td>
                  <td class="text-right">
                    <form action="/inventory2/admin/pembelian_detail.php?po=<?= urlencode($po) ?>" method="post" class="inline" onsubmit="return confirm('Hapus item?');">
                      <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                      <input type="hidden" name="act" value="del">
                      <input type="hidden" name="id_detail" value="<?= (int)$r['id_detail'] ?>">
                      <button class="px-3 py-1 rounded-lg bg-rose-100 text-rose-700"><i class="fa-solid fa-trash"></i></button>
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
