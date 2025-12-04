<?php
session_start();
require_once "PHPConnection.php"; // $conn (MySQLi)

$errors = [];

// Pre-set admin credentials
$ADMIN_USERNAME = "Admin12345";
$ADMIN_PASSWORD = "AdminPassword-1";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $user_type = trim($_POST["user_type"]); // student or admin

    if (empty($username)) $errors[] = "Please enter your username.";
    if (empty($password)) $errors[] = "Please enter your password.";

    if (empty($errors)) {

        // ========================================
        //   ADMIN LOGIN
        // ========================================
       if ($user_type === "admin") {
    
    $admin_username = "Admin12345";
    $admin_password = "AdminPassword-1";

    if ($username === $admin_username && $password === $admin_password) {
        $_SESSION['user'] = [
            'username' => $username,
            'name' => 'Admin User'
        ];
        $_SESSION['is_admin'] = 1; 
        header("Location: Adminpage.php");
        exit();
    } else {
        $errors[] = "Invalid admin credentials";
    }
}


        // ========================================
        //   STUDENT LOGIN
        // ========================================
        if ($user_type === "student") {

            $sql = "SELECT * FROM student WHERE student_id = ? LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                if (password_verify($password, $user["password"])) {

                    // Set student session values
                    $_SESSION["student_logged_in"] = true;
                    $_SESSION["student_id"] = $user["id"];
                    $_SESSION["student_student_id"] = $user["student_id"];
                    $_SESSION["student_name"] = $user["first_name"];

                    header("Location: Dashboard.php");
                    exit();
                } else {
                    $errors[] = "Incorrect password.";
                }
            } else {
                $errors[] = "Student ID does not exist.";
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - University Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
          * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --success: #2ecc71;
            --warning: #f39c12;
            --gray: #95a5a6;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        body {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .auth-container {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 2rem;
            width: 100%;
            max-width: 400px;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .auth-header h1 {
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .auth-header p {
            color: var(--gray);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .btn {
            display: inline-block;
            background-color: var(--secondary);
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: background-color 0.3s;
            width: 100%;
        }

        .btn:hover {
            background-color: #2980b9;
        }

        .auth-footer {
            text-align: center;
            margin-top: 1.5rem;
        }

        .auth-footer a {
            color: var(--secondary);
            text-decoration: none;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 2rem;
            color: white;
            font-size: 1.8rem;
            font-weight: bold;
        }

        .logo i {
            color: var(--secondary);
        }

        .university-name {
            text-align: center;
            color: white;
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }

        .user-type-container {
            display: flex;
            gap: 15px;
            margin-bottom: 1.5rem;
        }

        .user-type-option {
            flex: 1;
            text-align: center;
        }

        .user-type-radio {
            display: none;
        }

        .user-type-label {
            display: block;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }

        .user-type-radio:checked + .user-type-label {
            border-color: var(--secondary);
            background-color: #e8f4fd;
            color: var(--secondary);
        }

        .user-type-label:hover {
            border-color: var(--secondary);
        }

        .user-type-label i {
            margin-right: 8px;
        }

        .alert {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="logo">
        <i class="fas fa-vote-yea"></i>
        <span>University Voting System</span>
    </div>
    
    <div class="university-name">University of Digital Democracy</div>

    <div class="auth-container">
        <div class="auth-header">
            <h1>Login</h1>
            <p>University Voting System</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <div class="user-type-container">
                    <div class="user-type-option">
                        <input type="radio" id="student" name="user_type" value="student" class="user-type-radio" checked>
                        <label for="student" class="user-type-label">
                            <i class="fas fa-user-graduate"></i> Student
                        </label>
                    </div>
                    <div class="user-type-option">
                        <input type="radio" id="admin" name="user_type" value="admin" class="user-type-radio">
                        <label for="admin" class="user-type-label">
                            <i class="fas fa-user-shield"></i> Admin
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="username" class="form-label">
                    <span id="username-label">Student ID:</span>
                </label>
                <input type="text" id="username" name="username" class="form-control" placeholder="STU20001" required>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password:</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="*********" required>
            </div>

            <button type="submit" class="btn">LOGIN</button>
        </form>

        <div class="auth-footer">
            <p><a href="forgot_password.php">Forgot Password?</a></p>
            <p>New Student? <a href="PHPregistration.php">SIGN UP</a></p>
        </div>
    </div>

    <script>
        // Same JavaScript as above
        document.querySelectorAll('input[name="user_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const label = document.getElementById('username-label');
                const input = document.getElementById('username');
                
                if (this.value === 'admin') {
                    label.textContent = 'Admin Username:';
                    input.placeholder = 'admin123';
                } else {
                    label.textContent = 'Student ID:';
                    input.placeholder = 'STU20001';
                }
            });
        });
    </script>
</body>
</html>