<?php
header('Content-Type: application/json');
include 'PHPConnection.php';

$sql = "SELECT id, name, email, student_id, department, voted FROM student ORDER BY name";
$result = $conn->query($sql);

$users = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) $users[] = $row;
}

echo json_encode($users);
?>
