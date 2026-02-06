<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['lock_time'])) {
    $_SESSION['lock_time'] = 0;
}

if ($_SESSION['login_attempts'] >= 3) {
    $remaining = 30 - (time() - $_SESSION['lock_time']);
    if ($remaining > 0) {
        $error = "Too many failed attempts. Try again in {$remaining} seconds.";
    } else {
        // Reset lock after 30 seconds
        $_SESSION['login_attempts'] = 0;
        $_SESSION['lock_time'] = 0;
    }
}

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit();
    } elseif ($_SESSION['role'] === 'employee') {
        header('Location: ../employee/dashboard.php');
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {

    $username = $_POST['username'];
    $password = $_POST['password'];
    $role     = $_POST['role'];

    // Prepared statement
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND role=? LIMIT 1");
    $stmt->bind_param("ss", $username, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            $_SESSION['login_attempts'] = 0;
            $_SESSION['lock_time'] = 0;

            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['id'] = $user['id'];

            if ($user['role'] === 'admin') {
                header('Location: ../admin/dashboard.php');
            } else {
                header('Location: ../employee/dashboard.php');
            }
            exit();
        } 
        else {
        
            $_SESSION['login_attempts']++;

            if ($_SESSION['login_attempts'] >= 3) {
                $_SESSION['lock_time'] = time();
                $error = "Too many failed attempts. Locked for 30 seconds.";
            } else {
                $error = "Invalid password.";
            }
        }
    } 
    else {
        
        $_SESSION['login_attempts']++;

        if ($_SESSION['login_attempts'] >= 3) {
            $_SESSION['lock_time'] = time();
            $error = "Too many failed attempts. Locked for 30 seconds.";
        } else {
            $error = "Invalid login credentials.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>G-Spot Parking Login</title>
    <style>
        * { box-sizing: border-box; margin:0; padding:0; }

        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(to bottom, #f7dd88ff, #ffbb00ff);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-box {
            background-color: rgba(255,255,255,0.95);
            padding: 40px 30px;
            border-radius: 12px;
            width: 360px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            position: relative;
        }

        .login-box img {
            width: 180px;
            height: 120px;
            object-fit: contain;
            margin-bottom: -60px;
            margin-top: -10px;
        }

        .login-box h4 {
            margin-bottom: 20px;
            margin-top: 50px;
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }

        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }

        .input-flex {
            display: flex;
            align-items: center;
            margin: 8px 0;
            position: relative;
        }

        .input-flex select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            appearance: none;
            background: white url('data:image/svg+xml;utf8,<svg fill="%23333" height="12" viewBox="0 0 24 24" width="12" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/></svg>') no-repeat right 12px center;
            background-size: 12px;
        }

        .password-container { 
            position: relative; 
            margin-top: 8px;
        }

        .eye-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
        }

        button {
            width: 50%;
            padding: 12px;
            margin-top: 10px;
            background-color: rgb(14,0,0);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
        }

        button:hover {
            background-color: #F5B301;
        }

        .error {
            color: red;
            margin-top: 12px;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="login-box">
    <img src="../image2.png" alt="Logo">
    <h4 id="loginHeader">ADMIN</h4>

    <div class="input-flex">
        <select id="roleSelect" onchange="changeRole()">
            <option value="admin" selected>Admin</option>
            <option value="employee">Employee</option>
        </select>
    </div>

    <form method="POST">
        <input type="hidden" name="role" id="roleInput" value="admin">
        <input type="text" name="username" id="username" placeholder="Email / Username" required><br>

        <div class="password-container">
            <input type="password" name="password" id="password" placeholder="Password" required>
            <span class="eye-icon" onclick="togglePassword()">👁️</span>
        </div>

        <button type="submit">Login</button>
    </form>

    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
</div>

<script>
function togglePassword() {
    var passwordField = document.getElementById('password');
    var eyeIcon = document.querySelector('.eye-icon');
    if(passwordField.type === "password"){
        passwordField.type = "text";
        eyeIcon.innerHTML = "🙈";   
    } else {
        passwordField.type = "password";
        eyeIcon.innerHTML = "👁️";
    }
}

function changeRole() {
    var role = document.getElementById('roleSelect').value;
    document.getElementById('roleInput').value = role;
    var header = document.getElementById('loginHeader');
    header.textContent = role === "admin" ? "ADMIN" : "USER";
}
</script>

</body>
</html>
