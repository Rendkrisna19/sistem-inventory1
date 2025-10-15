<?php
require_once __DIR__ . '/../config/db.php';
require_role('staff');

$title='Barang Keluar Saya'; $active='riwayat';
$uid = (int)($_SESSION['user']['id'] ?? 0);

/*
  Ambil barang_keluar yang berelasi dengan detail_permintaan milik user ini
  (join by permintaan & barang)
*/
$rows = mysqli_query($koneksi,"
  SELECT k.id_keluar, k.id_permintaan, b.nama_barang, k.qty
  FROM barang_keluar k
  JOIN detail_permintaan d ON d.id_permintaan=k.id_permintaan AND d.id_barang=k.id_barang
  LEFT JOIN barang b ON b.id_barang=k.id_barang
  WHERE d.id_user=$uid
  ORDER BY k.id_keluar DESC
");

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar_staff.php';
?>
<div class="flex-1 flex flex-col">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a href="/inventory2/staff/permintaan.php" class="text-sm text-slate-600">Permintaan Saya</a>
  </header>

  <main class="p-6">
    <div class="bg-white rounded-2xl shadow-card p-5">
      <div class="overflow-x-auto text-sm">
        <table class="min-w-full">
          <thead class="text-left text-slate-500"><tr>
            <th class="py-2">ID Keluar</th><th>ID Permintaan</th><th>Barang</th><th class="text-right">Qty</th>
          </tr></thead>
          <tbody class="divide-y">
            <?php while($r=mysqli_fetch_assoc($rows)): ?>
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
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
