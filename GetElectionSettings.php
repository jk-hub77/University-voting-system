<?php
header('Content-Type: application/json');
include 'db.php';

$sql = "SELECT name, status FROM elections LIMIT 1";
$result = $conn->query($sql);

$settings = [];
if ($result->num_rows > 0) $settings = $result->fetch_assoc();

echo json_encode($settings);
?>
