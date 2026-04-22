<?php
/**
 * Edit Profile Page
 * TravelMate - Update user profile information and password
 */
require_once '../config/helpers.php';
requireLogin();

$userId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | TravelMate</title>
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <meta name="user-id" content="<?= sanitize($userId) ?>">
    <link rel="stylesheet" href="../assets/css/style.css?v=4">
    <link rel="stylesheet" href="../assets/css/custom.css?v=4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .profile-edit-container { max-width: 700px; margin: 2rem auto; padding: 0 1.5rem; }
        .form-section {
            background: rgba(26, 26, 46, 0.9);
            border: 1px solid rgba(233, 69, 96, 0.3);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .form-section h2 { color: #fff; margin-top: 0; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; color: rgba(255,255,255,0.8); margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input {
            width: 100%; padding: 12px; background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15); border-radius: 8px;
            color: #fff; font-size: 1rem; box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none; border-color: #e94560; background: rgba(233, 69, 96, 0.1);
        }
        .form-group input::placeholder { color: rgba(255,255,255,0.4); }
        .btn-group { display: flex; gap: 1rem; }
        .btn-group button { flex: 1; padding: 12px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 1rem; transition: 0.3s; }
        .btn-save { background: linear-gradient(135deg, #e94560, #c23152); color: #fff; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(233, 69, 96, 0.4); }
        .btn-cancel { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.2); }
        .btn-cancel:hover { background: rgba(255,255,255,0.15); }
        .message { padding: 12px 16px; border-radius: 8px; margin-bottom: 1rem; display: none; }
        .message.success { background: rgba(46, 204, 113, 0.2); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.3); }
        .message.error { background: rgba(231, 76, 60, 0.2); color: #e74c3c; border: 1px solid rgba(231, 76, 60, 0.3); }
        .password-strength { height: 4px; border-radius: 2px; margin-top: 0.5rem; background: rgba(255,255,255,0.1); }
        .password-strength.weak { background: #e74c3c; }
        .password-strength.medium { background: #f39c12; }
        .password-strength.strong { background: #2ecc71; }
        .strength-text { font-size: 0.8rem; color: rgba(255,255,255,0.6); margin-top: 0.3rem; }
        .back-link { display: inline-block; color: #e94560; text-decoration: none; margin-bottom: 1rem; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <header>
        <a href="index.php" class="logo">TravelMate</a>
        <nav>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
            </ul>
        </nav>
        <div class="auth-btns">
            <a href="logout.php" class="btn btn-accent"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </header>

    <div class="profile-edit-container">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

        <!-- Edit Profile Section -->
        <div class="form-section">
            <h2><i class="fas fa-user-edit"></i> Edit Profile</h2>
            <div id="profile-message" class="message"></div>

            <div class="form-group" style="text-align: center;">
                <img id="profile-img-preview" src="" alt="Profile Picture"
                     style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid var(--accent);margin-bottom:1rem;display:inline-block;background:#333;">
                <br>
                <label for="profile-picture" style="cursor:pointer; color:var(--accent); text-decoration:underline; font-weight:600;">
                    <i class="fas fa-camera"></i> Change Photo
                </label>
                <input type="file" id="profile-picture" accept="image/jpeg, image/png, image/webp" style="display:none;" onchange="uploadAvatar(this)">
            </div>

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="profile-name" placeholder="Your full name">
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" id="profile-email" placeholder="your@email.com">
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" id="profile-phone" placeholder="+91 9999999999">
            </div>

            <div class="btn-group">
                <button class="btn-save" onclick="saveProfile()"><i class="fas fa-save"></i> Save Changes</button>
                <button class="btn-cancel" onclick="goToDashboard()"><i class="fas fa-arrow-left"></i> Back to Dashboard</button>
            </div>
        </div>

        <!-- Change Password Section -->
        <div class="form-section">
            <h2><i class="fas fa-lock"></i> Change Password</h2>
            <div id="password-message" class="message"></div>

            <div class="form-group">
                <label>Current Password</label>
                <input type="password" id="current-password" placeholder="Enter current password">
            </div>

            <div class="form-group">
                <label>New Password</label>
                <input type="password" id="new-password" placeholder="Enter new password" oninput="checkPasswordStrength()">
                <div id="password-strength" class="password-strength"></div>
                <div id="strength-text" class="strength-text"></div>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" id="confirm-password" placeholder="Confirm new password">
            </div>

            <div class="btn-group">
                <button class="btn-save" onclick="changePassword()"><i class="fas fa-key"></i> Change Password</button>
                <button class="btn-cancel" onclick="goToDashboard()"><i class="fas fa-arrow-left"></i> Back to Dashboard</button>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js?v=4"></script>
    <script>
        $(document).ready(function () {
            loadProfile();
        });

        async function loadProfile() {
            var response = await apiCall('/travelmate1/api/user-profile.php');

            if (response.data.success) {
                var data = response.data.data;
                $('#profile-name').val(data.name);
                $('#profile-email').val(data.email);
                $('#profile-phone').val(data.phone || '');
                if (data.profile_picture) {
                    $('#profile-img-preview').attr('src', data.profile_picture);
                }
                clearMessages();
            } else {
                showMessage('error', 'Failed to load profile data.');
            }
        }

        async function uploadAvatar(input) {
            if (!input.files || !input.files[0]) return;
            var file = input.files[0];
            
            var formData = new FormData();
            formData.append('profile_picture', file);
            formData.append('csrf_token', $('meta[name="csrf-token"]').attr('content'));
            
            showMessage('info', 'Uploading picture...', 'profile-message');
            
            try {
                var res = await fetch('/travelmate1/api/upload-avatar.php', {
                    method: 'POST',
                    body: formData
                });
                var response = await res.json();
                
                if (response.success) {
                    $('#profile-img-preview').attr('src', response.data.profile_picture);
                    showMessage('success', 'Profile picture updated successfully!', 'profile-message');
                } else {
                    showMessage('error', response.message || 'Failed to upload picture.', 'profile-message');
                }
            } catch (err) {
                showMessage('error', 'Network error while uploading picture.', 'profile-message');
                console.error(err);
            }
        }

        async function saveProfile() {
            var name = $('#profile-name').val().trim();
            var email = $('#profile-email').val().trim();
            var phone = $('#profile-phone').val().trim();

            if (!name) {
                showMessage('error', 'Please enter your name.', 'profile-message');
                return;
            }

            var $btn = $('.btn-save').first();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

            try {
                var response = await apiCall('/travelmate1/api/user-profile.php', 'PUT', {
                    name: name,
                    email: email,
                    phone: phone
                });

                $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Save Changes');

                if (response && response.data && response.data.success) {
                    showMessage('success', 'Profile updated successfully!', 'profile-message');
                    setTimeout(() => {
                        window.location.href = 'dashboard.php';
                    }, 800);
                } else {
                    var errMsg = (response && response.data && response.data.message) || 'Failed to update profile.';
                    showMessage('error', errMsg, 'profile-message');
                }
            } catch (err) {
                $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Save Changes');
                showMessage('error', 'Network error. Please check your connection.', 'profile-message');
                console.error('Save profile error:', err);
            }
        }

        function checkPasswordStrength() {
            var pwd = $('#new-password').val();
            var strength = 0;
            var $strengthBar = $('#password-strength');
            var $strengthText = $('#strength-text');

            if (pwd.length >= 8) strength++;
            if (/[A-Z]/.test(pwd)) strength++;
            if (/[0-9]/.test(pwd)) strength++;
            if (/[!@#$%^&*]/.test(pwd)) strength++;

            $strengthBar.removeClass('weak medium strong');
            if (pwd.length === 0) {
                $strengthBar.css('background', 'rgba(255,255,255,0.1)');
                $strengthText.text('');
            } else if (strength <= 1) {
                $strengthBar.addClass('weak');
                $strengthText.text('Weak password');
            } else if (strength <= 2) {
                $strengthBar.addClass('medium');
                $strengthText.text('Medium strength');
            } else {
                $strengthBar.addClass('strong');
                $strengthText.text('Strong password');
            }
        }

        function resetPasswordForm() {
            $('#current-password').val('');
            $('#new-password').val('');
            $('#confirm-password').val('');
            $('#password-strength').attr('class', 'password-strength');
            $('#strength-text').text('');
            clearMessages();
        }

        function goToDashboard() {
            window.location.href = 'dashboard.php';
        }

        async function changePassword() {
            var currentPwd = $('#current-password').val();
            var newPwd = $('#new-password').val();
            var confirmPwd = $('#confirm-password').val();

            if (!currentPwd || !newPwd) {
                showMessage('error', 'Please fill in all password fields.', 'password-message');
                return;
            }

            if (newPwd !== confirmPwd) {
                showMessage('error', 'New passwords do not match.', 'password-message');
                return;
            }

            var $btn = $('.btn-save').eq(1);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Changing...');

            var response = await apiCall('/travelmate1/api/user-profile.php', 'POST', {
                current_password: currentPwd,
                new_password: newPwd,
                confirm_password: confirmPwd
            });

            $btn.prop('disabled', false).html('<i class="fas fa-key"></i> Change Password');

            if (response.data.success) {
                showMessage('success', 'Password changed successfully!', 'password-message');
                resetPasswordForm();
                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 800);
            } else {
                showMessage('error', response.data.message || 'Failed to change password.', 'password-message');
            }
        }

        function showMessage(type, text, elementId) {
            var $msg = $('#' + elementId);
            $msg.removeClass('success error').addClass(type).text(text).show();
        }

        function clearMessages() {
            $('.message').hide().removeClass('success error').text('');
        }
    </script>
</body>
</html>
