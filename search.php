<?php
session_start();
include 'db.php';

if (!isset($_GET['query'])) {
    header("Location: dashboard.php");
    exit();
}

$search_query = "%" . $_GET['query'] . "%"; // Use wildcards for partial matching

$stmt = $conn->prepare("SELECT id, username, profile_pic FROM users WHERE username LIKE ?");
$stmt->bind_param("s", $search_query);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Search Results</h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($user = $result->fetch_assoc()): ?>
            <div class="user-result">
                <img src="uploads/<?php echo htmlspecialchars($user['profile_pic'] ?: 'default.png'); ?>" width="50">
                <a href="profile.php?user=<?php echo urlencode($user['username']); ?>">
                    <?php echo htmlspecialchars($user['username']); ?>
                </a>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No users found!</p>
    <?php endif; ?>

    <a href="dashboard.php">Back to Dashboard</a>
</div>

</body>
</html>
