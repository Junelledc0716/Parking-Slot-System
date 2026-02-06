<?php
session_start();
include '../config/db.php';
include '../config/lang.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$total_slots = 40;

$vehiclesQuery = $conn->query("
    SELECT COUNT(*) AS total 
    FROM parking_slots 
    WHERE is_occupied = 1
");
$vehicles = $vehiclesQuery ? $vehiclesQuery->fetch_assoc()['total'] : 0;

$departedQuery = $conn->query("
    SELECT COUNT(*) AS total 
    FROM departed_logs
");
$departed = $departedQuery ? $departedQuery->fetch_assoc()['total'] : 0;

$available = $total_slots - $vehicles;
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $lang['dashboard'] ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
            height: 100vh;
            overflow: hidden;
            background-image: url('imagine3.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        .sidebar {
            width: 220px;
            background-color: white;
            padding: 20px 10px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .sidebar img { height: 80px; margin-bottom: 60px; }
        .sidebar a {
            display: block;
            color: #f5b301;
            text-decoration: none;
            padding: 20px;
            width: 100%;
            text-align: center;
            margin: 10px 0;
            border-radius: 30px;
            font-weight: bold;
        }
        .sidebar a:hover { background-color: #f5b301; color: black; }

        .header {
            background-color: black;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            position: fixed;
            top: 0;
            left: 220px;
            right: 0;
            z-index: 1000;
        }
        .header-left span {
            font-weight: bold;
            font-size: 18px;
            color: #f5b301;
        }
        .header-right a {
            background-color: #f5b301;
            color: black;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 6px;
        }

        .main-content {
            margin-top: 70px;
            margin-left: 220px;
            padding: 30px;
            background: transparent;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }
        .main-content h3 {
            color: black;
            margin-bottom: 30px;
            text-align: center;
        }

        .summary-row {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-bottom: 30px;
        }
        .summary-box {
            background-color: whitesmoke;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            width: 300px;
        }
        .summary-box h4 {
            color: #f5b301;
            margin-bottom: 10px;
        }
        .summary-box p {
            font-size: 22px;
            font-weight: bold;
            color: black;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <img src="image1.png">
    <a href="dashboard.php">Dashboard</a>
    <a href="categories.php">Categories</a>
    <a href="parking_logs.php">Parking Logs</a>
    <a href="manage_accounts.php">Manage Accounts</a>
    <a href="settings.php">Settings</a>
</div>

<div class="header">
    <div class="header-left">
        <span><?= $lang['welcome_admin'] ?></span>
    </div>
    <div class="header-right">
        <a href="../auth/logout.php"><?= $lang['logout'] ?></a>
    </div>
</div>

<div class="main-content">
    <h3><?= $lang['dashboard_summary'] ?></h3>

    <div class="summary-row">
        <div class="summary-box">
            <h4><?= $lang['vehicles_parked'] ?></h4>
            <p><?= $vehicles ?></p>
        </div>
        <div class="summary-box">
            <h4><?= $lang['departed_vehicles'] ?></h4>
            <p><?= $departed ?></p>
        </div>
    </div>

    <div class="summary-row">
        <div class="summary-box">
            <h4><?= $lang['available_slots'] ?></h4>
            <p><?= $available ?></p>
        </div>
        <div class="summary-box">
            <h4><?= $lang['total_slots'] ?></h4>
            <p><?= $total_slots ?></p>
        </div>
    </div>
</div>

<script>
let idleTime = 0;
const MAX_IDLE = 30; 

function resetTimer() {
    idleTime = 0;
}

['mousemove', 'keydown', 'scroll', 'click'].forEach(event => {
    document.addEventListener(event, resetTimer);
});

setInterval(() => {
    idleTime++;
    if (idleTime >= MAX_IDLE) {
        window.location.href = "../auth/logout.php";
    }
}, 1000);
</script>

</body>
</html>
