<?php
require_once __DIR__.'/../app/bootstrap.php';
$_SESSION['lang'] = (($_GET['lang']??'en')==='so') ? 'so' : 'en';
$back=$_SERVER['HTTP_REFERER']??url('dashboard.php'); header('Location: '.$back); exit;
