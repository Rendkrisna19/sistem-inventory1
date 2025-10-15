<?php
$active = $active ?? 'dashboard';
function is_active($key,$active){ return $key===$active ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-100'; }
?>
<aside id="sidebar" class="w-64 bg-white border-r border-slate-200 hidden md:flex md:flex-col">
  <div class="h-16 flex items-center px-5 border-b">
    <div class="w-9 h-9 rounded-lg bg-brand-600 text-white flex items-center justify-center"><i class="fa-solid fa-box"></i></div>
    <span class="ml-3 text-lg font-extrabold text-slate-800">Inventaris</span>
  </div>

  <nav class="p-3 space-y-1 flex-1 overflow-y-auto">
    <a href="/inventory2/admin/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('dashboard',$active) ?>">
      <i class="fa-solid fa-house"></i><span>Dashboard</span>
    </a>

    <div class="mt-4 px-3 text-xs font-semibold text-slate-400 uppercase">Katalog</div>
    <a href="/inventory2/admin/barang.php" class="mt-1 flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('barang',$active) ?>">
      <i class="fa-solid fa-cube"></i><span>Data Barang</span>
    </a>
    <a href="/inventory2/admin/satuan.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('satuan',$active) ?>">
      <i class="fa-solid fa-ruler"></i><span>Satuan</span>
    </a>
    <a href="/inventory2/admin/supplier.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('supplier',$active) ?>">
      <i class="fa-solid fa-truck-field"></i><span>Supplier</span>
    </a>

    <div class="mt-4 px-3 text-xs font-semibold text-slate-400 uppercase">Transaksi</div>
     <a href="/inventory2/admin/permintaan.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('permintaan',$active) ?>">
      <i class="fa-solid fa-clipboard-list"></i><span>Permintaan</span>
    </a>
    <a href="/inventory2/admin/barang_keluar.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('barang_keluar',$active) ?>">
      <i class="fa-solid fa-arrow-up-long"></i><span>Barang Keluar</span>
    </a>
    <a href="/inventory2/admin/pembelian.php" class="mt-1 flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('pembelian',$active) ?>">
      <i class="fa-solid fa-file-invoice-dollar"></i><span>Pembelian (PO)</span>
    </a>
    <a href="/inventory2/admin/barang_masuk.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('barang_masuk',$active) ?>">
      <i class="fa-solid fa-arrow-down-long"></i><span>Barang Masuk</span>
    </a>
   
    

    <div class="mt-4 px-3 text-xs font-semibold text-slate-400 uppercase">Laporan</div>
    <a href="/inventory2/admin/laporan_kartu_stok.php" class="mt-1 flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('kartu_stok',$active) ?>">
      <i class="fa-solid fa-layer-group"></i><span>Kartu Stok</span>
    </a>
    <a href="/inventory2/admin/laporan_transaksi.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('lap_transaksi',$active) ?>">
      <i class="fa-solid fa-rectangle-list"></i><span>Riwayat Transaksi</span>
    </a>

    <div class="mt-4 px-3 text-xs font-semibold text-slate-400 uppercase">Pengaturan</div>
    <a href="/inventory2/admin/users.php" class="mt-1 mb-6 flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active('users',$active) ?>">
      <i class="fa-solid fa-users-gear"></i><span>Manajemen User</span>
    </a>
  </nav>

  <div class="mt-auto p-3 border-t">
    <a href="/inventory2/auth/logout.php" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-red-600 hover:bg-red-50">
      <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
    </a>
  </div>
</aside>
