<?php
session_start();
include '../config/db.php';
include '../config/lang.php';

// Admin session check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header('Location: login.php');
    exit();
}

date_default_timezone_set('Asia/Manila');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot   = strtoupper(trim($_POST['slot']));
    $floor  = $_POST['floor'];
    $vehicle= $_POST['vehicle'];
    $plate  = strtoupper(trim($_POST['plate']));
    $time   = $_POST['time'];

    $check = $conn->prepare("SELECT id FROM parking_slots WHERE slot_number=? AND is_occupied=1");
    $check->bind_param("s",$slot);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $error = "Slot already occupied";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO parking_slots 
            (slot_number,floor,vehicle_type,plate_number,entry_time,is_occupied)
            VALUES (?,?,?,?,?,1)
        ");
        $stmt->bind_param("sssss",$slot,$floor,$vehicle,$plate,$time);
        $stmt->execute();
        header("Location: categories.php");
        exit();
    }
}

// Fetch all parking slots for map
$allSlots = [
    '1st Floor' => ['A1','A2','A3','A4','A5','A6','A7','A8','A9','A10'],
    '2nd Floor' => ['B1','B2','B3','B4','B5','B6','B7','B8','B9','B10'],
    '3rd Floor' => ['C1','C2','C3','C4','C5','C6','C7','C8','C9','C10'],
    '4th Floor' => ['D1','D2','D3','D4','D5','D6','D7','D8','D9','D10']
];

$occupied = [];
$res = $conn->query("SELECT slot_number FROM parking_slots WHERE is_occupied=1");
while($r=$res->fetch_assoc()){
    $occupied[] = $r['slot_number'];
}

// Vehicle counts
$counts = ['Car'=>0,'Motor'=>0,'Truck'=>0,'Van'=>0];
$cq = $conn->query("SELECT vehicle_type FROM parking_slots WHERE is_occupied=1");
while($r=$cq->fetch_assoc()){
    $counts[$r['vehicle_type']]++;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Categories</title>
<style>
*{box-sizing:border-box}
body { margin: 0; font-family: Arial, sans-serif; background:url('imagine3.png') center/cover no-repeat; overflow:hidden; height:100vh; }

.sidebar {
    width:220px;
    background-color:white;
    padding:20px 10px;
    position:fixed;
    left:0; top:0; bottom:0;
    display:flex; flex-direction:column; align-items:center;
}
.sidebar img { height: 80px; margin-bottom: 60px; }
.sidebar a { display:block; color:#f5b301; text-decoration:none; padding:20px; width:100%; text-align:center; margin:10px 0; border-radius:30px; font-weight:bold; }
.sidebar a:hover{background:#f5b301;color:#000}

.header{position:fixed; left:220px; right:0; top:0; height:80px; background:#000; display:flex; justify-content:space-between; align-items:center; padding:0 30px;}
.header span{color:#f5b301;font-weight:bold}
.header a{background:#f5b301; padding:8px 14px; border-radius:6px; text-decoration:none; color:#000;}

.main{position:absolute; left:220px; top:80px; right:0; bottom:0; padding:20px 30px; overflow-y:auto; overflow-x:hidden;}

.container{display:grid; grid-template-columns:2fr 1fr; gap:20px;}

/* FORM BOX */
.form-box{
    background:#fff;
    padding:20px;
    border-radius:12px;
    margin-top:1px;
    position:relative;
}
.form-box label{font-weight:bold}
.form-box input,
.form-box select{
    width:100%;
    padding:12px;
    margin-bottom:15px;
    border-radius:6px;
    border:1px solid #ccc;
    box-shadow:0 2px 2px #f5b301;
    font-size:14px;
}
.form-box select{
    appearance: none;  /* Remove default dropdown arrow */
    background: url('data:image/svg+xml;utf8,<svg fill="black" height="20" viewBox="0 0 24 24" width="20" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5H7z"/></svg>') no-repeat right 10px center;
    background-size: 15px;
}
.form-box button{
    width:100%;
    padding:15px;
    background:#000;
    color:#fff;
    font-weight:bold;
    border:none;
    border-radius:6px;
    margin-top: 20px;
}
.form-box button:hover{background:#f5b301;color:#000}

/* Summary box */
.summary{
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 20px;
    box-shadow: 0 5px 5px #F5B301;
    background-color: black;
    padding: 20px;
    border-radius: 10px;
    width: 300px;
    text-align: center;
    font-size: 15px;
    font-weight: bold;
    margin-left: auto;
    margin-right: 20px;
}

.card{
    background:#fff;
    padding:20px;
    border-radius:10px;
    text-align:center;
    font-weight:bold;
    box-shadow:0 5px 5px #f5b301;
    width: 100%;
    margin-top: 30px;

}

#slotMap{
    display:none;
    position:absolute;
    top:50px; left:0;
    background:#fff;
    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
    box-shadow:0 5px 10px rgba(0,0,0,0.2);
    z-index:100;
}
.floor-label{font-weight:bold; margin-top:10px;}
.slot-btn{
    display:inline-block;
    width:40px;
    height:40px;
    line-height:40px;
    margin:4px;
    border-radius:6px;
    text-align:center;
    cursor:pointer;
    font-weight:bold;
    color:#fff;
    font-size:14px;
}
.available{background:green;}
.occupied{background:red;}

.error{color:red;margin-bottom:10px;text-align:center}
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
    <span>Parking Slot Categories</span>
    <a href="logout.php">Logout</a>
</div>

<div class="main">

<div class="container">

<!-- LEFT FORM -->
<div class="form-box">
<?php if($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
<form method="POST">
<label>Slot Number</label>
<input name="slot" id="slotInput" placeholder="Click to select slot" autocomplete="off" required>

<div id="slotMap">
<?php foreach($allSlots as $floorName=>$floorSlots): ?>
<div class="floor-label"><?= $floorName ?></div>
<?php foreach($floorSlots as $s): 
$cls = in_array($s,$occupied)?'occupied':'available';
?>
<div class="slot-btn <?= $cls ?>" data-slot="<?= $s ?>" data-floor="<?= $floorName ?>"><?= $s ?></div>
<?php endforeach; ?>
<?php endforeach; ?>
</div>

<label>Floor</label>
<select name="floor" id="floorSelect" required>
<option value="">Select Floor</option>
<option>1st Floor</option>
<option>2nd Floor</option>
<option>3rd Floor</option>
<option>4th Floor</option>
</select>

<label>Vehicle Type</label>
<select name="vehicle">
<option>Car</option>
<option>Motor</option>
<option>Truck</option>
<option>Van</option>
</select>

<label>Plate Number</label>
<input name="plate" placeholder="ABC1234" required>

<label>Entry Date and Time</label>
<input type="datetime-local" name="time" required>

<button>Add Vehicle</button>
</form>
</div>

<div class="summary">
<div class="card">🚗 Cars: <?= $counts['Car'] ?></div>
<div class="card">🏍 Motors: <?= $counts['Motor'] ?></div>
<div class="card">🚚 Trucks: <?= $counts['Truck'] ?></div>
<div class="card">🚐 Vans: <?= $counts['Van'] ?></div>
</div>

</div>

<script>
const slotInput = document.getElementById('slotInput');
const slotMap = document.getElementById('slotMap');
const floorSelect = document.getElementById('floorSelect');

slotInput.addEventListener('click',()=>{
    slotMap.style.display = 'block';
});

document.querySelectorAll('.slot-btn').forEach(btn=>{
    btn.addEventListener('click',()=>{
        const slot = btn.dataset.slot;
        const floor = btn.dataset.floor;
        slotInput.value = slot;
        floorSelect.value = floor;
        slotMap.style.display = 'none';
    });
});

document.addEventListener('click',(e)=>{
    if(!slotMap.contains(e.target) && e.target!==slotInput){
        slotMap.style.display = 'none';
    }
});
</script>

</body>
</html>
