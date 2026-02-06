<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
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
    <input type="text" placeholder="Admin Username">
    <input type="password" placeholder="Old Password">
    <input type="password" id="adminNew" placeholder="New Password">
    <input type="password" id="adminConfirm" placeholder="Re-type New Password">

    <div class="password-hint">
        Password must be at least 8 characters and contain uppercase, lowercase, number, and special character.
    </div>

    <button class="save-btn" onclick="validateAdmin()">Save Changes</button>
</div>

<div class="tab-content" id="employee">
    <input type="text" placeholder="Employee Username">
    <input type="password" placeholder="Old Password">
    <input type="password" id="empNew" placeholder="New Password">
    <input type="password" id="empConfirm" placeholder="Re-type New Password">

    <div class="password-hint">
        Password must be at least 8 characters and contain uppercase, lowercase, number, and special character.
    </div>

    <button class="save-btn" onclick="validateEmployee()">Save Changes</button>
</div>

</div>
</div>
</div>

<div class="modal" id="successModal">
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

function strongPassword(p){
    return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/.test(p);
}

function validateAdmin(){
    let p1=document.getElementById('adminNew').value;
    let p2=document.getElementById('adminConfirm').value;

    if(!strongPassword(p1)){
        alert("Password is not strong enough.");
        return;
    }
    if(p1!==p2){
        alert("Passwords do not match.");
        return;
    }
    showModal();
}

function validateEmployee(){
    let p1=document.getElementById('empNew').value;
    let p2=document.getElementById('empConfirm').value;

    if(!strongPassword(p1)){
        alert("Password is not strong enough.");
        return;
    }
    if(p1!==p2){
        alert("Passwords do not match.");
        return;
    }
    showModal();
}

function showModal(){
    document.getElementById('successModal').style.display='flex';
}
function closeModal(){
    document.getElementById('successModal').style.display='none';
}
</script>

</body>
</html>
