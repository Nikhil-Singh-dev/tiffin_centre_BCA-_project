<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Note Sharing - Login & Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Background Blur -->
<div class="modal-bg" id="modalBg">
    
    <!-- Login Modal (Default Open) -->
    <div class="modal active" id="loginModal">
        <span class="close-btn" id="closeBtn">&times;</span>
        <h2>Login</h2>
        <form action="login.php" method="POST">
            <input type="email" name="email" placeholder="Enter Email" required>
            <input type="password" name="password" placeholder="Enter Password" required>
            <button type="submit">Login</button>
        </form>
        <p>Don't have an account? <a href="#" id="registerLink">Register</a></p>
    </div>

    <!-- Register Modal (Initially Hidden) -->
    <div class="modal" id="registerModal">
        <span class="close-btn" id="closeBtn2">&times;</span>
        <h2>Register</h2>
        <form action="register.php" method="POST">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Enter Email" required>
            <input type="password" name="password" placeholder="Create Password" required>
            <button type="submit">Register</button>
        </form>
        <p>Already have an account? <a href="#" id="loginLink">Login</a></p>
    </div>
</div>

<script>
// Select Elements
const loginModal = document.getElementById('loginModal');
const registerModal = document.getElementById('registerModal');
const modalBg = document.getElementById('modalBg');

// Show Register Modal
document.getElementById('registerLink').addEventListener('click', function(event) {
    event.preventDefault();
    loginModal.classList.remove('active');
    registerModal.classList.add('active');
});

// Show Login Modal
document.getElementById('loginLink').addEventListener('click', function(event) {
    event.preventDefault();
    registerModal.classList.remove('active');
    loginModal.classList.add('active');
});

// Hide Modal when clicked outside
modalBg.addEventListener('click', function(e) {
    if (e.target === modalBg) {
        modalBg.style.display = 'none';
    }
});

// Close Buttons
document.getElementById('closeBtn').addEventListener('click', function() {
    modalBg.style.display = 'none';
});

document.getElementById('closeBtn2').addEventListener('click', function() {
    modalBg.style.display = 'none';
});

// Ensure Modal is Visible When Needed
window.onload = function() {
    modalBg.style.display = 'flex';
}
</script>

</body>
</html>
