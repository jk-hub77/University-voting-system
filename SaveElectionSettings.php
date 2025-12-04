<?php
include 'PHPConnection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $status = $_POST['status'] ?? '';

    if (!empty($name) && !empty($status)) {
        $stmt = $conn->prepare("UPDATE elections SET name=?, status=? LIMIT 1");
        $stmt->bind_param("ss", $name, $status);
        $stmt->execute();
        $stmt->close();
        echo "success";
    } else echo "error";
}
?>
