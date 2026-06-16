<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit; }
include '../db.php';

$id = (int)$_GET['id'];
$fRes = mysqli_query($conn, "SELECT * FROM faculty WHERE id=$id");
$faculty = mysqli_fetch_assoc($fRes);

if (!$faculty) { header("Location: view_faculty.php"); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Prioritize Remove Photo
    if (isset($_POST['remove_f_photo'])) {
        $img = $faculty['profile_image'];
        if ($img) {
            $dir = "../uploads/faculty/";
            if (file_exists($dir . $img)) unlink($dir . $img);
            mysqli_query($conn, "UPDATE faculty SET profile_image = NULL WHERE id = $id");
            header("Location: edit_faculty.php?id=$id&msg=photo_removed");
            exit;
        }
    }

    // 2. Main Profile Update
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $dept = mysqli_real_escape_string($conn, $_POST['department']);
    $desig = mysqli_real_escape_string($conn, $_POST['designation']);
    $contact = mysqli_real_escape_string($conn, trim($_POST['contact']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    
    // Advanced Validation
    if (empty($name) || empty($dept) || empty($desig) || empty($contact) || empty($email)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9]{10}$/', $contact)) {
        $error = 'Contact number must be exactly 10 digits.';
    } else {
        // Cross-Entity Uniqueness Check
        $check_email_stu = mysqli_query($conn, "SELECT id FROM students WHERE email='$email'");
        $check_email_fac = mysqli_query($conn, "SELECT id FROM faculty WHERE email='$email' AND id != $id");
        $check_contact_stu = mysqli_query($conn, "SELECT id FROM students WHERE contact='$contact'");
        $check_contact_fac = mysqli_query($conn, "SELECT id FROM faculty WHERE contact='$contact' AND id != $id");

        if (mysqli_num_rows($check_email_stu) > 0 || mysqli_num_rows($check_email_fac) > 0) {
            $error = 'This email is already registered (either as Student or Faculty).';
        } elseif (mysqli_num_rows($check_contact_stu) > 0 || mysqli_num_rows($check_contact_fac) > 0) {
            $error = 'This contact number is already registered (either as Student or Faculty).';
        } else {
            // Handle image upload
            $img_name = $faculty['profile_image'];
            if (!empty($_FILES['profile_image']['name'])) {
                $target_dir = "../uploads/faculty/";
                if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
                $new_img_name = time() . "_" . basename($_FILES['profile_image']['name']);
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_dir . $new_img_name)) {
                    if ($img_name && file_exists($target_dir . $img_name)) unlink($target_dir . $img_name);
                    $img_name = $new_img_name;
                }
            }

            $pw_q = "";
            if (!empty($_POST['password'])) {
                $plain_password = $_POST['password'];
                $hash = password_hash($plain_password, PASSWORD_DEFAULT);
                $pw_q = ", password='$hash', plain_password='$plain_password'";
            }

            $q = "UPDATE faculty SET 
                  name='$name', department='$dept', designation='$desig', 
                  contact='$contact', email='$email', profile_image=" . ($img_name ? "'$img_name'" : "NULL") . " $pw_q
                  WHERE id=$id";
            if (mysqli_query($conn, $q)) {
                header("Location: view_faculty.php?toast=updated");
                exit;
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
        }
    }
}

$success = '';
if(isset($_GET['msg']) && $_GET['msg'] == 'photo_removed') {
    $success = "Profile photo has been removed!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Faculty – Nova Crest University</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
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
            height: 100vh; 
            width: 100vw;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            overflow: hidden; 
            margin: 0; 
            padding: 0;
            background: #0d0f12;
        }

        /* --- LIQUID BACKGROUND (Monochrome Grey Theme) --- */
        .liquid-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0d0f12; z-index: 0; overflow: hidden; }
        .liquid-blob { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.7; animation: liquidFlow 25s infinite alternate cubic-bezier(0.4, 0, 0.2, 1); }
        .blob-1 { width: 55vw; height: 55vw; background: #2f3542; top: -10vw; left: -10vw; }
        .blob-2 { width: 45vw; height: 45vw; background: #57606f; bottom: -10vw; right: -5vw; animation-delay: -5s; }
        .blob-3 { width: 45vw; height: 45vw; background: #1e222b; top: 40vh; left: 30vw; animation-delay: -10s; }
        .blob-4 { width: 35vw; height: 35vw; background: #4b5261; bottom: 20vh; left: -5vw; animation-delay: -15s; }

        @keyframes liquidFlow {
            0%   { transform: translate(0, 0) scale(1) rotate(0deg); }
            50%  { transform: translate(5vw, 10vh) scale(1.1) rotate(45deg); }
            100% { transform: translate(-5vw, -5vh) scale(0.9) rotate(90deg); }
        }

        /* Full-screen application container */
        .glass-app-container { position: relative; z-index: 2; width: 100vw; height: 100vh; display: flex; background: transparent; overflow: hidden; }

        /* SIDEBAR STYLING */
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

        /* Main Content */
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; overflow-x: hidden; min-height: 0; }
        .main-content::-webkit-scrollbar { display: none; }
        
        .top-container { width: 100%; max-width: 800px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 32px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Form Card */
        .form-card { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 20px; padding: 32px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); position:relative; overflow:hidden; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .field { margin-bottom: 20px; }
        .field.full { grid-column: span 2; }
        .field label { display:block; font-size:13px; font-weight:600; color:rgba(255,255,255,0.6); margin-bottom:8px; }
        
        input:not([type="file"]), select, textarea { width:100%; padding:14px 16px; border-radius:14px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.03); color:var(--text-main); font-family:inherit; font-size:14px; outline:none; transition:all 0.25s; }
        input:focus, select:focus, textarea:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.06); }
        
        .btn-submit { width:100%; padding:14px; margin-top:10px; border-radius:14px; cursor:pointer; font-family:inherit; font-size:14px; font-weight:600; color:#fff; background:rgba(129, 140, 248, 0.2); border:1px solid rgba(129, 140, 248, 0.4); transition:all 0.2s; backdrop-filter: blur(10px);}
        .btn-submit:hover { transform:translateY(-2px); background:rgba(129, 140, 248, 0.3); }

        /* Premium File Input */
        input[type="file"] { width:100%; padding:10px 12px; border-radius:14px; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.03); color:rgba(255,255,255,0.8); cursor:pointer; font-family:'Inter'; }
        input[type="file"]::-webkit-file-upload-button { background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.1); color:#fff; padding:8px 16px; border-radius:8px; margin-right:12px; cursor:pointer; transition:all 0.2s; }
        input[type="file"]::-webkit-file-upload-button:hover { background:rgba(255,255,255,0.15); }
        
        .msg { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:600; padding:14px 20px; border-radius:16px; margin-bottom:24px; }
        .msg.success { color:#10b981; background:rgba(16,185,129,0.1); border:1px solid rgba(16,185,129,0.2); }
        .msg.error { color:#ef4444; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); }

        .current-img { width:64px; height:64px; border-radius:14px; object-fit:cover; margin-bottom:0; border:1px solid rgba(255,255,255,0.2); }
    </style>
</head>
<body>

<div class="liquid-bg">
    <div class="liquid-blob blob-1"></div>
    <div class="liquid-blob blob-2"></div>
    <div class="liquid-blob blob-3"></div>
    <div class="liquid-blob blob-4"></div>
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
                <div class="header-info">
                    <h1 style="display:flex; align-items:center;">
                        <a href="view_faculty.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                        Edit Faculty Profile
                    </h1>
                </div>
            </div>

            <?php if($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
            <?php if($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

            <div class="form-card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="field full">
                            <label>Full Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($faculty['name']) ?>" required>
                        </div>
                        <div class="field">
                            <label>Department</label>
                            <select name="department" required>
                                <?php
                                $cRes = mysqli_query($conn, "SELECT course_name FROM courses ORDER BY id ASC");
                                while($cRow = mysqli_fetch_assoc($cRes)):
                                    $cName = htmlspecialchars($cRow['course_name']);
                                    $sel = $faculty['department'] === $cName ? 'selected' : '';
                                ?>
                                <option value="<?= $cName ?>" <?= $sel ?>><?= $cName ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label>Designation</label>
                            <input type="text" name="designation" value="<?= htmlspecialchars($faculty['designation']) ?>" required>
                        </div>
                        <div class="field">
                            <label>Contact Number (10 Digits)</label>
                            <input type="text" name="contact" value="<?= htmlspecialchars($faculty['contact']) ?>" required oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)">
                        </div>
                        <div class="field">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($faculty['email']) ?>" required>
                        </div>
                        <div class="field full">
                            <label>New Password (leave blank to keep current)</label>
                            <input type="password" name="password" placeholder="••••••••">
                        </div>
                        
                        <div class="field full">
                            <label>Profile Image</label>
                            <div style="display:flex; align-items:center; gap:20px; background:rgba(255,255,255,0.02); padding:16px; border-radius:16px; border:1px solid rgba(255,255,255,0.05);">
                                <div style="position:relative;">
                                    <?php if($faculty['profile_image']): ?>
                                        <img src="../uploads/faculty/<?= htmlspecialchars($faculty['profile_image']) ?>" class="current-img">
                                        <button type="submit" name="remove_f_photo" onclick="return confirm('Remove photo?')" style="position:absolute; top:-8px; right:-8px; width:24px; height:24px; border-radius:50%; background:#ef4444; border:2px solid #0d0f12; color:#fff; font-size:10px; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 8px rgba(0,0,0,0.3); z-index:10;"><i class="fas fa-trash"></i></button>
                                    <?php else: ?>
                                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($faculty['name']) ?>&background=random&color=fff&size=80" class="current-img">
                                    <?php endif; ?>
                                </div>
                                <input type="file" name="profile_image" accept="image/*" style="flex:1;">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-submit">Update Faculty Member</button>
                </form>
            </div>
        </div>
    </main>
</div>

</body>
</html>



