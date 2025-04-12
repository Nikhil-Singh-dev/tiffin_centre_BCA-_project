<?php
session_start();
include 'db.php';

$user = null;

// Check if user is searching for someone
if (isset($_GET['user'])) {
    $username = $_GET['user'];
    $stmt = $conn->prepare("SELECT id, username, email, profile_pic FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        header("Location: profile.php?error=user_not_found");
        exit();
    }

    $user = $result->fetch_assoc();
} else {
    // If no search, show logged-in user's profile
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, username, email, profile_pic FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION["user_id"]);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
}

$user_id = $user['id'];

?>


<?php


// Fetch followers count
$followers_stmt = $conn->prepare("SELECT COUNT(*) AS followers FROM followers WHERE following_id = ?");
$followers_stmt->bind_param("i", $user_id);
$followers_stmt->execute();
$followers_result = $followers_stmt->get_result()->fetch_assoc();
$followers_count = $followers_result['followers'];

// Fetch following count
$following_stmt = $conn->prepare("SELECT COUNT(*) AS following FROM followers WHERE follower_id = ?");
$following_stmt->bind_param("i", $user_id);
$following_stmt->execute();
$following_result = $following_stmt->get_result()->fetch_assoc();
$following_count = $following_result['following'];

// Check if logged-in user is following this profile
$is_following = false;
if (isset($_SESSION["user_id"]) && $_SESSION["user_id"] !== $user_id) {
    $follow_check_stmt = $conn->prepare("SELECT id FROM followers WHERE follower_id = ? AND following_id = ?");
    $follow_check_stmt->bind_param("ii", $_SESSION["user_id"], $user_id);
    $follow_check_stmt->execute();
    $follow_check_result = $follow_check_stmt->get_result();

    $is_following = ($follow_check_result->num_rows > 0);
}


?>



<?php

// Fetch notes shared by this user
$notes_stmt = $conn->prepare("SELECT id, title, content FROM notes WHERE user_id = ?");
$notes_stmt->bind_param("i", $user_id);
$notes_stmt->execute();
$notes_result = $notes_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['username']); ?>'s Profile</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script>
        function toggleComments(noteId) {
            let commentSection = document.getElementById("comments-" + noteId);
            commentSection.style.display = commentSection.style.display === "none" ? "block" : "none";
        }
    </script>

    <style>
        .note {
            border: 1px solid #ddd;
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        .like-dislike {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .like-dislike button {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            color: white;
        }
        .like-dislike button:hover {
            color: green;
        }
        .comments-container {
            display: none;
            max-height: 150px;
            overflow-y: auto;
            border: 1px solid #ccc;
            padding: 5px;
            border-radius: 5px;
            margin-top: 5px;
        }
       
        .follow-btn {
            background: blue;
            color: white;
            padding: 5px 10px;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }
        .follow-btn.unfollow {
            background: red;
        }
    </style>
    
</head>
<body>
<script>
        function toggleFollow(userId, button) {
            fetch("follow_unfollow.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "following_id=" + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === "followed") {
                    button.innerHTML = "Unfollow";
                    button.classList.add("unfollow");
                } else if (data.status === "unfollowed") {
                    button.innerHTML = "Follow";
                    button.classList.remove("unfollow");
                }
            })
            .catch(error => console.error("Error:", error));
        }
    </script>
   
 
<!-- Navbar -->
<div class="navbar">
    <h2><?php echo htmlspecialchars($user['username']); ?>'s Profile</h2>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <?php if (!isset($_GET['user']) || $_GET['user'] == $_SESSION['user_id']): ?>
            <a href="edit_profile.php">Edit Profile</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
    </div>
</div>

<!-- Profile Section -->
<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($user['username']); ?>!</h2>
    <img src="uploads/<?php echo htmlspecialchars($user['profile_pic'] ?: 'default.png'); ?>" alt="Profile Picture" width="150" height="150"><br>
    <p><b>Email:</b> <?php echo htmlspecialchars($user['email']); ?></p>

    <!-- Followers & Following Count -->
    <p><b>Followers:</b> <?php echo $followers_count; ?> | <b>Following:</b> <?php echo $following_count; ?></p>

    <!-- Follow/Unfollow Button -->
    <?php if (isset($_SESSION["user_id"]) && $_SESSION["user_id"] !== $user_id): ?>
        <button class="follow-btn <?php echo $is_following ? 'unfollow' : ''; ?>" 
                onclick="toggleFollow(<?php echo $user_id; ?>, this)">
            <?php echo $is_following ? "Unfollow" : "Follow"; ?>
        </button>
    <?php endif; ?>
</div>




<!-- Shared Notes Section -->
<div class="container">
    <h2>Notes Shared by <?php echo htmlspecialchars($user['username']); ?></h2>

    <?php if ($notes_result->num_rows > 0): ?>
        <?php while ($note = $notes_result->fetch_assoc()): ?>
            <!-- Fetch Like & Dislike Count -->
            <?php
            $like_stmt = $conn->prepare("SELECT COUNT(*) AS likes FROM likes WHERE note_id = ? AND type = 'like'");
            $like_stmt->bind_param("i", $note['id']);
            $like_stmt->execute();
            $like_result = $like_stmt->get_result()->fetch_assoc();
            $like_count = $like_result['likes'];

            $dislike_stmt = $conn->prepare("SELECT COUNT(*) AS dislikes FROM likes WHERE note_id = ? AND type = 'dislike'");
            $dislike_stmt->bind_param("i", $note['id']);
            $dislike_stmt->execute();
            $dislike_result = $dislike_stmt->get_result()->fetch_assoc();
            $dislike_count = $dislike_result['dislikes'];
            ?>

            <div class="note">
                <h3><?php echo htmlspecialchars($note['title']); ?></h3>
                <p><?php echo nl2br(htmlspecialchars($note['content'])); ?></p>

            <!-- Like/Dislike -->
            <div class="like-dislike">
    <form method="POST" action="like_dislike.php">
        <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
        <input type="hidden" name="redirect_url" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
        <button type="submit" name="action" value="like">
            <i class="fa-solid fa-thumbs-up"></i> <?php echo $like_count; ?>
        </button>
        <button type="submit" name="action" value="dislike">
            <i class="fa-solid fa-thumbs-down"></i> <?php echo $dislike_count; ?>
        </button>
    </form>
</div>


                <!-- Show Comments -->
                <button onclick="toggleComments(<?php echo $note['id']; ?>)">💬 Show/Hide Comments</button>

                <!-- Comments Section -->
                <div id="comments-<?php echo $note['id']; ?>" class="comments-container">
                    <?php
                    $comment_stmt = $conn->prepare("SELECT users.username, comments.comment FROM comments JOIN users ON comments.user_id = users.id WHERE comments.note_id = ? ORDER BY comments.created_at DESC");
                    $comment_stmt->bind_param("i", $note['id']);
                    $comment_stmt->execute();
                    $comment_result = $comment_stmt->get_result();
                    ?>

                    <ul>
                        <?php while ($comment = $comment_result->fetch_assoc()): ?>
                            <li><b><?php echo htmlspecialchars($comment['username']); ?>:</b> <?php echo htmlspecialchars($comment['comment']); ?></li>
                        <?php endwhile; ?>
                    </ul>

      
                 
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No notes shared yet.</p>
    <?php endif; ?>
</div>


</body>
</html>
