<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = password_hash($_POST["password"], PASSWORD_BCRYPT);

    // File Upload Handling
    $profile_pic = "default.jpg"; // Default profile picture

    if (!empty($_FILES["profile_pic"]["name"])) {
        $target_dir = "uploads/";  // Upload folder
        $profile_pic = time() . "_" . basename($_FILES["profile_pic"]["name"]);
        $target_file = $target_dir . $profile_pic;

        if (!move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
            echo "Error uploading profile picture!";
            exit();
        }
    }

    // Check if email already exists
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo "Error: Email already registered. <a href='index.php'>Login Here</a>";
    } else {
        // Insert new user with profile picture
        $sql = "INSERT INTO users (username, email, password, profile_pic) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $username, $email, $password, $profile_pic);

        if ($stmt->execute()) {
            echo "<script>
                alert('Registration successful! Click OK to login.');
                window.location.href = 'index.php';
            </script>";
            exit();         
            
        } else {
            echo "Error: " . $conn->error;
        }
    }
    $stmt->close();
}
$conn->close();
?>

<!-- HTML Form with Profile Picture Upload -->
<!-- <form method="post" enctype="multipart/form-data">
    <input type="text" name="name" placeholder="Full Name" required><br>
    <input type="email" name="email" placeholder="Enter Email" required><br>
    <input type="password" name="password" placeholder="Create Password" required><br>
    <input type="file" name="profile_pic" accept="image/*"><br> Profile Pic Input -->
    <!-- <button type="submit">Register</button>
</form>  -->


