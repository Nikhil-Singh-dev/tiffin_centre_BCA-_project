<?php
session_start();
include 'db.php';

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$upload_dir = __DIR__ . "/uploads/"; // Absolute path

// Ensure upload directory exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Fetch existing user data
$stmt = $conn->prepare("SELECT username, profile_pic FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);

    // Handle file upload
    if (!empty($_FILES["profile_pic"]["name"])) {
        $allowed_extensions = ["jpg", "jpeg", "png"];
        $file_ext = strtolower(pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION));
        $file_size = $_FILES["profile_pic"]["size"];
        $file_tmp = $_FILES["profile_pic"]["tmp_name"];
        $file_name = time() . "_" . basename($_FILES["profile_pic"]["name"]);
        $target_file = $upload_dir . $file_name;

        // Validate file type
        if (!in_array($file_ext, $allowed_extensions)) {
            die("Error: Only JPG, JPEG, and PNG files are allowed.");
        }

        // Validate file size (max 2MB)
        if ($file_size > 2 * 1024 * 1024) {
            die("Error: File size must be less than 2MB.");
        }

        // Move file to uploads directory
        if (move_uploaded_file($file_tmp, $target_file)) {
            // Remove old profile picture (if exists)
            if (!empty($user["profile_pic"]) && file_exists($upload_dir . $user["profile_pic"])) {
                unlink($upload_dir . $user["profile_pic"]);
            }

            // Update user profile with new picture
            $stmt = $conn->prepare("UPDATE users SET username = ?, profile_pic = ? WHERE id = ?");
            $stmt->bind_param("ssi", $username, $file_name, $user_id);
        } else {
            die("Error uploading file!");
        }
    } else {
        // Update username only
        $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->bind_param("si", $username, $user_id);
    }

    if ($stmt->execute()) {
        echo "Profile updated successfully!";
        header("Location: profile.php");
        exit();
    } else {
        echo "Error updating profile!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Edit Profile</h2>
    <form method="POST" enctype="multipart/form-data">
        <label>Username:</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>

        <label>Profile Picture:</label>
        <input type="file" name="profile_pic" accept="image/*">
        
        <?php if (!empty($user["profile_pic"])): ?>
            <p>Current Picture:</p>
            <img src="uploads/<?php echo $user['profile_pic']; ?>" width="100">
        <?php endif; ?>

        <button type="submit">Update Profile</button>
    </form>
</div>

</body>
</html>
