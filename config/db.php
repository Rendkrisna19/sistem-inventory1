<?php
// config/db.php

/* ====== KONFIGURASI ====== */
define('BASE_URL', '/inventory2'); // <<--- FOLDER PROJEK KAMU
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'inventory2';

/* ====== KONEKSI ====== */
$koneksi = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$koneksi) { die('Gagal konek DB: ' . mysqli_connect_error()); }

/* ====== SESSION ====== */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

/* ====== HELPER ====== */
function url($path=''){ return rtrim(BASE_URL,'/') . '/' . ltrim($path,'/'); }
function esc($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

function set_flash($k,$v){ $_SESSION['__flash'][$k]=$v; }
function get_flash($k){ if(!empty($_SESSION['__flash'][$k])){ $m=$_SESSION['__flash'][$k]; unset($_SESSION['__flash'][$k]); return $m; } return null; }

function csrf_token(){ if(empty($_SESSION['csrf'])){ $_SESSION['csrf']=bin2hex(random_bytes(16)); } return $_SESSION['csrf']; }
function csrf_verify($t){ return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t ?? ''); }

function require_login(){
  if(empty($_SESSION['user'])){ header('Location: '.url('auth/login.php')); exit; }
}
function require_role($role){
  require_login();
  if(($_SESSION['user']['role']??'') !== $role){
    $r = $_SESSION['user']['role']==='admin' ? 'admin/index.php' : 'staff/index.php';
    header('Location: '.url($r)); exit;
  }
}
