<?php
require_once 'PHPConnection.php';
require_once 'SessionManager.php';

require_student();
$student_id = current_student_id();

// 1. Get the active election
$stmt = $conn->prepare("SELECT * FROM elections WHERE is_active = 1 LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
$election = $result->fetch_assoc();

if (!$election) {
    die("No active election found.");
}

$election_id = (int)$election['id'];

// 2. Load the President position
$position_title = "President";
$stmt = $conn->prepare("SELECT * FROM positions WHERE election_id = ? AND title = ? LIMIT 1");
$stmt->bind_param("is", $election_id, $position_title);
$stmt->execute();
$result = $stmt->get_result();
$position = $result->fetch_assoc();

if (!$position) {
    die("No 'President' position created for this election.");
}

$position_id = (int)$position['id'];

// 3. Load all candidates for President
$stmt = $conn->prepare("SELECT * FROM candidates WHERE position_id = ? ORDER BY name ASC");
$stmt->bind_param("i", $position_id);
$stmt->execute();
$candidate_result = $stmt->get_result();

$candidates = [];
while ($row = $candidate_result->fetch_assoc()) {
    $candidates[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>President Election</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>President Election - University Voting System</title>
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

        .candidate-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .candidate-card:hover {
            border-color: var(--secondary);
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.2);
        }

        .candidate-card.selected {
            border-color: var(--secondary);
            background-color: #e8f4fd;
        }

        .candidate-info {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .candidate-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #777;
            font-size: 1.5rem;
        }

        .candidate-details h3 {
            margin-bottom: 5px;
        }

        .candidate-department {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .candidate-quote {
            font-style: italic;
            color: #555;
            margin-top: 8px;
        }

        .action-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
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

            .candidate-info {
                flex-direction: column;
                text-align: center;
            }

            .voting-progress {
                flex-direction: column;
                gap: 20px;
            }

            .progress-step:not(:last-child)::after {
                display: none;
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
                <li><a class="active">Vote Now</a></li>
                <li><a href="ElectionResultspage.php">Results</a></li>
            </ul>
        </nav>
        <div class="user-info">
            <div class="user-avatar">ST</div>
            <span>Student</span>
        </div>
    </div>
</header>

<main class="container">

    <h1><?php echo htmlspecialchars($election['title']); ?></h1>

    <div class="voting-progress">
        <div class="progress-step step-active">
            <div class="step-number">1</div>
            <div class="step-label">President</div>
        </div>
        <div class="progress-step">
            <div class="step-number">2</div>
            <div class="step-label">Vice President</div>
        </div>
        <div class="progress-step">
            <div class="step-number">3</div>
            <div class="step-label">Treasurer</div>
        </div>
        <div class="progress-step">
            <div class="step-number">4</div>
            <div class="step-label">Secretary</div>
        </div>
    </div>

    <div class="card">
        <h2>President</h2>
        <p>Please select ONE candidate</p>

        <!-- DYNAMIC CANDIDATES FROM DATABASE -->
        <?php if (count($candidates) === 0): ?>

            <p style="color:red;">No candidates have been added for President.</p>

        <?php else: ?>
            <?php foreach ($candidates as $c): ?>
                <div class="candidate-card" onclick="selectCandidate(<?= $c['id'] ?>)">
                    <div class="candidate-info">
                        <div class="candidate-photo">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="candidate-details">
                            <h3><?= htmlspecialchars($c['name']) ?></h3>
                            <div class="candidate-department">
                                <?= htmlspecialchars($c['department']) ?>
                            </div>
                            <div class="candidate-quote">
                                “<?= htmlspecialchars($c['manifesto']) ?>”
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

          <div class="action-buttons">
        <a href="Dashboard.php" class="btn btn-outline">Back</a>
         <a href="VicePresidentvotingpage.php" class="btn">Next: Vice President</a>
    </div>
</div>
</main>

    <footer>
        <div class="container">
            <p>&copy; 2025 University Voting System. All rights reserved.</p>
            <p>Ensuring secure and transparent elections for our academic community.</p>
        </div>
    </footer>

<script>
// --- LOAD EXISTING VOTE (if user navigates back) ---
let votes = JSON.parse(localStorage.getItem("votes") || "{}");

let selectedCandidate = votes["<?= $position_id ?>"] ?? null;

// --- Highlight previously selected candidate ---
if (selectedCandidate) {
    let card = document.querySelector(`.candidate-card[data-id='${selectedCandidate}']`);
    if (card) card.classList.add("selected");
}

// --- Candidate selection ---
document.querySelectorAll(".candidate-card").forEach(card => {
    card.addEventListener("click", () => {
        document.querySelectorAll(".candidate-card").forEach(c => c.classList.remove("selected"));
        card.classList.add("selected");

        selectedCandidate = card.dataset.id;

        // save vote locally
        votes["<?= $position_id ?>"] = selectedCandidate;
        localStorage.setItem("votes", JSON.stringify(votes));
    });
});

// --- Move to next page ---
document.getElementById("nextBtn").addEventListener("click", () => {
    if (!selectedCandidate) {
        alert("Please select a candidate before continuing.");
        return;
    }
    window.location.href = "VicePresidentvotingpage.php";
});
</script>
</body>
</html>