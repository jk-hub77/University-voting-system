<?php
require_once 'PHPConnection.php'; // Make sure this file returns $conn (mysqli connection)

// --- Fetch active election ---
$election = null;
$electionId = null;
$result = mysqli_query($conn, "SELECT * FROM elections WHERE is_active = 1 LIMIT 1");
if ($result && mysqli_num_rows($result) > 0) {
    $election = mysqli_fetch_assoc($result);
    $electionId = (int)$election['id'];
}

// --- Fetch positions ---
$positions = [];
if ($electionId) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM positions WHERE election_id = ? ORDER BY title ASC");
    mysqli_stmt_bind_param($stmt, "i", $electionId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $positions[] = $row;
    }
} else {
    $res = mysqli_query($conn, "SELECT * FROM positions ORDER BY title ASC");
    while ($row = mysqli_fetch_assoc($res)) {
        $positions[] = $row;
    }
}

// --- Fetch candidates and votes ---
$results = [];
foreach ($positions as $pos) {
    $positionId = (int)$pos['id'];

    if ($electionId) {
        $stmt = mysqli_prepare($conn, "
            SELECT c.id, c.name, c.department, c.manifesto,
                   COUNT(v.id) AS vote_count
            FROM candidates c
            LEFT JOIN votes v ON v.candidate_id = c.id AND v.election_id = ?
            WHERE c.position_id = ?
            GROUP BY c.id
            ORDER BY vote_count DESC, c.name ASC
        ");
        mysqli_stmt_bind_param($stmt, "ii", $electionId, $positionId);
    } else {
        $stmt = mysqli_prepare($conn, "
            SELECT c.id, c.name, c.department, c.manifesto,
                   COUNT(v.id) AS vote_count
            FROM candidates c
            LEFT JOIN votes v ON v.candidate_id = c.id
            WHERE c.position_id = ?
            GROUP BY c.id
            ORDER BY vote_count DESC, c.name ASC
        ");
        mysqli_stmt_bind_param($stmt, "i", $positionId);
    }

    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $candidates = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $candidates[] = $row;
    }

    // Total votes per position
    $totalVotes = 0;
    foreach ($candidates as $c) {
        $totalVotes += (int)$c['vote_count'];
    }

    // Add percentage
    foreach ($candidates as &$c) {
        $c['percentage'] = $totalVotes > 0 ? round(((int)$c['vote_count'] / $totalVotes) * 100, 1) : 0;
    }
    unset($c);

    $results[$pos['title']] = [
        'position' => $pos,
        'candidates' => $candidates,
        'total_votes' => $totalVotes
    ];
}

// --- Statistics ---
$res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM student");
$totalVoters = (int)mysqli_fetch_assoc($res)['cnt'];

$res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM votes");
$totalVotes = (int)mysqli_fetch_assoc($res)['cnt'];

$positionsCount = count($positions);
$turnout = ($totalVoters > 0 && $positionsCount > 0) ? round(($totalVotes / ($totalVoters * $positionsCount)) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Election Results - University Voting System</title>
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
            margin-bottom: 2rem;
        }

        h1 {
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        h2 {
            color: var(--dark);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light);
        }

        .position-results {
            margin-bottom: 2rem;
        }

        .position-title {
            color: var(--primary);
            font-size: 1.5rem;
            margin-bottom: 1rem;
            padding-left: 10px;
            border-left: 4px solid var(--secondary);
        }

        .candidate-result {
            display: flex;
            align-items: center;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .candidate-result:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .candidate-result.winner {
            background: linear-gradient(135deg, #e8f6f3, #d1f2eb);
            border-left: 4px solid var(--success);
        }

        .candidate-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            margin-right: 1rem;
        }

        .candidate-info {
            flex: 1;
        }

        .candidate-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .candidate-department {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .vote-info {
            text-align: right;
            min-width: 150px;
        }

        .vote-count {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 0.25rem;
        }

        .vote-percentage {
            font-size: 1rem;
            color: var(--success);
            font-weight: 600;
        }

        .vote-bar-container {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            margin: 10px 0;
            overflow: hidden;
        }

        .vote-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--secondary), #2980b9);
            border-radius: 4px;
            transition: width 1s ease-in-out;
        }

        .results-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light);
        }

        .election-info {
            background: var(--light);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .election-title {
            font-size: 1.8rem;
            color: var(--primary);
            font-weight: bold;
        }

        .election-date {
            color: var(--gray);
            font-size: 1rem;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .total-voters {
            border-top: 3px solid var(--secondary);
        }

        .votes-cast {
            border-top: 3px solid var(--success);
        }

        .turnout {
            border-top: 3px solid var(--warning);
        }

        .positions-count {
            border-top: 3px solid var(--accent);
        }

        .winner-badge {
            display: inline-block;
            background: var(--success);
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 10px;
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

            .candidate-result {
                flex-direction: column;
                text-align: center;
            }

            .vote-info {
                text-align: center;
                margin-top: 1rem;
            }

            .election-info {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }

            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-cards {
                grid-template-columns: 1fr;
            }
        }

        .refresh-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--secondary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            margin-bottom: 1rem;
            transition: background 0.3s;
        }

        .refresh-btn:hover {
            background: #2980b9;
        }

        .results-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--light);
        }
    </style>
</head>
<body>
<header>
    <div class="container header-content">
        <div class="logo"><i class="fas fa-vote-yea"></i> University Voting System</div>
        <nav>
            <ul>
                <li><a href="Dashboard.html">Dashboard</a></li>
                <li><a href="results.php" class="active">Results</a></li>
                <li><a href="PHPLogin.php">Login</a></li>
            </ul>
        </nav>
    </div>
</header>

<main class="container">
    <div class="results-summary">
        <div>
            <h1>Election Results</h1>
            <p>Live results for the Student Council Elections</p>
        </div>
        <button class="refresh-btn" onclick="location.reload()"><i class="fas fa-sync-alt"></i> Refresh Results</button>
    </div>

    <?php if ($election): ?>
    <div class="election-info">
        <div>
            <div class="election-title"><?php echo htmlspecialchars($election['title']); ?></div>
            <div class="election-date">
                <?php
                    if (!empty($election['start_date']) && !empty($election['end_date'])) {
                        $start = date('M d, Y', strtotime($election['start_date']));
                        $end = date('M d, Y', strtotime($election['end_date']));
                        echo "Election Period: $start to $end";
                    }
                ?>
            </div>
        </div>
        <div>
            <?php
                $now = new DateTime();
                $endDate = !empty($election['end_date']) ? new DateTime($election['end_date']) : null;
                if ($endDate && $now > $endDate) {
                    echo '<span style="color: var(--success); font-weight: bold;"><i class="fas fa-check-circle"></i> Election Completed</span>';
                } else {
                    echo '<span style="color: var(--warning); font-weight: bold;"><i class="fas fa-clock"></i> Election in Progress</span>';
                }
            ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="stats-cards">
        <div class="stat-card total-voters"><div class="stat-number"><?php echo $totalVoters; ?></div><div class="stat-label">Total Voters</div></div>
        <div class="stat-card votes-cast"><div class="stat-number"><?php echo $totalVotes; ?></div><div class="stat-label">Total Votes Cast</div></div>
        <div class="stat-card turnout"><div class="stat-number"><?php echo $turnout; ?>%</div><div class="stat-label">Overall Turnout</div></div>
        <div class="stat-card positions-count"><div class="stat-number"><?php echo $positionsCount; ?></div><div class="stat-label">Positions</div></div>
    </div>

    <?php foreach ($results as $positionTitle => $data): 
        $candidates = $data['candidates'];
        $totalPosVotes = $data['total_votes'];
    ?>
    <div class="position-results">
        <div class="position-title">
            <?php echo htmlspecialchars($positionTitle); ?>
            <?php if (!empty($candidates)):
                $maxVotes = max(array_column($candidates, 'vote_count'));
                $winners = array_filter($candidates, fn($c)=> (int)$c['vote_count'] === (int)$maxVotes);
                if ($maxVotes > 0 && count($winners) === 1) {
                    echo '<span class="winner-badge">Winner</span>';
                }
            endif; ?>
        </div>

        <div class="card">
            <?php if (empty($candidates)): ?>
                <p>No candidates for this position.</p>
            <?php else: 
                $maxVotes = max(array_column($candidates, 'vote_count'));
                foreach ($candidates as $candidate):
                    $isWinner = ($candidate['vote_count'] == $maxVotes && $maxVotes > 0);
            ?>
            <div class="candidate-result <?php echo $isWinner ? 'winner' : ''; ?>">
                <div class="candidate-photo"><?php echo htmlspecialchars(strtoupper(substr($candidate['name'], 0, 2))); ?></div>
                <div class="candidate-info">
                    <div class="candidate-name">
                        <?php echo htmlspecialchars($candidate['name']); ?>
                        <?php if ($isWinner): ?><span style="color: var(--success); margin-left:10px;"><i class="fas fa-crown"></i></span><?php endif; ?>
                    </div>
                    <div class="candidate-department"><?php echo htmlspecialchars($candidate['department']); ?></div>
                    <?php if (!empty($candidate['manifesto'])): ?>
                        <div style="font-style:italic; color:#666; font-size:.9rem;">"<?php echo htmlspecialchars($candidate['manifesto']); ?>"</div>
                    <?php endif; ?>
                    <div class="vote-bar-container">
                        <div class="vote-bar" style="width: <?php echo htmlspecialchars($candidate['percentage']); ?>%"></div>
                    </div>
                </div>
                <div class="vote-info">
                    <div class="vote-count"><?php echo (int)$candidate['vote_count']; ?> votes</div>
                    <div class="vote-percentage"><?php echo htmlspecialchars($candidate['percentage']); ?>%</div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="card" style="background:#f8f9fa;">
        <h3>About These Results</h3>
        <p>These results are calculated from the <strong>votes</strong> table and updated as votes are recorded. Percentages are shown per position.</p>
        <p style="margin-top:10px;color:var(--gray);"><i class="fas fa-info-circle"></i> Last updated: <?php echo date('F j, Y \a\t g:i A'); ?></p>
    </div>
</main>

<footer>
    <div class="container">
        <p>&copy; <?php echo date('Y'); ?> University Voting System. All rights reserved.</p>
        <p>Transparent and verifiable election results for our academic community.</p>
    </div>
</footer>

<script>
    // Auto-refresh results every 30 seconds
    setInterval(() => {
        fetch(window.location.href)
            .then(r => r.text())
            .then(() => console.log('Results refreshed at ' + new Date().toLocaleTimeString()))
            .catch(e => console.log('Refresh failed', e));
    }, 30000);

    // Animate vote bars when page loads
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.vote-bar').forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => bar.style.width = width, 300);
        });
    });
</script>
</body>
</html>
