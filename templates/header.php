<?php
// templates/header.php
require_once __DIR__ . '/../config/db.php';
require_login();
$title       = $title       ?? 'Dashboard';
$with_chart  = $with_chart  ?? false;  // nyalakan di halaman yang butuh Chart.js
$userName    = $_SESSION['user']['name'] ?? 'User';
$initials    = strtoupper(mb_substr($userName,0,1));
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($title) ?> — Sistem Inventaris</title>

  <!-- Google Font: Poppins -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Poppins','ui-sans-serif','system-ui'] },
          colors: {
            brand: { 50:'#eef2ff', 100:'#e0e7ff', 500:'#3b82f6', 600:'#2563eb', 700:'#1d4ed8' },
            pinkish: { 500:'#f472b6' }
          },
          boxShadow: { card:'0 10px 30px rgba(2,6,23,0.08)' }
        }
      }
    }
  </script>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <?php if (!empty($with_chart)): ?>
    <!-- Chart.js untuk donut -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <?php endif; ?>

  <style> body{font-family:Poppins,ui-sans-serif,system-ui} </style>
</head>
<body class="h-full">
  <div class="min-h-screen flex">
