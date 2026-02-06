<?php
session_start();
include '../config/db.php';
include '../config/lang.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

date_default_timezone_set('Asia/Manila');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_history_id'])) {
    $deleteId = (int)$_POST['delete_history_id'];

    $stmt = $conn->prepare("DELETE FROM departed_logs WHERE id=?");
    $stmt->bind_param("i", $deleteId);
    $stmt->execute();
    $stmt->close();

    header("Location: parking_logs.php");
    exit();
}


if (isset($_GET['depart_id'])) {
    $departId = (int)$_GET['depart_id'];

    $get = $conn->prepare("SELECT * FROM parking_slots WHERE id=?");
    $get->bind_param("i", $departId);
    $get->execute();
    $data = $get->get_result()->fetch_assoc();
    $get->close();

    if ($data) {
        $exitTime = date("Y-m-d H:i:s");

        $floor = match(substr($data['slot_number'], 0, 1)) {
            'A' => '1st Floor',
            'B' => '2nd Floor',
            'C' => '3rd Floor',
            'D' => '4th Floor',
            default => 'Unknown'
        };

        $insert = $conn->prepare("
            INSERT INTO departed_logs
            (slot_number, vehicle_type, plate_number, floor, entry_time, exit_time)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insert->bind_param(
            "ssssss",
            $data['slot_number'],
            $data['vehicle_type'],
            $data['plate_number'],
            $floor,
            $data['entry_time'],
            $exitTime
        );
        $insert->execute();
        $insert->close();

        $del = $conn->prepare("DELETE FROM parking_slots WHERE id=?");
        $del->bind_param("i", $departId);
        $del->execute();
        $del->close();

        $conn->query("
        UPDATE dashboard_stats 
        SET departed_vehicles = departed_vehicles + 1 
        WHERE id = 1
");

    }

    header("Location: parking_logs.php");
    exit();
}

$activeLogs  = $conn->query("SELECT * FROM parking_slots ORDER BY id DESC");
$historyLogs = $conn->query("SELECT * FROM departed_logs ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $lang['parking_logs'] ?></title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    font-family:Arial;
    height:100vh;
    overflow:hidden;
    background:url('imagine3.png') center/cover no-repeat;
}
.sidebar{
    width:220px;
    background:#fff;
    padding:20px 10px;
    position:fixed;
    top:0;bottom:0;
    display:flex;
    flex-direction:column;
    align-items:center;
}
.sidebar img{height:80px;margin-bottom:60px}
.sidebar a{
    display:block;
    color:#f5b301;
    text-decoration:none;
    padding:20px;
    width:100%;
    text-align:center;
    margin:10px 0;
    border-radius:30px;
    font-weight:bold;
}
.sidebar a:hover{background:#f5b301;color:#000}

.header{
    position:fixed;
    left:220px;right:0;top:0;
    height:80px;
    background:#000;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 30px;
}
.header span{color:#f5b301;font-weight:bold}
.header a{
    background:#f5b301;
    padding:8px 14px;
    border-radius:6px;
    text-decoration:none;
    color:#000;
}

.main-content{
    position:absolute;
    left:220px;
    top:80px;
    right:0;
    bottom:0;
    padding:30px;
    overflow-y:auto;
}


table{
    width:100%;
    border-collapse:separate;   
    border-spacing:0;
    background:whitesmoke;
    margin-bottom:40px;
    border-radius:15px;        
    overflow:hidden;            
    box-shadow:0 4px 12px rgba(0,0,0,0.15);
}

th,td{
    padding:14px;
    border:1px solid #f5b301;
    text-align:center;
}
th{
    background:black;
    color:#f5b301;
}

.depart-btn{
    background:#000;
    color:#fff;
    padding:8px 14px;
    border-radius:6px;
    text-decoration:none;
}
.depart-btn:hover{background:#f5b301;color:#000}

.history-row{
    cursor:pointer;
}
.history-row:hover{
    background:#fdf4ce;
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
    <span><?= $lang['active_logs'] ?></span>
    <a href="logout.php"><?= $lang['logout'] ?></a>
</div>

<div class="main-content">

<h3><?= $lang['active_logs'] ?></h3>
<table>
<tr>
<th>Slot</th>
<th>Vehicle</th>
<th>Plate</th>
<th>Time In</th>
<th>Action</th>
</tr>
<?php while($row=$activeLogs->fetch_assoc()): ?>
<tr>
<td><?= $row['slot_number'] ?></td>
<td><?= $row['vehicle_type'] ?></td>
<td><?= $row['plate_number'] ?></td>
<td><?= $row['entry_time'] ?></td>
<td>
<a class="depart-btn"
   href="?depart_id=<?= $row['id'] ?>"
   onclick="return confirm('Depart this vehicle?')">
   Departed
</a>
</td>
</tr>
<?php endwhile; ?>
</table>

<h3><?= $lang['parking_history'] ?></h3>
<table>
<tr>
<th>Slot</th>
<th>Vehicle</th>
<th>Plate</th>
<th>Floor</th>
<th>Time In</th>
<th>Time Out</th>
</tr>
<?php while($h=$historyLogs->fetch_assoc()): ?>
<tr class="history-row" data-id="<?= $h['id'] ?>">
<td><?= $h['slot_number'] ?></td>
<td><?= $h['vehicle_type'] ?></td>
<td><?= $h['plate_number'] ?></td>
<td><?= $h['floor'] ?></td>
<td><?= $h['entry_time'] ?></td>
<td><?= $h['exit_time'] ?></td>
</tr>
<?php endwhile; ?>
</table>

<form method="POST" id="deleteForm" style="display:none;">
<input type="hidden" name="delete_history_id" id="deleteId">
</form>

</div>

<script>
document.querySelectorAll('.history-row').forEach(row=>{
    row.addEventListener('click',()=>{
        if(confirm("Are you sure you want to delete this parking history?")){
            document.getElementById('deleteId').value = row.dataset.id;
            document.getElementById('deleteForm').submit();
        }
    });
});
</script>

</body>
</html>
