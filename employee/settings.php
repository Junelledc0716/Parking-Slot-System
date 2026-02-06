<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

$success = false;
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_employee_pass'])) {

    $old = $_POST['old_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $user = $conn->query("SELECT * FROM users WHERE role='employee' LIMIT 1")->fetch_assoc();

    if (!password_verify($old, $user['password'])) {
        $error = "Old password is incorrect.";
    } elseif ($new !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $new)) {
        $error = "Password is not strong enough.";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password='$hashed' WHERE id={$user['id']}");
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Settings</title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    font-family:Arial;
    height:100vh;
    background:url('imagine3.png') center/cover no-repeat fixed;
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
    padding:18px;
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
    font-weight:bold;
}

.main{
    margin-left:220px;
    margin-top:80px;
    padding:30px;
}

.settings-wrapper{
    display:flex;
    justify-content:center;
}

.settings-box{
    width:100%;
    max-width:520px;
    background:#fff;
    padding:30px;
    border-radius:15px;
    box-shadow:0 8px 18px rgba(0,0,0,.2);
}

/* Tabs */
.tabs{
    display:flex;
    margin-bottom:20px;
}
.tab{
    flex:1;
    padding:12px;
    text-align:center;
    cursor:pointer;
    font-weight:bold;
    border-bottom:3px solid transparent;
}
.tab.active{
    border-color:#f5b301;
    color:#f5b301;
}

.tab-content{display:none}
.tab-content.active{display:block}

input{
    width:100%;
    padding:12px;
    margin-bottom:12px;
    border:1px solid #ccc;
    border-radius:6px;
}
input[readonly],input[disabled]{background:#e6e6e6}

.password-hint{
    font-size:12px;
    color:#777;
    margin-bottom:10px;
}

.save-btn{
    width:100%;
    padding:12px;
    background:#000;
    color:#fff;
    border:none;
    border-radius:6px;
    cursor:pointer;
}
.save-btn:hover{background:#222}

.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.6);
    justify-content:center;
    align-items:center;
}
.modal-box{
    background:#fff;
    padding:30px;
    border-radius:10px;
    width:320px;
    text-align:center;
}
.modal-box h3{margin-bottom:10px;color:green}
.modal-box button{
    margin-top:15px;
    padding:10px 20px;
    background:#f5b301;
    border:none;
    border-radius:6px;
    font-weight:bold;
    cursor:pointer;
}
.error{
    color:red;
    text-align:center;
    margin-top:10px;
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
    <span>Settings</span>
    <a href="../auth/logout.php">Logout</a>
</div>

<div class="main">
<div class="settings-wrapper">
<div class="settings-box">

<div class="tabs">
    <div class="tab active" onclick="openTab('admin')">Admin Account</div>
    <div class="tab" onclick="openTab('employee')">Employee Account</div>
</div>

<div class="tab-content active" id="admin">
    <input type="text" value="admin@gspot.com" readonly>
    <input type="password" placeholder="Old Password" disabled>
    <input type="password" placeholder="New Password" disabled>
    <input type="password" placeholder="Re-type New Password" disabled>
    <button class="save-btn" disabled>Save Changes</button>
</div>

<div class="tab-content" id="employee">
<form method="POST">
    <input type="text" value="employee@gspot.com" readonly>
    <input type="password" name="old_password" placeholder="Old Password" required>
    <input type="password" name="new_password" id="empNew" placeholder="New Password" required>
    <input type="password" name="confirm_password" id="empConfirm" placeholder="Re-type New Password" required>

    <div class="password-hint">
        Password must be at least 8 characters and contain uppercase, lowercase, number, and special character.
    </div>

    <button class="save-btn" name="change_employee_pass">Save Changes</button>
</form>

<?php if($error): ?>
<div class="error"><?= $error ?></div>
<?php endif; ?>
</div>

</div>
</div>
</div>

<div class="modal" id="successModal" <?= $success ? "style='display:flex'" : "" ?>>
<div class="modal-box">
    <h3>Password Changed Successfully</h3>
    <p>Your password has been updated.</p>
    <button onclick="closeModal()">OK</button>
</div>
</div>

<script>
function openTab(tab){
    document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c=>c.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById(tab).classList.add('active');
}
function closeModal(){
    document.getElementById('successModal').style.display='none';
}
</script>

</body>
</html>
