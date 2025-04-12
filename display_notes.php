<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db.php';
$user_id = $_SESSION["user_id"];

// Function to make links clickable
function makeLinksClickable($text) {
    return preg_replace(
        '/(https?:\/\/[^\s]+)/', // Detect URLs
        '<a href="$1" target="_blank">$1</a>', // Convert to clickable link
        htmlspecialchars($text) // Prevent XSS
    );
}

$sql = "SELECT * FROM notes WHERE user_id='$user_id' OR shared_with=(SELECT email FROM users WHERE id='$user_id')";
$result = $conn->query($sql);
?>

<!-- CSS for Green Links -->
<style>
    .note a {
        color: blue;
        text-decoration: underline;
        font-weight: bold;
    }

    .note a:hover {
        color: red;
    }
</style>

<?php
while ($row = $result->fetch_assoc()) {
    echo "<div class='note'>";
    echo "<h3>" . htmlspecialchars($row["title"]) . "</h3>";
    echo "<p>" . nl2br(makeLinksClickable($row["content"])) . "</p>"; // Use function
    echo "<small>Shared With: " . htmlspecialchars($row["shared_with"]) . "</small>";
    echo "</div>";
}
?>
