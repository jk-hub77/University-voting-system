<?php
require_once 'PHPConnection.php';
require_once 'SessionManager.php';

require_student();  // Make sure the student is logged in

$student_id = $_SESSION['student_id'];

// Fetch active elections
$activeElections = [];
$result = $conn->query("SELECT * FROM elections WHERE is_active = 1 ORDER BY end_date ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $activeElections[] = $row;
    }
}

// Fetch recently completed elections (last 5)
$completedElections = [];
$result = $conn->query("SELECT * FROM elections WHERE is_active = 0 ORDER BY end_date DESC LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $completedElections[] = $row;
    }
}

// Count votes per election for progress bars
$totalVotersResult = $conn->query("SELECT COUNT(*) as total FROM student");
$totalVotersRow = $totalVotersResult->fetch_assoc();
$totalVoters = $totalVotersRow['total'];

$voteCounts = [];
foreach ($activeElections as $election) {
    // Count votes from the votes table for the election
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total_votes
        FROM votes v
        JOIN candidates c ON v.candidate_id = c.id
        JOIN positions p ON c.position_id = p.id
        WHERE p.election_id = ?
    ");
    $stmt->bind_param("i", $election['id']);
    $stmt->execute();
    $stmt->bind_result($total_votes);
    $stmt->fetch();
    $voteCounts[$election['id']] = $total_votes ?: 0;
    $stmt->close();
}


// Get logged-in student's name/initials
$student_name = $_SESSION['student']['first_name'] . ' ' . $_SESSION['student']['last_name'];
$student_initials = strtoupper($_SESSION['student']['first_name'][0] . $_SESSION['student']['last_name'][0]);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - University Voting System</title>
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

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 5px 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: white;
        }

        .profile-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: var(--secondary);
            transform: translateY(-2px);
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
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .user-name {
            font-weight: 600;
        }

        .logout-text {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-top: 2px;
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

        .election-card {
            border-left: 4px solid var(--secondary);
            margin-bottom: 1.5rem;
        }

        .election-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .status-ready {
            background-color: #e8f6f3;
            color: var(--success);
        }

        .status-completed {
            background-color: #fef9e7;
            color: var(--warning);
        }

        .progress-bar {
            height: 8px;
            background-color: #ecf0f1;
            border-radius: 4px;
            margin: 10px 0;
            overflow: hidden;
        }

        .progress {
            height: 100%;
            background-color: var(--success);
            border-radius: 4px;
        }

        h1 {
            color: var(--primary);
            margin-bottom: 1.5rem;
        }

        h2 {
            color: var(--dark);
            margin: 1.5rem 0 1rem 0;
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

            .profile-btn {
                padding: 5px 10px;
            }

            .user-name {
                font-size: 0.9rem;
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
                    <li><a href="Dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="ElectionResults.php">Public results</a></li>
                    <li><a href="#">Help</a></li>
                </ul>
            </nav>
            <div class="user-info">
                <a href="PHPlogin.php" class="profile-btn">
                    <div class="user-avatar">ST</div>
                    <div class="user-details">
                        <div class="user-name">Student</div>
                        <div class="logout-text">Click to logout</div>
                    </div>
                </a>
            </div>
        </div>
    </header>

    <main class="container">
    <h1>Active Elections</h1>
    <?php foreach ($activeElections as $election): ?>
        <div class="election-card card">
            <h2><?= htmlspecialchars($election['title']) ?></h2>
            <p><strong>Ends:</strong> <?= date('M d, Y - h:i A', strtotime($election['end_date'])) ?></p>
            <span class="election-status status-ready">Ready to Vote</span>
            <div class="progress-bar">
                <?php
                $percent = ($totalVoters > 0) ? ($voteCounts[$election['id']] / $totalVoters) * 100 : 0;
                ?>
                <div class="progress" style="width: <?= $percent ?>%"></div>
            </div>
            <p><?= round($percent, 0) ?>% of eligible voters have cast their votes</p>
            <a href="Presidentvotingpage.php?election_id=<?= $election['id'] ?>" class="btn">Vote Now</a>
        </div>
    <?php endforeach; ?>
</main>


    <footer>
        <div class="container">
            <p>&copy; 2025 University Voting System. All rights reserved.</p>
            <p>Ensuring secure and transparent elections for our academic community.</p>
        </div>
    </footer>

    <script>
    // Logout confirmation
    document.addEventListener('DOMContentLoaded', function() {
        const profileBtn = document.querySelector('.profile-btn');
        if (profileBtn) {
            profileBtn.addEventListener('click', function(e) {
                const confirmLogout = confirm('Are you sure you want to logout?');
                if (!confirmLogout) {
                    e.preventDefault();
                } else {
                    // Optional: Clear session storage or localStorage
                    console.log('User logged out');
                }
            });
        }

        // Optional: Animate progress bars
        const progressBars = document.querySelectorAll('.progress');
        progressBars.forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => {
                bar.style.transition = 'width 1s ease-in-out';
                bar.style.width = width;
            }, 100);
        });
    });
</script>
</body>
</html>