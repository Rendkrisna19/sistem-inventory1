<?php
// templates/sidebar_staff.php
$active = $active ?? 'dashboard';
function is_active_staff($key,$active){ return $key===$active ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-100'; }
?>
<aside id="sidebar" class="w-64 bg-white border-r border-slate-200 hidden md:flex md:flex-col">
  <div class="h-16 flex items-center px-5 border-b">
    <div class="w-9 h-9 rounded-lg bg-brand-600 text-white flex items-center justify-center"><i class="fa-solid fa-box"></i></div>
    <span class="ml-3 text-lg font-extrabold text-slate-800">Inventaris</span>
  </div>

  <nav class="p-3 space-y-1 flex-1 overflow-y-auto">
    <a href="/inventory2/staff/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active_staff('dashboard',$active) ?>">
      <i class="fa-solid fa-house"></i><span>Dashboard</span>
    </a>

    <div class="mt-4 px-3 text-xs font-semibold text-slate-400 uppercase">Katalog</div>
    <a href="/inventory2/staff/barang.php" class="mt-1 flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active_staff('barang',$active) ?>">
      <i class="fa-solid fa-cube"></i><span>Lihat Barang</span>
    </a>

    <div class="mt-4 px-3 text-xs font-semibold text-slate-400 uppercase">Permintaan</div>
    <a href="/inventory2/staff/permintaan.php" class="mt-1 flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active_staff('permintaan',$active) ?>">
      <i class="fa-solid fa-clipboard-list"></i><span>Permintaan Saya</span>
    </a>

    <div class="mt-4 px-3 text-xs font-semibold text-slate-400 uppercase">Riwayat</div>
    <a href="/inventory2/staff/riwayat.php" class="mt-1 flex items-center gap-3 px-3 py-2 rounded-lg <?= is_active_staff('riwayat',$active) ?>">
      <i class="fa-solid fa-truck-ramp-box"></i><span>Barang Keluar Saya</span>
    </a>
  </nav>

  <div class="mt-auto p-3 border-t">
    <a href="/inventory2/auth/logout.php" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-red-600 hover:bg-red-50">
      <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
    </a>
  </div>
</aside>
