<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$title='Laporan Kartu Stok'; $active='kartu_stok';

$id_barang = isset($_GET['id_barang']) ? (int)$_GET['id_barang'] : 0;
$barang = mysqli_query($koneksi,"SELECT id_barang,nama_barang,stok FROM barang ORDER BY nama_barang ASC");

$mutasi = [];
if ($id_barang>0){
  $masuk = mysqli_query($koneksi,"SELECT id_masuk AS id, qty, 'MASUK' AS tipe FROM barang_masuk WHERE id_barang=$id_barang");
  while($m=mysqli_fetch_assoc($masuk)){ $mutasi[]=$m; }
  $keluar = mysqli_query($koneksi,"SELECT id_keluar AS id, qty, 'KELUAR' AS tipe FROM barang_keluar WHERE id_barang=$id_barang");
  while($k=mysqli_fetch_assoc($keluar)){ $mutasi[]=$k; }
  // sort by id
  usort($mutasi,function($a,$b){ return (int)$a['id'] <=> (int)$b['id']; });
}

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar.php';
?>
<div class="flex-1 flex flex-col w-full">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a class="text-sm text-red-600" href="/inventory2/auth/logout.php">Logout</a>
  </header>

  <main class="p-6 space-y-6">
    <div class="bg-white rounded-2xl shadow-card p-5">
      <form class="flex items-center gap-3" method="get">
        <label class="text-sm text-slate-600">Pilih Barang</label>
        <select name="id_barang" class="border border-slate-200 rounded-xl px-3 py-2">
          <option value="">— Pilih —</option>
          <?php while($b=mysqli_fetch_assoc($barang)): ?>
            <option value="<?= (int)$b['id_barang'] ?>" <?= $id_barang===(int)$b['id_barang']?'selected':'' ?>>
              <?= esc($b['nama_barang']).' (stok: '.(int)$b['stok'].')' ?>
            </option>
          <?php endwhile; ?>
        </select>
        <button class="px-3 py-2 rounded-xl bg-slate-100">Tampilkan</button>
      </form>
    </div>

    <?php if($id_barang>0): ?>
    <div class="bg-white rounded-2xl shadow-card p-5">
      <h3 class="font-bold mb-4">Kartu Stok Barang #<?= $id_barang ?></h3>
      <div class="overflow-x-auto text-sm">
        <table class="min-w-full">
          <thead class="text-left text-slate-500"><tr>
            <th class="py-2">No</th><th>ID Transaksi</th><th>Tipe</th><th class="text-right">Qty</th>
          </tr></thead>
          <tbody class="divide-y">
            <?php $no=1; foreach($mutasi as $m): ?>
              <tr>
                <td class="py-2"><?= $no++ ?></td>
                <td><?= (int)$m['id'] ?></td>
                <td><?= esc($m['tipe']) ?></td>
                <td class="text-right"><?= (int)$m['qty'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
