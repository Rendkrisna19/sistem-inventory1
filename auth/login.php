<?php require_once __DIR__ . '/../config/db.php'; ?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — Inventory</title>

  <!-- Poppins -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Poppins','ui-sans-serif','system-ui'] },
          colors: { brand: { 600:'#1d4ed8', 700:'#1e40af' } },
          boxShadow: { card:'0 10px 30px rgba(2,6,23,0.08)' }
        }
      }
    }
  </script>
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="h-full">
  <div class="min-h-full flex items-center justify-center p-6">
    <div class="w-full max-w-xl">
      <!-- Brand -->
      <div class="text-center mb-8">
        <div class="inline-flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center">
            <i class="fa-solid fa-box-open"></i>
          </div>
          <span class="text-2xl font-extrabold text-slate-800">Inventory</span>
        </div>
      </div>

      <!-- Card -->
      <div class="bg-white rounded-2xl shadow-card p-8">
        <h2 class="text-center text-2xl font-extrabold text-slate-900">Selamat Datang Kembali</h2>
        <p class="text-center text-slate-500 mt-1">Silakan masuk untuk melanjutkan</p>

        <?php if($e=get_flash('error')): ?>
          <div class="mt-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm border border-red-200">
            <i class="fa-solid fa-triangle-exclamation mr-2"></i><?= esc($e) ?>
          </div>
        <?php endif; ?>
        <?php if($o=get_flash('ok')): ?>
          <div class="mt-4 p-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm border border-emerald-200">
            <i class="fa-solid fa-circle-check mr-2"></i><?= esc($o) ?>
          </div>
        <?php endif; ?>

        <form action="<?= esc(url('auth/do_login.php')) ?>" method="post" class="mt-6 space-y-4">
          <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
            <div class="relative">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><i class="fa-solid fa-user"></i></span>
              <input name="username" required autocomplete="username"
                     class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-600 focus:border-brand-600"
                     placeholder="admin">
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <div class="relative">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><i class="fa-solid fa-lock"></i></span>
              <input id="pwd" type="password" name="password" required autocomplete="current-password"
                     class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-brand-600 focus:border-brand-600"
                     placeholder="••••••••">
              <button type="button" onclick="togglePwd()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400">
                <i class="fa-regular fa-eye" id="eye"></i>
              </button>
            </div>
          </div>
          <button class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold transition">
            Masuk
          </button>
        </form>
      </div>

      <p class="text-center text-xs text-slate-500 mt-6">© <?= date('Y') ?> Sistem Inventaris. All Rights Reserved.</p>
    </div>
  </div>

  <script>
    function togglePwd(){
      const i=document.getElementById('pwd'); const e=document.getElementById('eye');
      if(i.type==='password'){ i.type='text'; e.classList.replace('fa-eye','fa-eye-slash'); }
      else { i.type='password'; e.classList.replace('fa-eye-slash','fa-eye'); }
    }
  </script>
</body>
</html>
