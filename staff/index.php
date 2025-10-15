<?php
require_once __DIR__ . '/../config/db.php';
require_role('staff');

$title = 'Dashboard Staff';
$active = 'dashboard';
$with_chart = true;

// Ringkasan
function qint($koneksi,$sql){
  $r = mysqli_query($koneksi,$sql); if(!$r) return 0; $row=mysqli_fetch_row($r); return (int)($row[0]??0);
}
$uid = (int)($_SESSION['user']['id'] ?? 0);

$totalBarang      = qint($koneksi,"SELECT COUNT(*) FROM barang");
$stokHampirHabis  = qint($koneksi,"SELECT COUNT(*) FROM barang WHERE IFNULL(stok,0) <= 5");
$permintaanSaya   = qint($koneksi,"SELECT COUNT(DISTINCT id_permintaan) FROM detail_permintaan WHERE id_user=$uid");
$keluarTerkaitSaya= qint($koneksi,"
  SELECT COUNT(DISTINCT k.id_keluar)
  FROM barang_keluar k
  JOIN detail_permintaan d ON d.id_permintaan=k.id_permintaan AND d.id_barang=k.id_barang
  WHERE d.id_user=$uid
");
$sumReq = qint($koneksi,"SELECT COALESCE(SUM(qty_permintaan),0) FROM detail_permintaan WHERE id_user=$uid");
$sumKel = qint($koneksi,"
  SELECT COALESCE(SUM(k.qty),0)
  FROM barang_keluar k
  JOIN detail_permintaan d ON d.id_permintaan=k.id_permintaan AND d.id_barang=k.id_barang
  WHERE d.id_user=$uid
");

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar_staff.php';
?>
<div class="flex-1 flex flex-col">
  <!-- Topbar -->
  <header class="h-16 bg-white border-b border-slate-200 px-4 md:px-6 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <button id="btnSidebar" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 text-slate-600">
        <i class="fa-solid fa-bars"></i>
      </button>
      <h1 class="text-lg md:text-xl font-bold text-slate-800">Dashboard Staff</h1>
    </div>
    <div class="text-sm text-slate-600">Hi, <b><?= esc($_SESSION['user']['name']??'') ?></b></div>
  </header>

  <main class="p-4 md:p-6 space-y-6">
    <div class="grid gap-4 md:gap-6 grid-cols-1 md:grid-cols-2 xl:grid-cols-4">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="text-slate-500 text-sm">Total Barang</div>
        <div class="mt-1 text-3xl font-extrabold text-slate-900"><?= $totalBarang ?></div>
      </div>
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="text-slate-500 text-sm">Stok ≤ 5</div>
        <div class="mt-1 text-3xl font-extrabold text-rose-600"><?= $stokHampirHabis ?></div>
      </div>
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="text-slate-500 text-sm">Permintaan Saya</div>
        <div class="mt-1 text-3xl font-extrabold text-slate-900"><?= $permintaanSaya ?></div>
      </div>
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="text-slate-500 text-sm">Barang Keluar Terkait Saya</div>
        <div class="mt-1 text-3xl font-extrabold text-slate-900"><?= $keluarTerkaitSaya ?></div>
      </div>
    </div>

    <div class="bg-white rounded-2xl shadow-card p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-bold text-slate-800">Progress Permintaan Saya</h3>
        <div class="flex items-center gap-4 text-sm">
          <div class="flex items-center gap-2"><span class="inline-block w-3 h-3 rounded-full bg-blue-500"></span> Diminta</div>
          <div class="flex items-center gap-2"><span class="inline-block w-3 h-3 rounded-full bg-pink-400"></span> Dikeluarkan</div>
        </div>
      </div>
      <div class="grid md:grid-cols-2 gap-6 items-center">
        <canvas id="donutSaya" class="max-h-[320px]"></canvas>
        <div class="space-y-2">
          <div class="text-slate-600">Total Diminta: <b><?= $sumReq ?></b></div>
          <div class="text-slate-600">Total Dikeluarkan: <b><?= $sumKel ?></b></div>
          <div class="text-slate-600">Outstanding: <b><?= max(0, $sumReq-$sumKel) ?></b></div>
          <a href="/inventory2/staff/permintaan.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold mt-3">
            <i class="fa-solid fa-plus"></i> Buat Permintaan
          </a>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
(function(){
  const ctx = document.getElementById('donutSaya'); if(!ctx) return;
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Diminta','Dikeluarkan'],
      datasets: [{ data: [<?= (int)$sumReq ?>, <?= (int)$sumKel ?>], borderWidth:0, backgroundColor:['#3b82f6','#f472b6'], cutout:'65%' }]
    },
    options: { plugins:{legend:{display:false}}, responsive:true, maintainAspectRatio:false }
  });
})();
</script>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
