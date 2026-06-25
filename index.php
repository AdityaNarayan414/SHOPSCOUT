<?php
session_start();
if (isset($_SESSION['role']) && $_SESSION['role'] === 'shopkeeper') {
    header("Location: seller/dashboard.php");
    exit;
} else {
    header("Location: customer/home.php");
    exit;
}
