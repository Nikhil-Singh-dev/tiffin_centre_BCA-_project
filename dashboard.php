<?php
session_start();
include 'db.php';

// Agar user login nahi hai, to index.php pe bhejo
if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// Database se user details fetch karo
$stmt = $conn->prepare("SELECT username, profile_pic FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Note Sharing</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>



<!-- Navbar -->
<div class="navbar">
    <h2><span class="book-icon" style="color: white;">📖</span> Note Sharing</h2>
    <div class="nav-links">
        <!-- Add this inside your Navbar or container -->
<form method="GET" action="search.php">
    <input type="text" name="query" placeholder="Search users..." required>
    <button type="submit">Search</button>
</form>
        <a href="dashboard.php">Home</a>
        <a href="notes.php">Notes</a> 
        <a href="profile.php?user=<?php echo urlencode($user['username']); ?>">My Profile</a>
        <a href="logout.php">Logout</a>
    </div>
</div>



<!-- Main Container -->
<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($user['username']); ?>!</h2>

    <!-- Profile Section -->
    <div class="profile-section">
        <img src="uploads/<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Profile Picture" width="100" height="100" style="border-radius: 50%;"><br>
        <a href="edit_profile.php">Edit Profile</a>
    </div>

    <h2>Add a New Note</h2>
    <form method="POST" action="add_note.php">
        <input type="text" name="title" placeholder="Title" required>
        <textarea name="content" placeholder="Write your note..." required></textarea>
        <input type="text" name="shared_with" placeholder="Share By (email or username)">
        <button type="submit">Add Note</button>
    </form>

    <h2>Your Notes</h2>
    <?php include 'display_notes.php'; ?>
</div>

</body>
</html>
