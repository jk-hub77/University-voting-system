<?php
require_once "PHPConnection.php";
require_once "SessionManager.php";

require_student();

$conn = connectDB();

// Decode the JSON sent from the confirmation page
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid request"]);
    exit();
}

$student_id   = current_student_id();
$election_id  = $data["election_id"];
$votes        = $data["votes"];          
$receipt_code = $data["receipt_code"];

// Insert each vote
$stmt = $conn->prepare("
    INSERT INTO votes (student_id, candidate_id, position_id, election_id, vote_date)
    VALUES (?, ?, ?, ?, NOW())
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["error" => "Database error: " . $conn->error]);
    exit();
}

// Loop through all votes
foreach ($votes as $position_id => $candidate_id) {

    // Skip empty selections
    if (!$candidate_id) continue;
    $stmt->bind_param("iiii", $student_id, $candidate_id, $position_id, $election_id);
    $stmt->execute();
}


$stmt->close();

// Confirm success
echo json_encode(["success" => true, "message" => "Votes successfully recorded"]);
exit();
?>
