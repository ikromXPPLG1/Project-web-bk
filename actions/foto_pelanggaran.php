<?php
require_once __DIR__.'/../config/koneksi.php';
require_once __DIR__.'/../config/auth.php';
require_once __DIR__.'/../config/helpers.php';
wajib_login();
$id=(int)($_GET['id']??0); $role=$_SESSION['role']; $uid=(int)$_SESSION['id_user'];
if($role==='admin_bk'){
 $q=$koneksi->prepare('SELECT foto FROM laporan_pelanggaran WHERE id_laporan=?'); $q->bind_param('i',$id);
}else{
 $q=$koneksi->prepare('SELECT l.foto FROM laporan_pelanggaran l JOIN siswa s ON s.id_siswa=l.id_pelapor WHERE l.id_laporan=? AND s.id_user=?'); $q->bind_param('ii',$id,$uid);
}
$q->execute(); $r=$q->get_result()->fetch_assoc();
if(!$r || !$r['foto']){http_response_code(404);exit('Foto tidak ditemukan.');}
$nama=$r['foto'];
if(!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/',$nama)){http_response_code(404);exit;}
$path=dir_bukti().'/'.$nama;
if(!is_file($path)){http_response_code(404);exit('File tidak ditemukan.');}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
if(!isset(FOTO_TIPE[$mime])){http_response_code(404);exit;}
header('Content-Type: '.$mime); header('X-Content-Type-Options: nosniff'); header('Content-Length: '.filesize($path));
readfile($path);
