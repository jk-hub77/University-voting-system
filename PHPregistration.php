<?php
require "PHPConnection.php";
session_start();

$errors = [];
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Receive fields
    $firstName = trim($_POST['firstName']);
    $lastName  = trim($_POST['lastName']);
    $studentId = trim($_POST['studentId']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $agreeTerms = isset($_POST['agreeTerms']);

    // VALIDATION -------------------------
    if (!$firstName || !$lastName || !$studentId || !$email || !$password || !$confirmPassword) {
        $errors['general'] = "All fields are required.";
    }

    if (!preg_match("/^[A-Za-z]{2,}$/", $firstName)) {
        $errors['firstName'] = "First name must be letters only (min 3).";
    }

    if (!preg_match("/^[A-Za-z]{2,}$/", $lastName)) {
        $errors['lastName'] = "Last name must be letters only (min 3).";
    }

    if (!preg_match("/^STU\d{5}$/", $studentId)) {
        $errors['studentId'] = "Student ID must match format: STU12345.";
    }

    if (!preg_match("/^[A-Za-z0-9._%+-]+@university\.edu$/", $email)) {
        $errors['email'] = "Email must end with @university.edu";
    }

    // Password rules
    $pass_ok = preg_match("/[A-Z]/", $password) &&
               preg_match("/[a-z]/", $password) &&
               preg_match("/\d/", $password) &&
               preg_match("/[!@#$%^&*()_\-+=\[\]{};:'\"\\|,.<>\/?]/", $password) &&
               strlen($password) >= 8;

    if (!$pass_ok) {
        $errors['password'] = "Password must meet all requirements.";
    }

    if ($password !== $confirmPassword) {
        $errors['confirmPassword'] = "Passwords do not match.";
    }

    if (!$agreeTerms) {
        $errors['agreeTerms'] = "You must agree to the terms.";
    }

    // STOP IF ERRORS
    if (empty($errors)) {

        // Duplicate check
        $check = $conn->prepare("SELECT * FROM student WHERE email = ? OR student_id = ?");
        $check->bind_param("ss", $email, $studentId);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $errors['general'] = "Email or Student ID already exists.";
        } else {
            // INSERT USER
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $insert = $conn->prepare("
                INSERT INTO student (student_id, first_name, last_name, email, password, has_voted, is_admin)
                VALUES (?, ?, ?, ?, ?, 0, 0)
            ");
            $insert->bind_param("sssss", $studentId, $firstName, $lastName, $email, $hashed);

            if ($insert->execute()) {
                $success_message = "Account created successfully!";
                header("refresh:2; url=Dashboard.php");
            } else {
                $errors['general'] = "Database error. Try again.";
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
    <title>Register - University Voting System</title>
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
            max-width: 500px;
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
            position: relative;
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

        .form-control.error {
            border-color: var(--accent);
        }

        .form-control.success {
            border-color: var(--success);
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

        .btn:disabled {
            background-color: var(--gray);
            cursor: not-allowed;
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

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .password-strength {
            height: 5px;
            background-color: #ecf0f1;
            border-radius: 5px;
            margin-top: 5px;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            border-radius: 5px;
            transition: width 0.3s, background-color 0.3s;
        }

        .password-weak {
            background-color: #e74c3c;
            width: 25%;
        }

        .password-medium {
            background-color: #f39c12;
            width: 50%;
        }

        .password-strong {
            background-color: #2ecc71;
            width: 100%;
        }

        .terms {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 1.5rem;
        }

        .terms label {
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .terms a {
            color: var(--secondary);
            text-decoration: none;
        }

        .terms a:hover {
            text-decoration: underline;
        }

        .error-message {
            color: var(--accent);
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .success-message {
            color: var(--success);
            font-size: 0.9rem;
            margin-top: 10px;
            text-align: center;
            padding: 10px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 5px;
        }

        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .alert-error {
            background-color: #fdecea;
            color: #c62828;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .requirements-list {
            font-size: 0.8rem;
            color: var(--gray);
            margin-top: 5px;
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 3px;
        }

        .requirement i {
            font-size: 0.7rem;
        }

        .requirement.met {
            color: var(--success);
        }

        .requirement.unmet {
            color: var(--gray);
        }

        @media (max-width: 480px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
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
            <h1>Create Account</h1>
            <p>University Voting System</p>
        </div>
        
        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($errors) && !empty($errors)): ?>
            <div class="alert alert-error">

            </div>
        <?php endif; ?>
        
        <form id="registerForm" method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="firstName" class="form-label">First Name:</label>
                    <input type="text" id="firstName" name="firstName" class="form-control <?php echo isset($errors['firstName']) ? 'error' : ''; ?>" 
                           placeholder="John" value="<?php echo isset($firstName) ? htmlspecialchars($firstName) : ''; ?>" required>
                    <?php if (isset($errors['firstName'])): ?>
                        <div class="error-message"><?php echo htmlspecialchars($errors['firstName']); ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="lastName" class="form-label">Last Name:</label>
                    <input type="text" id="lastName" name="lastName" class="form-control <?php echo isset($errors['lastName']) ? 'error' : ''; ?>" 
                           placeholder="Doe" value="<?php echo isset($lastName) ? htmlspecialchars($lastName) : ''; ?>" required>
                    <?php if (isset($errors['lastName'])): ?>
                        <div class="error-message"><?php echo htmlspecialchars($errors['lastName']); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="studentId" class="form-label">Student ID:</label>
                <input type="text" id="studentId" name="studentId" class="form-control <?php echo isset($errors['studentId']) ? 'error' : ''; ?>" 
                       placeholder="STU20001" value="<?php echo isset($studentId) ? htmlspecialchars($studentId) : ''; ?>" required>
                <?php if (isset($errors['studentId'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['studentId']); ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="email" class="form-label">University Email:</label>
                <input type="email" id="email" name="email" class="form-control <?php echo isset($errors['email']) ? 'error' : ''; ?>" 
                       placeholder="john.doe@university.edu" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                <?php if (isset($errors['email'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['email']); ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Password:</label>
                <input type="password" id="password" name="password" class="form-control <?php echo isset($errors['password']) ? 'error' : ''; ?>" 
                       placeholder="*********" required>
                <div class="password-strength">
                    <div class="password-strength-bar" id="passwordStrength"></div>
                </div>
                <div class="requirements-list" id="passwordRequirements">
                    <div class="requirement unmet" id="reqLength">
                        <i class="fas fa-circle"></i> At least 8 characters
                    </div>
                    <div class="requirement unmet" id="reqUpper">
                        <i class="fas fa-circle"></i> One uppercase letter
                    </div>
                    <div class="requirement unmet" id="reqLower">
                        <i class="fas fa-circle"></i> One lowercase letter
                    </div>
                    <div class="requirement unmet" id="reqNumber">
                        <i class="fas fa-circle"></i> One number
                    </div>
                    <div class="requirement unmet" id="reqSpecial">
                        <i class="fas fa-circle"></i> One special character
                    </div>
                </div>
                <?php if (isset($errors['password'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['password']); ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="confirmPassword" class="form-label">Confirm Password:</label>
                <input type="password" id="confirmPassword" name="confirmPassword" class="form-control <?php echo isset($errors['confirmPassword']) ? 'error' : ''; ?>" 
                       placeholder="*********" required>
                <?php if (isset($errors['confirmPassword'])): ?>
                    <div class="error-message"><?php echo htmlspecialchars($errors['confirmPassword']); ?></div>
                <?php endif; ?>
            </div>
            
            <div class="terms">
                <input type="checkbox" id="agreeTerms" name="agreeTerms" <?php echo (isset($agreeTerms) && $agreeTerms) ? 'checked' : ''; ?> required>
                <label for="agreeTerms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></label>
            </div>
            <?php if (isset($errors['agreeTerms'])): ?>
                <div class="error-message" style="margin-top: -10px; margin-bottom: 15px;"><?php echo htmlspecialchars($errors['agreeTerms']); ?></div>
            <?php endif; ?>
            
            <button type="submit" class="btn">Create Account</button>
        </form>
        
        <div class="auth-footer">
            <p>Already have an account? <a href="PHPLogin.php">SIGN IN</a></p>
        </div>
    </div>

    <script>
        // Client-side validation functions
        function validateName(name) {
            return name.length >= 2 && /^[a-zA-Z]+$/.test(name);
        }
           
        function validateStudentId(studentId) {
            const pattern = /^STU\d{5}$/;
            return pattern.test(studentId);
        }
        
        function validateEmail(email) {
            const pattern = /^[a-zA-Z0-9._%+-]+@university\.edu$/;
            return pattern.test(email);
        }
        
        function validatePassword(password) {
            const hasMinLength = password.length >= 8;
            const hasUpperCase = /[A-Z]/.test(password);
            const hasLowerCase = /[a-z]/.test(password);
            const hasNumbers = /\d/.test(password);
            const hasSpecialChar = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password);
            
            return {
                isValid: hasMinLength && hasUpperCase && hasLowerCase && hasNumbers && hasSpecialChar,
                requirements: {
                    length: hasMinLength,
                    upper: hasUpperCase,
                    lower: hasLowerCase,
                    number: hasNumbers,
                    special: hasSpecialChar
                }
            };
        }
        
        function validateConfirmPassword(password, confirmPassword) {
            return password === confirmPassword && password.length > 0;
        }
        
        // Update password strength indicator
        function updatePasswordStrength(password) {
            const strengthBar = document.getElementById('passwordStrength');
            const validation = validatePassword(password);
            const requirements = validation.requirements;
            
            // Reset classes
            strengthBar.className = 'password-strength-bar';
            
            // Update requirement indicators
            document.getElementById('reqLength').className = requirements.length ? 'requirement met' : 'requirement unmet';
            document.getElementById('reqUpper').className = requirements.upper ? 'requirement met' : 'requirement unmet';
            document.getElementById('reqLower').className = requirements.lower ? 'requirement met' : 'requirement unmet';
            document.getElementById('reqNumber').className = requirements.number ? 'requirement met' : 'requirement unmet';
            document.getElementById('reqSpecial').className = requirements.special ? 'requirement met' : 'requirement unmet';
            
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                return false;
            }
            
            // Calculate strength
            let strength = 0;
            if (requirements.length) strength += 20;
            if (requirements.upper) strength += 20;
            if (requirements.lower) strength += 20;
            if (requirements.number) strength += 20;
            if (requirements.special) strength += 20;
            
            // Update strength bar
            strengthBar.style.width = `${strength}%`;
            
            if (strength <= 40) {
                strengthBar.classList.add('password-weak');
            } else if (strength <= 80) {
                strengthBar.classList.add('password-medium');
            } else {
                strengthBar.classList.add('password-strong');
            }
            
            return validation.isValid;
        }
        
        // Update validation UI
        function updateValidationUI(fieldId, isValid, errorMessage = '') {
            const field = document.getElementById(fieldId);
            const errorElement = field.parentElement.querySelector('.error-message');
            
            if (isValid) {
                field.classList.remove('error');
                field.classList.add('success');
                if (errorElement && !errorElement.hasAttribute('data-server-error')) {
                    errorElement.style.display = 'none';
                }
            } else {
                field.classList.remove('success');
                field.classList.add('error');
                if (errorElement && !errorElement.hasAttribute('data-server-error')) {
                    errorElement.textContent = errorMessage;
                    errorElement.style.display = 'block';
                }
            }
        }
        
        // Check if form is valid
        function isFormValid() {
            const firstName = document.getElementById('firstName').value;
            const lastName = document.getElementById('lastName').value;
            const studentId = document.getElementById('studentId').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const agreeTerms = document.getElementById('agreeTerms').checked;
            
            return validateName(firstName) && 
                   validateName(lastName) && 
                   validateStudentId(studentId) && 
                   validateEmail(email) && 
                   validatePassword(password).isValid && 
                   validateConfirmPassword(password, confirmPassword) && 
                   agreeTerms;
        }
        
        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            // Mark server-side error messages
            document.querySelectorAll('.error-message').forEach(el => {
                if (el.textContent.trim() !== '') {
                    el.setAttribute('data-server-error', 'true');
                }
            });
            
            // Add event listeners for real-time validation
            document.getElementById('firstName').addEventListener('input', function() {
                const isValid = validateName(this.value);
                updateValidationUI('firstName', isValid, 'First name must be at least 2 letters and contain only alphabets');
            });
            
            document.getElementById('lastName').addEventListener('input', function() {
                const isValid = validateName(this.value);
                updateValidationUI('lastName', isValid, 'Last name must be at least 2 letters and contain only alphabets');
            });
            
            document.getElementById('studentId').addEventListener('input', function() {
                const isValid = validateStudentId(this.value);
                updateValidationUI('studentId', isValid, 'Student ID must be in format: STU followed by 5 numbers (e.g., STU20001)');
            });
            
            document.getElementById('email').addEventListener('input', function() {
                const isValid = validateEmail(this.value);
                updateValidationUI('email', isValid, 'Please enter a valid university email address (must end with @university.edu)');
            });
            
            document.getElementById('password').addEventListener('input', function() {
                const isValid = updatePasswordStrength(this.value);
                updateValidationUI('password', isValid, 'Password does not meet all requirements');
                
                // Also validate confirm password when password changes
                const confirmPassword = document.getElementById('confirmPassword').value;
                const confirmValid = validateConfirmPassword(this.value, confirmPassword);
                updateValidationUI('confirmPassword', confirmValid, 'Passwords do not match');
            });
            
            document.getElementById('confirmPassword').addEventListener('input', function() {
                const password = document.getElementById('password').value;
                const isValid = validateConfirmPassword(password, this.value);
                updateValidationUI('confirmPassword', isValid, 'Passwords do not match');
            });
            
            document.getElementById('agreeTerms').addEventListener('change', function() {
                // Optional: You can add visual feedback for terms agreement
            });
            
            // Form submission with client-side validation
            document.getElementById('registerForm').addEventListener('submit', function(e) {
                if (!isFormValid()) {
                    e.preventDefault();
                    alert('Please fix all validation errors before submitting.');
                    return false;
                }
                return true;
            });
        });
    </script>
</body>
</html>