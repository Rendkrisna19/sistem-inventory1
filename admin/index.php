<?php
require_once __DIR__ . '/../config/db.php';
require_role('admin');

// ==== Query ringkasan ====
function qcount($koneksi, $sql){
  $r = mysqli_query($koneksi, $sql);
  if(!$r){ return 0; }
  $row = mysqli_fetch_row($r);
  return (int)($row[0] ?? 0);
}

$totalBarang    = qcount($koneksi, "SELECT COUNT(*) FROM barang");
$totalSupplier  = qcount($koneksi, "SELECT COUNT(*) FROM supplier");
$totalMasuk     = qcount($koneksi, "SELECT COUNT(*) FROM barang_masuk");
$totalKeluar    = qcount($koneksi, "SELECT COUNT(*) FROM barang_keluar");
$totalTransaksi = $totalMasuk + $totalKeluar;
$totalPengguna  = qcount($koneksi, "SELECT COUNT(*) FROM user");

// ==== View ====
$title = 'Dashboard';
$with_chart = true;   // butuh Chart.js
$active = 'dashboard';

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar.php';
?>

    <!-- MAIN AREA -->
    <div class="flex-1 flex flex-col">
      <!-- Topbar -->
      <header class="h-16 bg-white border-b border-slate-200 px-4 md:px-6 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <button id="btnSidebar" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 text-slate-600">
            <i class="fa-solid fa-bars"></i>
          </button>
          <h1 class="text-lg md:text-xl font-bold text-slate-800">Dashboard</h1>
        </div>
        <div class="flex items-center gap-3">
          <div class="text-right hidden sm:block">
            <div class="text-sm font-semibold text-slate-800"><?= esc($_SESSION['user']['name'] ?? 'Admin') ?></div>
            <div class="text-xs text-slate-500"><?= esc($_SESSION['user']['role'] ?? 'admin') ?></div>
          </div>
          <div class="w-10 h-10 rounded-full bg-brand-600 text-white flex items-center justify-center font-bold">
            <?= esc($initials) ?>
          </div>
        </div>
      </header>

      <!-- Content -->
      <main class="p-4 md:p-6 space-y-6">
        <!-- Cards -->
        <div class="grid gap-4 md:gap-6 grid-cols-1 md:grid-cols-2 xl:grid-cols-4">
          <div class="bg-white rounded-2xl shadow-card p-5">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-slate-500 text-sm">Total Barang</div>
                <div class="mt-1 text-3xl font-extrabold text-slate-900"><?= $totalBarang ?></div>
              </div>
              <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-cube"></i></div>
            </div>
          </div>

          <div class="bg-white rounded-2xl shadow-card p-5">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-slate-500 text-sm">Total Supplier</div>
                <div class="mt-1 text-3xl font-extrabold text-slate-900"><?= $totalSupplier ?></div>
              </div>
              <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-people-group"></i></div>
            </div>
          </div>

          <div class="bg-white rounded-2xl shadow-card p-5">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-slate-500 text-sm">Total Transaksi</div>
                <div class="mt-1 text-3xl font-extrabold text-slate-900"><?= $totalTransaksi ?></div>
              </div>
              <div class="w-12 h-12 rounded-xl bg-yellow-100 text-yellow-600 flex items-center justify-center"><i class="fa-solid fa-file-invoice"></i></div>
            </div>
          </div>

          <div class="bg-white rounded-2xl shadow-card p-5">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-slate-500 text-sm">Total Pengguna</div>
                <div class="mt-1 text-3xl font-extrabold text-slate-900"><?= $totalPengguna ?></div>
              </div>
              <div class="w-12 h-12 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center"><i class="fa-solid fa-user"></i></div>
            </div>
          </div>
        </div>

        <!-- Donut -->
        <div class="bg-white rounded-2xl shadow-card p-6">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-800">Distribusi Transaksi</h3>
            <div class="flex items-center gap-4 text-sm">
              <div class="flex items-center gap-2"><span class="inline-block w-3 h-3 rounded-full bg-blue-500"></span> Keluar</div>
              <div class="flex items-center gap-2"><span class="inline-block w-3 h-3 rounded-full bg-pink-400"></span> Masuk</div>
            </div>
          </div>
          <div class="grid md:grid-cols-2 gap-6 items-center">
            <canvas id="chartDistribusi" class="max-h-[320px]"></canvas>
            <div class="space-y-2">
              <div class="text-slate-600">Total Masuk: <b><?= $totalMasuk ?></b></div>
              <div class="text-slate-600">Total Keluar: <b><?= $totalKeluar ?></b></div>
              <div class="text-slate-600">Total Transaksi: <b><?= $totalTransaksi ?></b></div>
              <p class="text-slate-400 text-sm">*Total transaksi = jumlah record <code>barang_masuk</code> + <code>barang_keluar</code>.</p>
            </div>
          </div>
        </div>
      </main>
    </div>

    <script>
      // Donut Chart
      (function(){
        const ctx = document.getElementById('chartDistribusi');
        if(!ctx) return;
        new Chart(ctx, {
          type: 'doughnut',
          data: {
            labels: ['Keluar','Masuk'],
            datasets: [{
              data: [<?= (int)$totalKeluar ?>, <?= (int)$totalMasuk ?>],
              borderWidth: 0,
              backgroundColor: ['#3b82f6','#f472b6'],
              hoverOffset: 4,
              cutout: '65%'
            }]
          },
          options: {
            plugins: { legend: { display:false } },
            responsive: true,
            maintainAspectRatio: false
          }
        });
      })();
    </script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
