<?php
session_start();
include 'db.php';

$sql = "SELECT notes.id, notes.title, notes.content, users.username, users.id AS user_id 
        FROM notes 
        JOIN users ON notes.user_id = users.id 
        ORDER BY notes.id DESC";
$result = $conn->query($sql); 
// Function to convert URLs into clickable links
function convertLinks($text) {
    $pattern = '/(https?:\/\/[^\s]+)/';
    return preg_replace($pattern, '<a href="$1" target="_blank">$1</a>', $text);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Notes</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
    <script>
        function toggleComments(noteId) {
            let commentSection = document.getElementById("comments-" + noteId);
            commentSection.style.display = commentSection.style.display === "none" ? "block" : "none";
        }
        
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
     <script>
        function toggleComments(noteId) {
            let commentSection = document.getElementById("comments-" + noteId);
            commentSection.style.display = commentSection.style.display === "none" ? "block" : "none";
        }

        function addComment(event, noteId) {
            event.preventDefault(); // Prevent Form Submit

            let commentBox = document.getElementById("comment-" + noteId);
            let commentText = commentBox.value.trim();

            if (commentText === "") {
                alert("Comment cannot be empty!");
                return;
            }

            fetch("add_comment.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `note_id=${noteId}&comment=${encodeURIComponent(commentText)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // New Comment Element
                    let commentSection = document.getElementById("comments-list-" + noteId);
                    let newComment = document.createElement("li");
                    newComment.innerHTML = `<b>${data.username}:</b> ${data.comment}`;
                    commentSection.prepend(newComment);

                    // Clear Textarea
                    commentBox.value = "";
                } else {
                    alert(data.error);
                }
            })
            .catch(error => console.error("Error:", error));
        }
    </script>
    <style>
        .note {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 5px;
            background: #f9f9f9;
            color: black;
        }
        .note a {

            color: green;
            text-decoration: none;
            font-weight: bold;
        }
        .note a:hover {
            color: darkgreen;

        }
        .username {
            font-weight: bold;
            color: blue;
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
        }
        .like-dislike .like { color: green; }
        .like-dislike .dislike { color: red; }
        .comments-container {
            display: none;
            max-height: 150px;
            overflow-y: auto;
            border: 1px solid #ccc;
            padding: 5px;
            border-radius: 5px;
            margin-top: 5px;
            background: #fff;
            color: black;
        }

        .comments-container {
            display: none;
            max-height: 150px;
            overflow-y: auto;
            border: 1px solid #ccc;
            padding: 5px;
            border-radius: 5px;
            margin-top: 5px;
            background: #fff;
            color: black;
        }
        
    </style>
</head>
<body>

<!-- Nav Bar -->
<div class="navbar">
    <h2>All Notes</h2>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="notes.php">Notes</a> <!-- Active Link -->
        <a href="logout.php">Logout</a>
    </div>
</div>



<!-- All Notes Section -->
<div class="container">
    <h2>All Shared Notes</h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): 
            $note_id = $row['id'];
            $owner_id = $row['user_id'];

            // Get Like & Dislike Count
            $like_stmt = $conn->prepare("SELECT COUNT(*) AS likes FROM likes WHERE note_id = ? AND type = 'like'");
            $like_stmt->bind_param("i", $note_id);
            $like_stmt->execute();
            $like_count = $like_stmt->get_result()->fetch_assoc()['likes'];

            $dislike_stmt = $conn->prepare("SELECT COUNT(*) AS dislikes FROM likes WHERE note_id = ? AND type = 'dislike'");
            $dislike_stmt->bind_param("i", $note_id);
            $dislike_stmt->execute();
            $dislike_count = $dislike_stmt->get_result()->fetch_assoc()['dislikes'];

            // Get Comment Count
            $comment_stmt = $conn->prepare("SELECT COUNT(*) AS total_comments FROM comments WHERE note_id = ?");
            $comment_stmt->bind_param("i", $note_id);
            $comment_stmt->execute();
            $comment_count = $comment_stmt->get_result()->fetch_assoc()['total_comments'];

            // Check if user is following
            $follow_stmt = $conn->prepare("SELECT id FROM followers WHERE follower_id = ? AND following_id = ?");
            $follow_stmt->bind_param("ii", $_SESSION["user_id"], $owner_id);
            $follow_stmt->execute();
            $is_following = $follow_stmt->get_result()->num_rows > 0;

            // Get total followers
            $followers_stmt = $conn->prepare("SELECT COUNT(*) AS followers FROM followers WHERE following_id = ?");
            $followers_stmt->bind_param("i", $owner_id);
            $followers_stmt->execute();
            $followers_count = $followers_stmt->get_result()->fetch_assoc()['followers'];
        ?>

            <div class="note">
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                <p><?php echo nl2br(convertLinks(htmlspecialchars($row['content']))); ?></p>
                <small>Shared by: 
                    <a href="" class="username">
                        <?php echo htmlspecialchars($row['username']); ?>
                    </a> 
                    (<?php echo $followers_count; ?> followers)
                </small>

                <!-- Follow/Unfollow Button -->
                <?php if ($_SESSION["user_id"] !== $owner_id): ?>
                    <button onclick="toggleFollow(<?php echo $owner_id; ?>, this)">
                        <?php echo $is_following ? "Unfollow" : "Follow"; ?>
                    </button>
                <?php endif; ?>

                <!-- Like/Dislike -->
                <div class="like-dislike">
                    <form method="POST" action="like_dislike.php">
                        <input type="hidden" name="note_id" value="<?php echo $note_id; ?>">
                        <button type="submit" name="action" value="like" class="like">
                            <i class="fa-solid fa-thumbs-up"></i> <?php echo $like_count; ?>
                        </button>
                        <button type="submit" name="action" value="dislike" class="dislike">
                            <i class="fa-solid fa-thumbs-down"></i> <?php echo $dislike_count; ?>
                        </button>
                    </form>
                </div>

                
                <!-- Show Comments Button -->
                <button onclick="toggleComments(<?php echo $note_id; ?>)">💬 Show/Hide Comments</button>

                <!-- Comments Section -->
                <div id="comments-<?php echo $note_id; ?>" class="comments-container">
                    <ul id="comments-list-<?php echo $note_id; ?>">
                        <?php
                        $comment_stmt = $conn->prepare("SELECT users.username, comments.comment FROM comments JOIN users ON comments.user_id = users.id WHERE comments.note_id = ? ORDER BY comments.created_at DESC");
                        $comment_stmt->bind_param("i", $note_id);
                        $comment_stmt->execute();
                        $comment_result = $comment_stmt->get_result();

                        while ($comment = $comment_result->fetch_assoc()): ?>
                            <li><b><?php echo htmlspecialchars($comment['username']); ?>:</b> <?php echo htmlspecialchars($comment['comment']); ?></li>
                        <?php endwhile; ?>
                    </ul>

                    <!-- Add Comment Form -->
                    <form onsubmit="addComment(event, <?php echo $note_id; ?>)">
                        <textarea id="comment-<?php echo $note_id; ?>" required></textarea>
                        <button type="submit">Post Comment</button>
                    </form>

                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No notes available.</p>
    <?php endif; ?>
</div>

</body>
</html>





































