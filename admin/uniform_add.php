<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$uniform = ['id'=>'','name'=>'','school_level'=>'College','gender'=>'Unisex','type'=>'Regular Uniform','price'=>'','description'=>'','status'=>'active','image'=>null];
$formAction = 'create';
$pageTitle = 'Add Uniform';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/uniform_form.php';
include __DIR__ . '/../includes/footer.php';
