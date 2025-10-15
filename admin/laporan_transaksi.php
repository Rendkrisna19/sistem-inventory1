<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');
$title='Laporan Transaksi'; $active='lap_transaksi';

$masuk = mysqli_query($koneksi,"SELECT m.id_masuk, m.nomor_PO, b.nama_barang, m.qty FROM barang_masuk m LEFT JOIN barang b ON b.id_barang=m.id_barang ORDER BY m.id_masuk DESC");
$keluar = mysqli_query($koneksi,"SELECT k.id_keluar, k.id_permintaan, b.nama_barang, k.qty FROM barang_keluar k LEFT JOIN barang b ON b.id_barang=k.id_barang ORDER BY k.id_keluar DESC");

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar.php';
?>
<div class="flex-1 flex flex-col w-full">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a class="text-sm text-red-600" href="/inventory2/auth/logout.php">Logout</a>
  </header>

  <main class="p-6 grid lg:grid-cols-2 gap-6">
    <section class="bg-white rounded-2xl shadow-card p-5">
      <h3 class="font-bold mb-4">Barang Masuk</h3>
      <div class="overflow-x-auto text-sm">
        <table class="min-w-full">
          <thead class="text-left text-slate-500"><tr>
            <th class="py-2">ID</th><th>PO</th><th>Barang</th><th class="text-right">Qty</th>
          </tr></thead>
          <tbody class="divide-y">
            <?php while($r=mysqli_fetch_assoc($masuk)): ?>
              <tr>
                <td class="py-2"><?= (int)$r['id_masuk'] ?></td>
                <td><?= esc($r['nomor_PO']) ?></td>
                <td><?= esc($r['nama_barang']) ?></td>
                <td class="text-right"><?= (int)$r['qty'] ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="bg-white rounded-2xl shadow-card p-5">
      <h3 class="font-bold mb-4">Barang Keluar</h3>
      <div class="overflow-x-auto text-sm">
        <table class="min-w-full">
          <thead class="text-left text-slate-500"><tr>
            <th class="py-2">ID</th><th>ID Permintaan</th><th>Barang</th><th class="text-right">Qty</th>
          </tr></thead>
          <tbody class="divide-y">
            <?php while($r=mysqli_fetch_assoc($keluar)): ?>
              <tr>
                <td class="py-2"><?= (int)$r['id_keluar'] ?></td>
                <td>#<?= (int)$r['id_permintaan'] ?></td>
                <td><?= esc($r['nama_barang']) ?></td>
                <td class="text-right"><?= (int)$r['qty'] ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
