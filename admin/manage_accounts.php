<?php
session_start();
include '../config/db.php';
include '../config/lang.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

date_default_timezone_set('Asia/Manila');

/* ================= ADD / UPDATE ACCOUNT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_account'])) {

    if (!empty($_POST['account_id'])) {
        // UPDATE
        $stmt = $conn->prepare("
            UPDATE accounts 
            SET id_number=?, surname=?, name=?, middle_initial=?, role=?
            WHERE id=?
        ");
        $stmt->bind_param(
            "sssssi",
            $_POST['id_number'],
            $_POST['surname'],
            $_POST['name'],
            $_POST['middle_initial'],
            $_POST['role'],
            $_POST['account_id']
        );
    } else {
        // INSERT
        $stmt = $conn->prepare("
            INSERT INTO accounts (id_number, surname, name, middle_initial, role)
            VALUES (?,?,?,?,?)
        ");
        $stmt->bind_param(
            "sssss",
            $_POST['id_number'],
            $_POST['surname'],
            $_POST['name'],
            $_POST['middle_initial'],
            $_POST['role']
        );
    }

    $stmt->execute();
    header("Location: manage_accounts.php");
    exit();
}

/* ================= TIME IN / TIME OUT ================= */
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $acc = $conn->query("SELECT * FROM accounts WHERE id=$id")->fetch_assoc();
    $now = date("Y-m-d H:i:s");

    if ($acc['status'] === 'inactive') {
        // TIME IN
        $conn->query("
            UPDATE accounts 
            SET status='active', time_in='$now', time_out=NULL 
            WHERE id=$id
        ");
    } else {
        // TIME OUT + SAVE ATTENDANCE
        $hours = round((strtotime($now) - strtotime($acc['time_in'])) / 3600, 2);
        $full  = $acc['surname'].", ".$acc['name']." ".$acc['middle_initial'];

        $stmt = $conn->prepare("
            INSERT INTO attendance
            (account_id, id_number, full_name, role, date, time_in, time_out, hours_worked)
            VALUES (?,?,?,?,CURDATE(),?,?,?)
        ");
        $stmt->bind_param(
            "isssssd",
            $acc['id'],
            $acc['id_number'],
            $full,
            $acc['role'],
            $acc['time_in'],
            $now,
            $hours
        );
        $stmt->execute();

        $conn->query("
            UPDATE accounts 
            SET status='inactive', time_out='$now' 
            WHERE id=$id
        ");
    }
    header("Location: manage_accounts.php");
    exit();
}

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM accounts WHERE id=$id");
    header("Location: manage_accounts.php");
    exit();
}

$accounts   = $conn->query("SELECT * FROM accounts ORDER BY id DESC");
$attendance = $conn->query("SELECT * FROM attendance ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Accounts</title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    font-family:Arial;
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
.header a,.add-btn{
    background:#f5b301;
    padding:8px 14px;
    border-radius:6px;
    text-decoration:none;
    color:#000;
    font-weight:bold;
}

.main{
    margin-left:220px;
    margin-top:80px;
    padding:30px;
}

table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    background:whitesmoke;
    margin-bottom:40px;
    border-radius:15px;
    overflow:hidden;
    box-shadow:0 4px 12px rgba(0,0,0,.15);
}
th,td{
    padding:12px;
    border:1px solid #f5b301;
    text-align:center;
}
th{background:#000;color:#f5b301}

.btn-in{
    background:#4CAF50;
    color:#fff;
    padding:6px 12px;
    border-radius:6px;
    text-decoration:none;
    font-weight:bold;
}
.btn-out{
    background:#e53935;
    color:#fff;
    padding:6px 12px;
    border-radius:6px;
    text-decoration:none;
    font-weight:bold;
}
.btn-in:hover,.btn-out:hover{opacity:.85}

.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.5);
    justify-content:center;
    align-items:center;
}
.modal-content{
    background:#fff;
    padding:30px;
    border-radius:10px;
    width:400px;
}
.modal-content input,select{
    width:100%;
    padding:12px;
    margin-bottom:10px;
}
.modal-content button{
    width:100%;
    padding:12px;
    background:#000;
    color:#fff;
    border:none;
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
    <span>Manage Accounts</span>
    <div>
        <a class="add-btn" onclick="openModal()">Add People</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</div>

<div class="main">

<h3>Accounts</h3>
<table>
<tr>
<th>ID No.</th><th>Full Name</th><th>Role</th>
<th>Status</th><th>Time In</th><th>Time Out</th><th>Action</th>
</tr>

<?php while($a=$accounts->fetch_assoc()): ?>
<tr>
<td><?= $a['id_number'] ?></td>
<td><?= $a['surname'].", ".$a['name']." ".$a['middle_initial'] ?></td>
<td><?= ucfirst($a['role']) ?></td>

<td>
<?php if($a['status']=='inactive'): ?>
    <a href="?toggle=<?= $a['id'] ?>" class="btn-in">TIME IN</a>
<?php else: ?>
    <a href="?toggle=<?= $a['id'] ?>" class="btn-out"
       onclick="return confirm('Time out this account?')">TIME OUT</a>
<?php endif; ?>
</td>

<td><?= $a['time_in'] ?></td>
<td><?= $a['time_out'] ?></td>

<td>
<a href="#" onclick='editAccount(<?= json_encode($a) ?>)'>Edit</a> |
<a href="?delete=<?= $a['id'] ?>" onclick="return confirm('Delete this account?')">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</table>

<h3>Attendance History (Admin Only)</h3>
<table>
<tr>
<th>ID No.</th><th>Name</th><th>Date</th>
<th>Time In</th><th>Time Out</th><th>Hours</th>
</tr>

<?php while($h=$attendance->fetch_assoc()): ?>
<tr>
<td><?= $h['id_number'] ?></td>
<td><?= $h['full_name'] ?></td>
<td><?= $h['date'] ?></td>
<td><?= $h['time_in'] ?></td>
<td><?= $h['time_out'] ?></td>
<td><?= $h['hours_worked'] ?></td>
</tr>
<?php endwhile; ?>
</table>

</div>

<div class="modal" id="modal">
<div class="modal-content">
<form method="POST">
<input type="hidden" name="add_account">
<input type="hidden" name="account_id" id="account_id">

<input name="id_number" placeholder="ID Number" required>
<input name="surname" placeholder="Surname" required>
<input name="name" placeholder="Name" required>
<input name="middle_initial" placeholder="M.I">
<select name="role">
<option value="employee">Employee</option>
<option value="admin">Admin</option>
</select>
<button>Save</button>
</form>
</div>
</div>

<script>
function openModal(){
    document.getElementById('modal').style.display='flex'
    document.getElementById('account_id').value=''
    document.querySelectorAll('.modal-content input').forEach(i=>i.value='')
}

function editAccount(data){
    openModal()
    document.getElementById('account_id').value=data.id
    document.querySelector('[name=id_number]').value=data.id_number
    document.querySelector('[name=surname]').value=data.surname
    document.querySelector('[name=name]').value=data.name
    document.querySelector('[name=middle_initial]').value=data.middle_initial
    document.querySelector('[name=role]').value=data.role
}

document.getElementById('modal').onclick=e=>{
    if(e.target.id==='modal')e.target.style.display='none'
}
</script>

</body>
</html>
