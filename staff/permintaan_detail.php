<?php
require_once __DIR__ . '/../config/db.php';
require_role('staff');

$id = (int)($_GET['id'] ?? 0);
if ($id<=0){ header('Location:/inventory2/staff/permintaan.php'); exit; }

$title='Detail Permintaan #'.$id; $active='permintaan';
$uid = (int)($_SESSION['user']['id'] ?? 0);

// Tambah / hapus item untuk user ini
if ($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_verify($_POST['csrf_token']??'')){ set_flash('error','Sesi berakhir.'); header('Location:/inventory2/staff/permintaan_detail.php?id='.$id); exit; }
  $act=$_POST['act'] ?? '';
  if ($act==='add'){
    $id_barang=(int)($_POST['id_barang'] ?? 0);
    $qty=max(0,(int)($_POST['qty_permintaan'] ?? 0));
    if ($id_barang<=0 || $qty<=0){ set_flash('error','Barang & qty wajib.'); }
    else{
      $stmt=mysqli_prepare($koneksi,"INSERT INTO detail_permintaan (id_permintaan,id_barang,qty_permintaan,id_user) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE qty_permintaan = qty_permintaan + VALUES(qty_permintaan)");
      mysqli_stmt_bind_param($stmt,'iiii',$id,$id_barang,$qty,$uid);
      $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
      $ok? set_flash('ok','Item ditambahkan/diperbarui.') : set_flash('error','Gagal: '.$err);
    }
    header('Location:/inventory2/staff/permintaan_detail.php?id='.$id); exit;
  }
  if ($act==='del'){
    // hanya boleh hapus baris yang dibuat user ini
    $idd=(int)($_POST['id_detail'] ?? 0);
    $cek=mysqli_query($koneksi,"SELECT id_user FROM detail_permintaan WHERE id_detail=$idd");
    $own=mysqli_fetch_assoc($cek);
    if ($own && (int)$own['id_user']===$uid){
      $stmt=mysqli_prepare($koneksi,"DELETE FROM detail_permintaan WHERE id_detail=?");
      mysqli_stmt_bind_param($stmt,'i',$idd);
      $ok=mysqli_stmt_execute($stmt); $err=mysqli_stmt_error($stmt); mysqli_stmt_close($stmt);
      $ok? set_flash('ok','Item dihapus.') : set_flash('error','Gagal: '.$err);
    } else {
      set_flash('error','Anda hanya bisa menghapus item yang Anda tambahkan.');
    }
    header('Location:/inventory2/staff/permintaan_detail.php?id='.$id); exit;
  }
}

$brg=mysqli_query($koneksi,"SELECT id_barang,nama_barang FROM barang ORDER BY nama_barang ASC");
$rows=mysqli_query($koneksi,"
  SELECT d.id_detail,b.nama_barang,d.qty_permintaan,d.id_user
  FROM detail_permintaan d
  LEFT JOIN barang b ON b.id_barang=d.id_barang
  WHERE d.id_permintaan=$id ORDER BY d.id_detail DESC
");

require_once __DIR__ . '/../templates/header.php';
require_once __DIR__ . '/../templates/sidebar_staff.php';
?>
<div class="flex-1 flex flex-col">
  <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
    <h1 class="text-lg font-bold text-slate-800"><?= esc($title) ?></h1>
    <a class="px-3 py-2 rounded-lg bg-slate-100" href="/inventory2/staff/permintaan.php"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
  </header>

  <main class="p-6 grid lg:grid-cols-3 gap-6">
    <section class="lg:col-span-1">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <h3 class="font-bold mb-4">Tambah Item</h3>
        <?php if($m=get_flash('error')): ?><div class="mb-3 p-3 rounded bg-red-50 text-red-700 text-sm"><?= esc($m) ?></div><?php endif; ?>
        <?php if($m=get_flash('ok')): ?><div class="mb-3 p-3 rounded bg-emerald-50 text-emerald-700 text-sm"><?= esc($m) ?></div><?php endif; ?>
        <form method="post" action="/inventory2/staff/permintaan_detail.php?id=<?= $id ?>" class="space-y-3">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="act" value="add">
          <div>
            <label class="text-sm text-slate-600">Barang</label>
            <select name="id_barang" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
              <option value="">— Pilih —</option>
              <?php while($b=mysqli_fetch_assoc($brg)): ?>
                <option value="<?= (int)$b['id_barang'] ?>"><?= esc($b['nama_barang']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div>
            <label class="text-sm text-slate-600">Qty</label>
            <input type="number" min="1" name="qty_permintaan" class="mt-1 w-full border border-slate-200 rounded-xl px-3 py-2" required>
          </div>
          <button class="px-4 py-2 rounded-xl bg-blue-600 text-white font-semibold">Tambah</button>
        </form>
      </div>
    </section>

    <section class="lg:col-span-2">
      <div class="bg-white rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-4"><h3 class="font-bold">Daftar Item</h3></div>
        <div class="overflow-x-auto text-sm">
          <table class="min-w-full">
            <thead class="text-left text-slate-500"><tr>
              <th class="py-2">ID</th><th>Barang</th><th>Qty</th><th>Oleh</th><th class="text-right w-40">Aksi</th>
            </tr></thead>
            <tbody class="divide-y">
              <?php while($r=mysqli_fetch_assoc($rows)): ?>
              <tr>
                <td class="py-2"><?= (int)$r['id_detail'] ?></td>
                <td><?= esc($r['nama_barang']) ?></td>
                <td><?= (int)$r['qty_permintaan'] ?></td>
                <td><?= (int)$r['id_user']===$uid ? '<span class="text-emerald-700">Saya</span>' : 'User #'.(int)$r['id_user'] ?></td>
                <td class="text-right">
                  <?php if ((int)$r['id_user']===$uid): ?>
                  <form method="post" action="/inventory2/staff/permintaan_detail.php?id=<?= $id ?>" class="inline" onsubmit="return confirm('Hapus item ini?');">
                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                    <input type="hidden" name="act" value="del">
                    <input type="hidden" name="id_detail" value="<?= (int)$r['id_detail'] ?>">
                    <button class="px-3 py-1 rounded-lg bg-rose-100 text-rose-700"><i class="fa-solid fa-trash"></i></button>
                  </form>
                  <?php else: ?>
                  <span class="text-slate-400">—</span>
                  <?php endif; ?>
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
