<?php
session_start();
include 'db.php';

// Redirect unauthorized users to the login page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note_id = isset($_POST['note_id']) ? intval($_POST['note_id']) : 0;
    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : "";
    $user_id = $_SESSION['user_id'];
    $redirect_url = isset($_POST['redirect_url']) ? $_POST['redirect_url'] : 'notes.php';

    if ($note_id == 0 || empty($comment)) {
        error_log("Error: Invalid note_id or empty comment.");
        header("Location: $redirect_url");
        exit();
    }

    // ✅ Check if `note_id` exists in `notes` table
    $stmt = $conn->prepare("SELECT id FROM notes WHERE id = ?");
    $stmt->bind_param("i", $note_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        error_log("Error: Note ID $note_id does not exist.");
        header("Location: $redirect_url");
        exit();
    }

    // ✅ Check if the user has already posted the same comment
    $check_stmt = $conn->prepare("SELECT id FROM comments WHERE user_id = ? AND note_id = ? AND comment = ?");
    $check_stmt->bind_param("iis", $user_id, $note_id, $comment);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows === 0) {
        // ✅ Insert the comment
        $insert_stmt = $conn->prepare("INSERT INTO comments (user_id, note_id, comment, created_at) VALUES (?, ?, ?, NOW())");
        if (!$insert_stmt) {
            error_log("Database Error: " . $conn->error);
            header("Location: $redirect_url");
            exit();
        }

        $insert_stmt->bind_param("iis", $user_id, $note_id, $comment);

        if ($insert_stmt->execute()) {
            error_log("Success: Comment added for Note ID $note_id");
        } else {
            error_log("Error: " . $insert_stmt->error);
        }
    } else {
        error_log("Duplicate comment detected for Note ID $note_id");
    }

    // ✅ Redirect back to the same page
    header("Location: $redirect_url");
    exit();
}
