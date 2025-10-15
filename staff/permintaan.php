<?php
require_once __DIR__ . '/../config/db.php';
require_role('staff');

$title='Permintaan Saya'; $active='permintaan';
$uid = (int)($_SESSION['user']['id'] ?? 0);

// Create permintaan (header)
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token'] ?? '')){
    set_flash('error','Sesi berakhir.'); header('Location: /inventory2/staff/permintaan.php'); exit;
  }
  $tgl = $_POST['tgl_permintaan'] ?? date('Y-m-d');
  $stmt = mysqli_prepare($koneksi,"INSERT INTO permintaan (tgl_permintaan,id_keluar) VALUES (?,NULL)");
  mysqli_stmt_bind_param($stmt,'s',$tgl);
  $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
  $ok? set_flash('ok','Permintaan dibuat. Tambahkan item.') : set_flash('error','Gagal: '.$err);
  header('Location: /inventory2/staff/permintaan.php'); exit;
}

// List permintaan yang terkait user ini (ada detail_permintaan oleh user ini)
$rows = mysqli_query($koneksi,"
  SELECT p.id_permintaan, p.tgl_permintaan,
         COALESCE(SUM(CASE WHEN d.id_user=$uid THEN d.qty_permintaan END),0) qty_saya
  FROM permintaan p
  LEFT JOIN detail_permintaan d ON d.id_permintaan=p.id_permintaan
  GROUP BY p.id_permintaan
  HAVING qty_saya > 0 OR 1=1  -- tampilkan semua, tapi highlight jika qty_saya>0
  ORDER BY p.id_permintaan DESC
");

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar_staff.php';
?>
<div class="flex-1 flex flex-col">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a href="/inventory2/staff/riwayat.php" class="text-sm text-slate-600">Riwayat Saya</a>
  </header>

  <main class="p-6 grid lg:grid-cols-3 gap-6">
    <section class="lg:col-span-1">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <h3 class="font-bold mb-4">Buat Permintaan</h3>
        <?php if($m=get_flash('error')): ?><div class="mb-3 p-3 rounded bg-red-50 text-red-700 text-sm"><?= esc($m) ?></div><?php endif; ?>
        <?php if($m=get_flash('ok')): ?><div class="mb-3 p-3 rounded bg-emerald-50 text-emerald-700 text-sm"><?= esc($m) ?></div><?php endif; ?>
        <form method="post" action="/inventory2/staff/permintaan.php" class="space-y-3">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <div>
            <label class="text-sm text-slate-600">Tanggal</label>
            <input type="date" name="tgl_permintaan" value="<?= date('Y-m-d') ?>" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>
          <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Buat</button>
        </form>
        <p class="text-xs text-slate-400 mt-3">Setelah dibuat, buka “Detail” untuk menambahkan item (atas nama Anda).</p>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4"><h3 class="font-bold">Daftar Permintaan</h3></div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">ID</th><th>Tanggal</th><th>Qty (oleh saya)</th><th class="text-right w-40">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($rows)): ?>
              <tr>
                <td class="py-2">#<?= (int)$r['id_permintaan'] ?></td>
                <td><?= esc($r['tgl_permintaan']) ?></td>
                <td><?= (int)$r['qty_saya'] ?></td>
                <td class="text-right">
                  <a class="px-3 py-1 rounded-lg bg-blue-100 text-blue-700" href="/inventory2/staff/permintaan_detail.php?id=<?= (int)$r['id_permintaan'] ?>">
                    <i class="fa-solid fa-list"></i> Detail
                  </a>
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
