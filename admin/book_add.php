<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$book = ['id'=>'','title'=>'','subject'=>'','grade_level'=>'','author'=>'','isbn'=>'','price'=>'','stock_quantity'=>0,'description'=>'','status'=>'active','image'=>null];
$formAction = 'create';
$pageTitle = 'Add Book';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/book_form.php';
include __DIR__ . '/../includes/footer.php';
