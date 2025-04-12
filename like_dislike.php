<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note_id = $_POST['note_id'];
    $action = $_POST['action'];
    $user_id = $_SESSION['user_id'];
    $redirect_url = isset($_POST['redirect_url']) ? $_POST['redirect_url'] : 'notes.php';

    // Check if the user has already liked or disliked this note
    $check_stmt = $conn->prepare("SELECT type FROM likes WHERE user_id = ? AND note_id = ?");
    $check_stmt->bind_param("ii", $user_id, $note_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        // If the user has already liked/disliked, update the action only if it's different
        $existing_action = $check_result->fetch_assoc()['type'];
        if ($existing_action !== $action) {
            $update_stmt = $conn->prepare("UPDATE likes SET type = ? WHERE user_id = ? AND note_id = ?");
            $update_stmt->bind_param("sii", $action, $user_id, $note_id);
            $update_stmt->execute();
        }
    } else {
        // If the user hasn't liked/disliked, insert the new action
        $insert_stmt = $conn->prepare("INSERT INTO likes (user_id, note_id, type) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("iis", $user_id, $note_id, $action);
        $insert_stmt->execute();
    }

    // Redirect back to the same page
    header("Location: $redirect_url");
    exit();
}
?>
