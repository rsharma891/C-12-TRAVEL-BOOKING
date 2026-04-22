<?php
/**
 * user/profile.php — User Profile Page
 *
 * Shows: avatar, name, email, phone, member since
 * Inline edit via POST form (no AJAX)
 * Profile image upload to /assets/images/users/
 */
require_once '../config/helpers.php';
requireLogin();

$userId   = (int) $_SESSION['user_id'];
$mysqli   = getDBConnection();
$user     = mysqliFetchOne(
    $mysqli,
    'SELECT user_id, name, email, phone, created_at, profile_image FROM users WHERE user_id = ?',
    [$userId], 'i'
);

if (!$user) {
    session_destroy();
    header('Location: /travelmate1/auth/login.php');
    exit;
}

// Flash messages
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Build avatar URL
$avatarUrl = '';
if (!empty($user['profile_image'])) {
    $avatarUrl = '/travelmate1/assets/images/users/' . htmlspecialchars($user['profile_image']);
} else {
    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($user['name'])
                  . '&background=e94560&color=fff&size=200&bold=true';
}

$memberSince = date('F Y', strtotime($user['created_at']));
$initial     = strtoupper(substr($user['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | TravelMate</title>
    <meta name="description" content="Manage your TravelMate profile, update personal details and upload your photo.">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --profile-radius: 18px;
            --card-bg: rgba(26, 32, 62, 0.75);
            --border-soft: rgba(255,255,255,0.10);
        }
        body { font-family: 'Inter', sans-serif; }

        /* ── Page wrapper ── */
        .profile-page { max-width: 860px; margin: 2.5rem auto; padding: 0 1.5rem 4rem; }

        /* ── Banner card ── */
        .profile-banner {
            background: linear-gradient(135deg, rgba(233,69,96,0.18) 0%, rgba(26,32,62,0.9) 60%);
            border: 1px solid rgba(233,69,96,0.25);
            border-radius: var(--profile-radius);
            padding: 2.5rem;
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        .profile-banner::before {
            content: '';
            position: absolute;
            top: -60%; left: -20%;
            width: 55%; height: 220%;
            background: radial-gradient(circle, rgba(233,69,96,0.12) 0%, transparent 70%);
            pointer-events: none;
        }

        /* ── Avatar ── */
        .avatar-wrapper {
            position: relative;
            flex-shrink: 0;
        }
        .avatar-img {
            width: 110px; height: 110px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--accent, #e94560);
            display: block;
            box-shadow: 0 8px 28px rgba(233,69,96,0.35);
        }
        .avatar-edit-btn {
            position: absolute; bottom: 4px; right: 4px;
            width: 30px; height: 30px;
            background: var(--accent, #e94560);
            border-radius: 50%;
            border: 2px solid #111;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: .75rem; color: #fff;
            transition: transform .2s;
        }
        .avatar-edit-btn:hover { transform: scale(1.15); }

        /* ── Profile meta ── */
        .profile-name { font-size: 1.9rem; font-weight: 800; color: #fff; margin: 0 0 .4rem; }
        .profile-meta-row { display: flex; flex-wrap: wrap; gap: 1rem; }
        .meta-item { color: rgba(255,255,255,.6); font-size: .9rem; display: flex; align-items: center; gap: .4rem; }
        .meta-item i { color: var(--accent, #e94560); font-size: .85rem; }

        /* ── Section cards ── */
        .profile-card {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: var(--profile-radius);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        .card-header {
            padding: 1.25rem 1.75rem;
            border-bottom: 1px solid var(--border-soft);
            display: flex;
            align-items: center;
            gap: .75rem;
        }
        .card-header h2 { font-size: 1.05rem; color: #fff; margin: 0; font-weight: 700; }
        .card-header .header-icon {
            width: 36px; height: 36px;
            background: rgba(233,69,96,.15);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: var(--accent, #e94560); font-size: .9rem;
        }
        .card-body { padding: 1.75rem; }

        /* ── Form ── */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
        @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }
        .form-field { display: flex; flex-direction: column; gap: .4rem; }
        .form-field label { font-size: .78rem; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,.5); font-weight: 600; }
        .form-field input {
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 10px;
            color: #fff;
            padding: .75rem 1rem;
            font-size: .95rem;
            font-family: 'Inter', sans-serif;
            transition: border-color .25s, background .25s;
            width: 100%;
            box-sizing: border-box;
        }
        .form-field input:focus {
            outline: none;
            border-color: var(--accent, #e94560);
            background: rgba(233,69,96,.07);
        }
        .form-field input[readonly] {
            color: rgba(255,255,255,.5);
            cursor: not-allowed;
        }
        .form-field input::placeholder { color: rgba(255,255,255,.3); }

        /* ── Buttons ── */
        .btn-save-profile {
            background: linear-gradient(135deg, #e94560, #c23152);
            color: #fff;
            border: none;
            padding: .8rem 2.2rem;
            border-radius: 50px;
            font-size: .95rem;
            font-weight: 700;
            cursor: pointer;
            transition: all .25s;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: .5rem;
        }
        .btn-save-profile:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(233,69,96,.35); }

        /* ── Flash toasts ── */
        .flash-success, .flash-error {
            padding: .9rem 1.2rem;
            border-radius: 12px;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: .6rem;
            font-size: .9rem;
            font-weight: 500;
            animation: slideDown .35s ease;
        }
        .flash-success { background: rgba(46,204,113,.12); border:1px solid rgba(46,204,113,.3); color: #2ecc71; }
        .flash-error   { background: rgba(231,76,60,.12);  border:1px solid rgba(231,76,60,.3);  color: #e74c3c; }

        /* ── Upload btn ── */
        .upload-label {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 50px;
            padding: .55rem 1.2rem;
            font-size: .82rem;
            color: rgba(255,255,255,.75);
            cursor: pointer;
            transition: all .25s;
            margin-top: .75rem;
        }
        .upload-label:hover { background: rgba(233,69,96,.12); border-color: rgba(233,69,96,.4); color: #fff; }

        /* ── Stat pills ── */
        .stat-pills { display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem; }
        .stat-pill {
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 50px;
            padding: .45rem 1rem;
            font-size: .8rem;
            color: rgba(255,255,255,.65);
            display: flex;
            align-items: center;
            gap: .4rem;
        }
        .stat-pill i { color: var(--accent, #e94560); }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: none; }
        }

        @media (max-width: 680px) {
            .profile-banner { flex-direction: column; text-align: center; padding: 2rem 1.5rem; }
            .profile-meta-row { justify-content: center; }
        }
    </style>
</head>
<body>
    <!-- Nav using existing header pattern -->
    <div class="mobile-header-bar">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
        <button class="menu-toggle" id="menuToggle" onclick="toggleMobileMenu()" aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>
    </div>
    <div id="menuOverlay" class="menu-overlay" onclick="toggleMobileMenu()"></div>
    <header id="mainNav">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
        <nav>
            <ul class="nav-links">
                <li><a href="../frontend/index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="../frontend/dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a></li>
            </ul>
        </nav>
        <div class="auth-btns">
            <a href="../frontend/logout.php" class="btn btn-outline">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </header>

    <div class="profile-page">

        <!-- Flash messages -->
        <?php if ($flashSuccess): ?>
            <div class="flash-success"><i class="fas fa-check-circle"></i> <?= sanitize($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash-error"><i class="fas fa-exclamation-circle"></i> <?= sanitize($flashError) ?></div>
        <?php endif; ?>

        <!-- ── Profile Banner ── -->
        <div class="profile-banner">
            <div class="avatar-wrapper">
                <img id="avatarPreview"
                     src="<?= $avatarUrl ?>"
                     alt="Profile photo of <?= sanitize($user['name']) ?>"
                     class="avatar-img">
                <label for="avatarInput" class="avatar-edit-btn" title="Change photo">
                    <i class="fas fa-camera"></i>
                </label>
            </div>

            <div style="flex:1; min-width:0;">
                <h1 class="profile-name"><?= sanitize($user['name']) ?></h1>
                <div class="profile-meta-row">
                    <span class="meta-item"><i class="fas fa-envelope"></i> <?= sanitize($user['email']) ?></span>
                    <?php if ($user['phone']): ?>
                        <span class="meta-item"><i class="fas fa-phone"></i> <?= sanitize($user['phone']) ?></span>
                    <?php endif; ?>
                    <span class="meta-item"><i class="fas fa-calendar-check"></i> Member since <?= $memberSince ?></span>
                </div>
                <div class="stat-pills">
                    <span class="stat-pill"><i class="fas fa-shield-alt"></i> Verified Account</span>
                    <span class="stat-pill"><i class="fas fa-user-check"></i> Active</span>
                </div>
            </div>
        </div>

        <!-- ── Upload Image Form (hidden, submits to upload-image.php) ── -->
        <form method="POST" action="upload-image.php" enctype="multipart/form-data" id="avatarForm">
            <?= csrfField() ?>
            <input type="file" id="avatarInput" name="profile_image"
                   accept="image/jpeg,image/png" style="display:none;"
                   onchange="previewAndUpload(this)">
        </form>

        <!-- ── Edit Profile Card ── -->
        <div class="profile-card">
            <div class="card-header">
                <div class="header-icon"><i class="fas fa-user-edit"></i></div>
                <h2>Edit Profile</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="update-profile.php" id="profileForm" novalidate>
                    <?= csrfField() ?>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name"
                                   value="<?= sanitize($user['name']) ?>"
                                   placeholder="Your full name"
                                   maxlength="100" required>
                        </div>
                        <div class="form-field">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone"
                                   value="<?= sanitize($user['phone'] ?? '') ?>"
                                   placeholder="+91 9876543210">
                        </div>
                        <div class="form-field" style="grid-column:1/-1;">
                            <label for="email">Email Address</label>
                            <input type="email" id="email"
                                   value="<?= sanitize($user['email']) ?>"
                                   readonly title="Email cannot be changed here">
                        </div>
                    </div>
                    <div style="margin-top:1.5rem;">
                        <button type="submit" class="btn-save-profile">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ── Profile Image Upload Card ── -->
        <div class="profile-card">
            <div class="card-header">
                <div class="header-icon"><i class="fas fa-camera"></i></div>
                <h2>Profile Picture</h2>
            </div>
            <div class="card-body" style="display:flex;align-items:center;gap:2rem;flex-wrap:wrap;">
                <img src="<?= $avatarUrl ?>"
                     alt="Current avatar"
                     style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid var(--accent);">
                <div>
                    <p style="color:rgba(255,255,255,.65);font-size:.9rem;margin:0 0 .5rem;">
                        Upload a JPG or PNG photo. Max size: <strong>2MB</strong>.
                    </p>
                    <label for="avatarInput" class="upload-label">
                        <i class="fas fa-cloud-upload-alt"></i> Choose Photo
                    </label>
                    <div id="uploadStatus" style="font-size:.82rem;margin-top:.6rem;color:rgba(255,255,255,.5);"></div>
                </div>
            </div>
        </div>

        <!-- ── Change Password Card ── -->
        <div class="profile-card">
            <div class="card-header">
                <div class="header-icon"><i class="fas fa-key"></i></div>
                <h2>Security</h2>
            </div>
            <div class="card-body" style="text-align:center;">
                <p style="color:rgba(255,255,255,.55);margin:0 0 1.25rem;font-size:.9rem;">
                    Want to change your password? We'll send you through the secure reset flow.
                </p>
                <a href="../auth/forgot-password.php" class="btn btn-outline" style="border-radius:50px;">
                    <i class="fas fa-lock"></i> Change Password
                </a>
            </div>
        </div>

    </div><!-- /.profile-page -->

    <script src="../assets/js/script.js"></script>
    <script>
        function toggleMobileMenu() {
            document.getElementById('mainNav').classList.toggle('active');
            document.getElementById('menuOverlay').classList.toggle('active');
            document.body.classList.toggle('menu-open');
        }

        function previewAndUpload(input) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];

            // Client-side validation
            const allowed = ['image/jpeg', 'image/png'];
            if (!allowed.includes(file.type)) {
                document.getElementById('uploadStatus').innerHTML =
                    '<span style="color:#e74c3c"><i class="fas fa-times-circle"></i> Only JPG/PNG files are allowed.</span>';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                document.getElementById('uploadStatus').innerHTML =
                    '<span style="color:#e74c3c"><i class="fas fa-times-circle"></i> File exceeds 2MB limit.</span>';
                return;
            }

            // Preview
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatarPreview').src = e.target.result;
            };
            reader.readAsDataURL(file);

            document.getElementById('uploadStatus').innerHTML =
                '<span style="color:rgba(255,255,255,.55)"><i class="fas fa-circle-notch fa-spin"></i> Uploading…</span>';

            // Submit the hidden form
            document.getElementById('avatarForm').submit();
        }
    </script>
</body>
</html>
