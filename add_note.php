<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST["title"];
    $content = $_POST["content"];
    $shared_with = $_POST["shared_with"];
    $user_id = $_SESSION["user_id"];

    $sql = "INSERT INTO notes (user_id, title, content, shared_with) VALUES ('$user_id', '$title', '$content', '$shared_with')";
    if ($conn->query($sql) === TRUE) {
        header("Location: dashboard.php");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
