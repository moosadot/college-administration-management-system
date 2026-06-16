<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $dept = mysqli_real_escape_string($conn, $_POST['department']);
    $desig = mysqli_real_escape_string($conn, $_POST['designation']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact']);
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $plain_password = $_POST['password'];
    $pass = password_hash($plain_password, PASSWORD_DEFAULT);

    if (empty($name) || empty($dept) || empty($desig) || empty($contact) || empty($email)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9]{10}$/', $contact)) {
        $error = 'Contact number must be exactly 10 digits.';
    } else {
        $check_email_stu = mysqli_query($conn, "SELECT id FROM students WHERE email='$email'");
        $check_email_fac = mysqli_query($conn, "SELECT id FROM faculty WHERE email='$email'");
        $check_contact_stu = mysqli_query($conn, "SELECT id FROM students WHERE contact='$contact'");
        $check_contact_fac = mysqli_query($conn, "SELECT id FROM faculty WHERE contact='$contact'");

        if (mysqli_num_rows($check_email_stu) > 0 || mysqli_num_rows($check_email_fac) > 0) {
            $error = 'This email is already registered.';
        } elseif (mysqli_num_rows($check_contact_stu) > 0 || mysqli_num_rows($check_contact_fac) > 0) {
            $error = 'This contact number is already registered.';
        } else {
            $img_name = '';
            if (!empty($_FILES['profile_image']['name'])) {
                $target_dir = "../uploads/faculty/";
                if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
                $img_name = time() . "_" . basename($_FILES['profile_image']['name']);
                move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_dir . $img_name);
            }

            $q = "INSERT INTO faculty (name, department, designation, contact, email, password, plain_password, profile_image) 
                  VALUES ('$name', '$dept', '$desig', '$contact', '$email', '$pass', '$plain_password', '$img_name')";
            if (mysqli_query($conn, $q)) {
                header("Location: view_faculty.php?toast=added");
                exit;
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Faculty – Nova Crest University</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --sidebar-w:    260px;
            --text-main:    #ffffff;
            --text-muted:   rgba(255, 255, 255, 0.65);
        }

        html, body {
            height: 100vh; width: 100vw;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            overflow: hidden; 
            background: #0d0f12;
        }

        /* --- LIQUID BACKGROUND --- */
        .liquid-bg { position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; }
        .liquid-blob { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.7; animation: liquidFlow 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1); }
        .blob-1 { width: 55vw; height: 55vw; background: #2f3542; top: -10vw; left: -10vw; }
        .blob-2 { width: 45vw; height: 45vw; background: #57606f; bottom: -10vw; right: -5vw; animation-delay: -5s; }
        .blob-3 { width: 45vw; height: 45vw; background: #1e222b; top: 40vh; left: 30vw; animation-delay: -10s; }

        @keyframes liquidFlow {
            0%   { transform: translate(0, 0) scale(1) rotate(0deg); }
            50%  { transform: translate(5vw, 10vh) scale(1.1) rotate(45deg); }
            100% { transform: translate(-5vw, -5vh) scale(0.9) rotate(90deg); }
        }

        .glass-app-container { position: relative; z-index: 2; width: 100vw; height: 100vh; display: flex; background: transparent; overflow: hidden; }

        /* SIDEBAR STYLING - Standardized */
        .sidebar { width: var(--sidebar-w) !important; background: rgba(10, 10, 15, 0.2) !important; border-right: 1px solid rgba(255, 255, 255, 0.05) !important; backdrop-filter: blur(40px) saturate(120%) !important; -webkit-backdrop-filter: blur(40px) saturate(120%) !important; padding: 32px 24px !important; flex-shrink: 0; overflow-y: auto; display: flex !important; flex-direction: column !important; box-shadow: 5px 0 20px rgba(0,0,0,0.1) !important; }
        .sidebar::-webkit-scrollbar { display: none; }
        .sidebar-brand { border-bottom: none !important; margin-bottom: 8px !important; padding: 0 !important; display: flex !important; align-items: center !important; gap: 12px !important; }
        .sidebar .brand-text strong { font-size: 14px !important; letter-spacing: 0 !important; text-transform: none !important; color: #fff !important; font-family: 'Inter', sans-serif !important; }
        .sidebar .brand-text span { display: none !important; }
        .sidebar .brand-icon { width: 36px !important; height: 36px !important; flex-shrink:0 !important; display:flex !important; }
        .sidebar .brand-icon img { width: 100% !important; height: 100% !important; border-radius: 50% !important; border: none !important; box-shadow: none !important; filter: none !important; object-fit: contain !important; }
        .sidebar .nav-label { font-size: 11px !important; text-transform: uppercase !important; letter-spacing: 1.5px !important; color: rgba(255,255,255,0.4) !important; font-weight: 700 !important; padding: 16px 12px 8px !important; display: block !important; }
        .sidebar .nav-link { display: flex !important; align-items: center !important; padding: 12px 14px !important; font-size: 13px !important; color: rgba(255,255,255,0.7) !important; border-radius: 12px !important; gap: 12px !important; font-weight: 500 !important; margin-bottom: 4px !important; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important; text-decoration: none !important; }
        .sidebar .nav-link i { width: 18px !important; font-size: 14px !important; text-align: center !important; }
        .sidebar .nav-link.active { background: rgba(255,255,255,0.1) !important; color: #ffffff !important; border: 1px solid rgba(255,255,255,0.1) !important; box-shadow: inset 0 0 10px rgba(255,255,255,0.02) !important; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.08) !important; color: #ffffff !important; }
        .sidebar .sidebar-footer { margin-top: auto !important; padding-top: 16px !important; border-top: 1px solid rgba(255,255,255,0.05) !important; }

        /* Main Content */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; }
        .main-content::-webkit-scrollbar { display: none; }
        .top-container { width: 100%; max-width: 600px; }

        /* Header Section */
        .header-section { display: flex; align-items: center; gap: 16px; margin-bottom: 32px; }
        .header-info h1 { font-size: 28px; font-weight: 700; color: #fff; }
        .header-info p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Form Card */
        .form-card { background: rgba(255,255,255,0.02); backdrop-filter: blur(24px) saturate(1.5); border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.2); border-left: 1px solid rgba(255,255,255,0.1); border-radius: 28px; padding: 40px; box-shadow: 0 15px 40px rgba(0,0,0,0.25); position: relative; }
        
        .field { margin-bottom: 24px; }
        .field label { display: block; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        .input-wrap { position: relative; }
        .input-wrap i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px; z-index: 2; }
        
        input:not([type="file"]), select, .custom-select-trigger { width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); border-radius: 14px; padding: 14px 18px 14px 44px; color: #fff; font-family: 'Inter'; font-size: 15px; outline: none; transition: 0.2s; }
        input:focus, select:focus, .custom-select-trigger:focus { border-color: rgba(255,255,255,0.3); background: rgba(255,255,255,0.08); box-shadow: 0 0 15px rgba(255,255,255,0.03); }

        /* Custom Dropdown Styling */
        .custom-dropdown { position: relative; }
        .custom-select-trigger { cursor: pointer; display: flex; align-items: center; justify-content: space-between; }
        .custom-select-trigger span { flex: 1; }
        .custom-select-trigger::after { content: '\f107'; font-family: 'Font Awesome 6 Free'; font-weight: 900; font-size: 12px; margin-left: 10px; opacity: 0.5; transition: 0.3s; }
        .custom-select-trigger.open::after { transform: rotate(180deg); }

        .dropdown-menu { position: absolute; top: calc(100% + 10px); left: 0; width: 100%; background: rgba(20, 22, 26, 0.95); backdrop-filter: blur(30px); border: 1px solid rgba(255,255,255,0.15); border-radius: 16px; padding: 8px; z-index: 100; display: none; box-shadow: 0 10px 30px rgba(0,0,0,0.5); max-height: 300px; overflow-y: auto; }
        .dropdown-menu.open { display: block; animation: dropIn 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        @keyframes dropIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        .dd-group { font-size: 10px; font-weight: 800; color: rgba(255,255,255,0.3); text-transform: uppercase; letter-spacing: 1.5px; padding: 12px 16px 6px; }
        .dd-option { padding: 12px 16px; border-radius: 10px; cursor: pointer; font-size: 14px; transition: 0.2s; display: flex; align-items: center; justify-content: space-between; }
        .dd-option:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .dd-option.selected { background: rgba(255,255,255,0.15); color: #fff; font-weight: 600; }
        .dd-option.selected::after { content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900; font-size: 10px; color: #fff; }

        /* File Input */
        input[type="file"] { width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); border-radius: 14px; padding: 10px; color: var(--text-muted); font-size: 14px; cursor: pointer; }
        input[type="file"]::-webkit-file-upload-button { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 8px 16px; border-radius: 10px; cursor: pointer; margin-right: 12px; transition: 0.2s; }
        input[type="file"]::-webkit-file-upload-button:hover { background: rgba(255,255,255,0.2); }

        .btn-submit { width: 100%; background: #fff; color: #000; border: none; padding: 16px; border-radius: 14px; font-size: 15px; font-weight: 700; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-submit:hover { background: rgba(255,255,255,0.9); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }

        .msg { padding: 16px; border-radius: 14px; font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
        .msg.success { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
        .msg.error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }

        .id-badge { background: rgba(255,255,255,0.05); padding: 12px 20px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.1); color: var(--text-muted); font-size: 13px; margin-bottom: 32px; display: flex; align-items: center; gap: 12px; }
        .id-badge b { color: #fff; font-weight: 700; }
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
</div>

<div class="glass-app-container">
    <?php 
    ob_start();
    $relPath = "../"; 
    include '../includes/sidebar.php'; 
    $sidebarHtml = ob_get_clean();
    echo $sidebarHtml;
    ?>

    <main class="main-content">
        <div class="top-container">
            <div class="header-section">
                <a href="view_faculty.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                <div class="header-info">
                    <h1>Add Faculty</h1>
                    <p>Register a new faculty member with department assignment</p>
                </div>
            </div>

            <div class="form-card">
                <?php if ($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

                <div class="id-badge">
                    <i class="fas fa-id-card"></i>
                    Faculty ID will be <b>Generated Automatically</b> (e.g. FAC2024)
                </div>

                <form method="POST" enctype="multipart/form-data" id="facultyForm">
                    <div class="field">
                        <label>Profile Image (Optional)</label>
                        <input type="file" name="profile_image" accept="image/*">
                    </div>

                    <div class="field">
                        <label>Full Name</label>
                        <div class="input-wrap">
                            <i class="fas fa-user-tie"></i>
                            <input type="text" name="name" placeholder="Enter full name" required>
                        </div>
                    </div>

                    <div class="field">
                        <label>Email Address</label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" placeholder="faculty@college.edu" required>
                        </div>
                    </div>

                    <div class="field">
                        <label>Account Password</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" placeholder="Create a secure password" required>
                        </div>
                    </div>

                    <div class="field">
                        <label>Department / Core Subject</label>
                        <div class="custom-dropdown" id="deptDropdown">
                            <div class="input-wrap">
                                <i class="fas fa-building"></i>
                                <div class="custom-select-trigger" id="trigger" tabindex="0">
                                    <span id="triggerText">-- Select Department --</span>
                                </div>
                            </div>
                            <div class="dropdown-menu" id="menu">
                                <?php
                                $sessCourse = $_SESSION['active_course'] ?? 'All';
                                $lang_options = ['English','Hindi','Kannada','Sanskrit','Tamil','Telugu','Marathi','Urdu','French','German'];
                                ?>
                                <div class="dd-group">Core Departments</div>
                                <?php if ($sessCourse !== 'All' && $sessCourse !== 'Both' && !empty($sessCourse)): ?>
                                    <div class="dd-option" data-value="<?= htmlspecialchars($sessCourse) ?>"><?= htmlspecialchars($sessCourse) ?></div>
                                <?php else:
                                    $cRes = mysqli_query($conn, "SELECT course_name FROM courses ORDER BY id ASC");
                                    while ($cRow = mysqli_fetch_assoc($cRes)):
                                        $cName = htmlspecialchars($cRow['course_name']);
                                ?>
                                    <div class="dd-option" data-value="<?= $cName ?>"><?= $cName ?></div>
                                <?php endwhile; endif; ?>
                                <div class="dd-group">Languages</div>
                                <?php foreach ($lang_options as $lang): ?>
                                    <div class="dd-option" data-value="<?= $lang ?>"><?= $lang ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <input type="hidden" name="department" id="deptValue" required>
                    </div>

                    <div class="field">
                        <label>Designation</label>
                        <div class="input-wrap">
                            <i class="fas fa-briefcase"></i>
                            <input type="text" name="designation" placeholder="e.g. Assistant Professor" required>
                        </div>
                    </div>

                    <div class="field">
                        <label>Contact Number</label>
                        <div class="input-wrap">
                            <i class="fas fa-phone"></i>
                            <input type="text" name="contact" maxlength="10" placeholder="10-digit mobile number" required oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Register Faculty</button>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
    const trigger = document.getElementById('trigger');
    const menu = document.getElementById('menu');
    const text = document.getElementById('triggerText');
    const hidden = document.getElementById('deptValue');

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        trigger.classList.toggle('open');
        menu.classList.toggle('open');
    });

    document.querySelectorAll('.dd-option').forEach(opt => {
        opt.addEventListener('click', () => {
            text.textContent = opt.textContent;
            hidden.value = opt.dataset.value;
            document.querySelectorAll('.dd-option').forEach(o => o.classList.remove('selected'));
            opt.classList.add('selected');
            trigger.classList.remove('open');
            menu.classList.remove('open');
        });
    });

    document.addEventListener('click', () => {
        trigger.classList.remove('open');
        menu.classList.remove('open');
    });

    document.getElementById('facultyForm').addEventListener('submit', function(e) {
        if (!hidden.value) {
            e.preventDefault();
            trigger.style.borderColor = '#ef4444';
            setTimeout(() => trigger.style.borderColor = '', 2000);
        }
    });
</script>

</body>
</html>

