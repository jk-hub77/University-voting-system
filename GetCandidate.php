<?php
header('Content-Type: application/json');
include 'PHPConnection.php';

$sql = "SELECT id, name, position, department, votes FROM candidates ORDER BY position, name";
$result = $conn->query($sql);

$candidates = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) $candidates[] = $row;
}

echo json_encode($candidates);
?>
