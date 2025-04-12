<?php
session_start();
include 'db.php';

if (!isset($_SESSION["user_id"])) {
    echo json_encode(["error" => "Not logged in"]);
    exit();
}

$user_id = $_SESSION["user_id"];
$following_id = isset($_POST["following_id"]) ? intval($_POST["following_id"]) : 0;

if ($following_id === 0 || $user_id === $following_id) {
    echo json_encode(["error" => "Invalid action"]);
    exit();
}

// Check if already following
$stmt = $conn->prepare("SELECT id FROM followers WHERE follower_id = ? AND following_id = ?");
$stmt->bind_param("ii", $user_id, $following_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Unfollow
    $stmt = $conn->prepare("DELETE FROM followers WHERE follower_id = ? AND following_id = ?");
    $stmt->bind_param("ii", $user_id, $following_id);
    $stmt->execute();
    echo json_encode(["status" => "unfollowed"]);
} else {
    // Follow
    $stmt = $conn->prepare("INSERT INTO followers (follower_id, following_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $following_id);
    $stmt->execute();
    echo json_encode(["status" => "followed"]);
}

exit();
?>
