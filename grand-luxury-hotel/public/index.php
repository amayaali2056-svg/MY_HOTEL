<?php
require_once __DIR__.'/../app/bootstrap.php';
if (empty($_SESSION['user'])) redirect('login.php');
redirect('dashboard.php');
