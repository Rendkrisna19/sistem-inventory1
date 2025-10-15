<?php
require_once __DIR__ . '/../config/db.php';
require_role('staff');

$title='Lihat Barang'; $active='barang';

$q = trim($_GET['q'] ?? '');
$where = $q!=='' ? "WHERE b.nama_barang LIKE '%".mysqli_real_escape_string($koneksi,$q)."%' OR IFNULL(b.keterangan,'') LIKE '%".mysqli_real_escape_string($koneksi,$q)."%'" : '';
$rows = mysqli_query($koneksi,"
  SELECT b.id_barang, b.nama_barang, b.stok, b.keterangan, s.nama_satuan
  FROM barang b LEFT JOIN satuan s ON s.id_satuan=b.id_satuan
  $where ORDER BY b.id_barang DESC
");

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar_staff.php';
?>
<div class="flex-1 flex flex-col">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a href="/inventory2/staff/permintaan.php" class="text-sm px-3 py-2 rounded-lg bg-blue-600 text-white"><i class="fa-solid fa-plus"></i> Buat Permintaan</a>
  </header>

  <main class="p-6">
    <div class="bg-white rounded-2xl shadow-card p-5">
      <form class="mb-4 flex gap-2" method="get">
        <input name="q" value="<?= esc($q) ?>" class="flex-1 border border-slate-200 rounded-xl px-3 py-2" placeholder="Cari nama/keterangan...">
        <button class="px-4 py-2 rounded-xl bg-slate-100">Cari</button>
      </form>

      <div class="overflow-x-auto text-sm">
        <table class="min-w-full">
          <thead class="text-left text-slate-500">
            <tr><th class="py-2">ID</th><th>Nama</th><th>Satuan</th><th>Stok</th><th>Keterangan</th></tr>
          </thead>
          <tbody class="divide-y">
            <?php while($r=mysqli_fetch_assoc($rows)): ?>
            <tr>
              <td class="py-2"><?= (int)$r['id_barang'] ?></td>
              <td><?= esc($r['nama_barang']) ?></td>
              <td><?= esc($r['nama_satuan'] ?? '-') ?></td>
              <td><?= (int)$r['stok'] ?></td>
              <td class="max-w-[350px] truncate" title="<?= esc($r['keterangan']) ?>"><?= esc($r['keterangan']) ?></td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
