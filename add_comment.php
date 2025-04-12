<?php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    echo json_encode(["success" => false, "error" => "User not logged in"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note_id = $_POST['note_id'];
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];

    if (empty($comment)) {
        echo json_encode(["success" => false, "error" => "Comment cannot be empty!"]);
        exit();
    }

    // Insert Comment into Database
    $stmt = $conn->prepare("INSERT INTO comments (user_id, note_id, comment, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iis", $user_id, $note_id, $comment);

    if ($stmt->execute()) {
        // Return Success Response with Username
        $username_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
        $username_stmt->bind_param("i", $user_id);
        $username_stmt->execute();
        $username = $username_stmt->get_result()->fetch_assoc()["username"];

        echo json_encode([
            "success" => true,
            "comment" => htmlspecialchars($comment),
            "username" => htmlspecialchars($username)
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "Failed to add comment"]);
    }
}
?>
