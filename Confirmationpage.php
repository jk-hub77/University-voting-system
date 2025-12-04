<?php
require_once "PHPConnection.php";
require_once "SessionManager.php";

// Send email
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_student(); // ensure user is logged in

$student_id = current_student_id();
$student_email = $_SESSION['student_email'] ?? null;

$receipt_code = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Votes posted from JS
    $votes = $_POST["votes"] ?? [];
    $election_id = $_POST["election_id"] ?? 1;

    // Fetch position names
    $positionNames = [];
    $posQuery = $conn->query("SELECT id, position_name FROM positions");
    while ($row = $posQuery->fetch_assoc()) {
        $positionNames[$row["id"]] = $row["position_name"];
    }

    // Fetch candidate names
    $candidateNames = [];
    $ids = implode(",", array_values($votes));
    if (!empty($ids)) {
        $res = $conn->query("SELECT id, candidate_name FROM candidates WHERE id IN ($ids)");
        while ($row = $res->fetch_assoc()) {
            $candidateNames[$row["id"]] = $row["candidate_name"];
        }
    }

    // Insert votes into DB
    foreach ($votes as $position_id => $candidate_id) {
        if (!$candidate_id) continue;
        $stmt = $conn->prepare("
            INSERT INTO votes (student_id, candidate_id, position_id, election_id, vote_date)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiii", $student_id, $candidate_id, $position_id, $election_id);
        $stmt->execute();
        $stmt->close();
    }

    // Generate receipt
    $receipt_code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 10));

    require "PHPMailer/src/Exception.php";
    require "PHPMailer/src/PHPMailer.php";
    require "PHPMailer/src/SMTP.php";

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your_email@gmail.com';
        $mail->Password = 'your-app-password';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('your_email@gmail.com', 'University Voting System');
        $mail->addAddress($student_email);

        $mail->isHTML(true);
        $mail->Subject = "Your Vote Confirmation (Receipt Code: $receipt_code)";

        $emailBody = "<h3>Your Voting Confirmation</h3><ul>";
        foreach ($votes as $pos_id => $cand_id) {
            $pName = $positionNames[$pos_id] ?? "Unknown Position";
            $cName = $candidateNames[$cand_id] ?? "Unknown Candidate";
            $emailBody .= "<li><strong>$pName</strong>: $cName</li>";
        }
        $emailBody .= "</ul><p>Your receipt code: <strong>$receipt_code</strong></p>";
        $emailBody .= "<p>Keep this code as proof your vote was received.</p>";

        $mail->Body = $emailBody;
        $mail->send();

    } catch (Exception $e) {
        // Email failure does not block vote submission
    }

    // Return JSON response for AJAX (optional)
    echo json_encode([
        "status" => "success",
        "receipt_code" => $receipt_code
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Your Vote - University Voting System</title>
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
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        header {
            background-color: var(--primary);
            color: white;
            padding: 1rem 0;
            box-shadow: var(--shadow);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo i {
            color: var(--secondary);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 20px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        nav a:hover {
            color: var(--secondary);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        main {
            min-height: calc(100vh - 140px);
            padding: 2rem 0;
        }

        footer {
            background-color: var(--dark);
            color: white;
            text-align: center;
            padding: 1.5rem 0;
            margin-top: 2rem;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .btn {
            display: inline-block;
            background-color: var(--secondary);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: #2980b9;
        }

        .btn-success {
            background-color: var(--success);
        }

        .btn-success:hover {
            background-color: #27ae60;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--secondary);
            color: var(--secondary);
        }

        .btn-outline:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }

        h1 {
            color: var(--primary);
            margin-bottom: 1.5rem;
        }

        .voting-progress {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
        }

        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            position: relative;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #ecf0f1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-bottom: 10px;
            z-index: 1;
        }

        .step-active .step-number {
            background-color: var(--secondary);
            color: white;
        }

        .step-completed .step-number {
            background-color: var(--success);
            color: white;
        }

        .step-label {
            font-size: 0.9rem;
            text-align: center;
        }

        .progress-step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 20px;
            left: 50%;
            width: 100%;
            height: 2px;
            background-color: #ecf0f1;
            z-index: 0;
        }

        .step-completed:not(:last-child)::after {
            background-color: var(--success);
        }

        .confirmation-details {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1.5rem 0;
        }

        .receipt-code {
            background-color: #2c3e50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            font-family: monospace;
            font-size: 1.2rem;
            letter-spacing: 1px;
            margin: 1rem 0;
        }

        .action-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background-color: var(--success);
            color: white;
            border-radius: 5px;
            box-shadow: var(--shadow);
            display: none;
            z-index: 1000;
        }

        .selection-item {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .selection-item:last-child {
            border-bottom: none;
        }

        .no-selection {
            color: var(--gray);
            font-style: italic;
        }

        .email-display {
            color: var(--secondary);
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }

            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }

            .voting-progress {
                flex-direction: column;
                gap: 20px;
            }

            .progress-step:not(:last-child)::after {
                display: none;
            }

            .action-buttons {
                flex-direction: column;
                gap: 10px;
            }

            .action-buttons .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-vote-yea"></i>
                <span>University Voting System</span>
            </div>
            <nav>
                <ul>
                    <li><a href="Dashboard.php">Dashboard</a></li>
                    <li><a href="ElectionResultspage.php">Results</a></li>
                    <li><a href="#">Help</a></li>
                </ul>
            </nav>
            <div class="user-info">
                <div class="user-avatar">JD</div>
                <span>John Doe</span>
            </div>
        </div>
    </header>

    <main class="container">
        <h1>Student Council Elections 2025</h1>
        
        <div class="voting-progress">
            <div class="progress-step step-completed">
                <div class="step-number">1</div>
                <div class="step-label">President</div>
            </div>
            <div class="progress-step step-completed">
                <div class="step-number">2</div>
                <div class="step-label">Vice President</div>
            </div>
            <div class="progress-step step-completed">
                <div class="step-number">3</div>
                <div class="step-label">Treasurer</div>
            </div>
            <div class="progress-step step-completed">
                <div class="step-number">4</div>
                <div class="step-label">Secretary</div>
            </div>
        </div>

        <div class="card">
            <h2>Confirm Your Vote</h2>
            
            <div class="confirmation-details">
                <h3>Your Selections:</h3>
                <div class="selection-item">
                    <strong>President:</strong> 
                    <span id="presidentSelectionDisplay">Loading...</span>
                </div>
                <div class="selection-item">
                    <strong>Vice President:</strong> 
                    <span id="vicePresidentSelectionDisplay">Loading...</span>
                </div>
                <div class="selection-item">
                    <strong>Treasurer:</strong> 
                    <span id="treasurerSelectionDisplay">Loading...</span>
                </div>
                <div class="selection-item">
                    <strong>Secretary:</strong> 
                    <span id="secretarySelectionDisplay">Loading...</span>
                </div>
            </div>
            
            <p>Your anonymous voting receipt will be:</p>
            <div class="receipt-code" id="receiptCodeDisplay">Generating...</div>
            <p><em>(Use this to verify your vote was counted)</em></p>
            
            <div style="margin-top: 1.5rem;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" id="emailConfirmation" checked>
                    Send confirmation to <span id="userEmailDisplay" class="email-display">Loading email...</span>
                </label>
            </div>
            
            <div class="action-buttons">
                <a href="Secretaryvotingpage.php" class="btn btn-outline">Back</a>
                <button id="submitVote" class="btn btn-success">Submit Vote</button>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 University Voting System. All rights reserved.</p>
            <p>Ensuring secure and transparent elections for our academic community.</p>
        </div>
    </footer>

    <div id="notification" class="notification">
        Your vote has been successfully submitted!
    </div>

    <script>
    // -------------------------------
    // 1. Candidate selection helpers
    // -------------------------------
    function selectCandidate(positionId, candidateId, candidateName) {
        // Store candidate ID for PHP
        localStorage.setItem(`position_${positionId}_id`, candidateId);
        // Store candidate name for UI display
        localStorage.setItem(`position_${positionId}_name`, candidateName);
    }

    // -------------------------------
    // 2. Get user selections
    // -------------------------------
    function getUserSelections() {
        return {
            1: localStorage.getItem('position_1_id'), // President
            2: localStorage.getItem('position_2_id'), // Vice President
            3: localStorage.getItem('position_3_id'), // Treasurer
            4: localStorage.getItem('position_4_id')  // Secretary
        };
    }

    function getUserSelectionNames() {
        return {
            president: localStorage.getItem('position_1_name'),
            vicePresident: localStorage.getItem('position_2_name'),
            treasurer: localStorage.getItem('position_3_name'),
            secretary: localStorage.getItem('position_4_name')
        };
    }

    // -------------------------------
    // 3. User email
    // -------------------------------
    function getUserEmail() {
        let email = localStorage.getItem('userEmail') || localStorage.getItem('registeredEmail');
        return email || 'your.email@university.edu';
    }

    // -------------------------------
    // 4. Display selections in HTML
    // -------------------------------
    function displayUserSelections() {
        const names = getUserSelectionNames();

        document.getElementById('presidentSelectionDisplay').textContent = names.president || '[No selection made]';
        document.getElementById('vicePresidentSelectionDisplay').textContent = names.vicePresident || '[No selection made]';
        document.getElementById('treasurerSelectionDisplay').textContent = names.treasurer || '[No selection made]';
        document.getElementById('secretarySelectionDisplay').textContent = names.secretary || '[No selection made]';

        // Style empty selections
        ['presidentSelectionDisplay', 'vicePresidentSelectionDisplay', 'treasurerSelectionDisplay', 'secretarySelectionDisplay'].forEach(id => {
            const el = document.getElementById(id);
            if (el.textContent === '[No selection made]') el.classList.add('no-selection');
            else el.classList.remove('no-selection');
        });
    }

    // -------------------------------
    // 5. Generate vote receipt code
    // -------------------------------
    function generateReceiptCode() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let code = 'V24-STU-';
        for (let i = 0; i < 7; i++) {
            code += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return code;
    }

    // -------------------------------
    // 6. Display email
    // -------------------------------
    function displayUserEmail() {
        document.getElementById('userEmailDisplay').textContent = getUserEmail();
    }

    // -------------------------------
    // 7. Submit vote
    // -------------------------------
    async function submitVote() {
        const votes = getUserSelections();
        const hasVotes = Object.values(votes).some(v => v !== null && v !== undefined && v !== '');
        if (!hasVotes) {
            alert('Please make at least one selection before submitting your vote.');
            return;
        }

        let receiptCode = localStorage.getItem('voteReceiptCode');
        if (!receiptCode) {
            receiptCode = generateReceiptCode();
            localStorage.setItem('voteReceiptCode', receiptCode);
        }

        const emailConfirmation = document.getElementById('emailConfirmation').checked;
        localStorage.setItem('voteSubmitted', 'true');
        localStorage.setItem('emailConfirmation', emailConfirmation);

        // Send POST request to PHP confirmation page
        try {
            const response = await fetch('Confirmationpage.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    votes: votes,
                    receipt_code: receiptCode,
                    emailConfirmation: emailConfirmation
                })
            });

            if (response.ok) {
                document.getElementById('receiptCodeDisplay').textContent = receiptCode;
                document.getElementById('notification').style.display = 'block';
                setTimeout(() => window.location.href = 'dashboard.html', 3000);
            } else {
                alert('Error submitting vote. Please try again.');
            }
        } catch (error) {
            console.error('Vote submission failed:', error);
            alert('Failed to submit vote. Check your internet connection.');
        }
    }

    // -------------------------------
    // 8. Initialize page
    // -------------------------------
    document.addEventListener('DOMContentLoaded', function() {
        displayUserSelections();
        displayUserEmail();

        let receiptCode = localStorage.getItem('voteReceiptCode');
        if (!receiptCode) {
            receiptCode = generateReceiptCode();
            localStorage.setItem('voteReceiptCode', receiptCode);
        }
        document.getElementById('receiptCodeDisplay').textContent = receiptCode;

        document.getElementById('submitVote').addEventListener('click', submitVote);

        // Email checkbox
        const emailCheckbox = document.getElementById('emailConfirmation');
        const emailPref = localStorage.getItem('emailConfirmation');
        if (emailPref !== null) emailCheckbox.checked = emailPref === 'true';
        emailCheckbox.addEventListener('change', () => {
            localStorage.setItem('emailConfirmation', emailCheckbox.checked);
        });
    });
</script>

</body>
</html>