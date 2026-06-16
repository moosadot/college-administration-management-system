<?php
ob_start();
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit;
}
include '../db.php';

$success = '';
$error   = '';

if (!isset($_GET['id'])) {
    header("Location: view_students.php");
    exit;
}

$id = (int)$_GET['id'];
$q = mysqli_query($conn, "SELECT * FROM students WHERE id=$id");
if (mysqli_num_rows($q) == 0) {
    header("Location: view_students.php");
    exit;
}
$student = mysqli_fetch_assoc($q);

// Active Tab logic
$active_tab = $_GET['tab'] ?? 'profile';

// Handle Student Profile Update
if (isset($_POST['submit_profile'])) {
    $name   = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email']));
    $contact = mysqli_real_escape_string($conn, trim($_POST['contact']));
    $course = mysqli_real_escape_string($conn, $_POST['course']);

    if (empty($name) || empty($email) || empty($course) || empty($contact)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!preg_match('/^[0-9]{10}$/', $contact)) {
        $error = 'Contact number must be exactly 10 digits.';
    } else {
        // Cross-Entity Uniqueness Check
        $check_email_stu = mysqli_query($conn, "SELECT id FROM students WHERE email='$email' AND id != $id");
        $check_email_fac = mysqli_query($conn, "SELECT id FROM faculty WHERE email='$email'");
        $check_contact_stu = mysqli_query($conn, "SELECT id FROM students WHERE contact='$contact' AND id != $id");
        $check_contact_fac = mysqli_query($conn, "SELECT id FROM faculty WHERE contact='$contact'");

        if (mysqli_num_rows($check_email_stu) > 0 || mysqli_num_rows($check_email_fac) > 0) {
            $error = 'This email is already registered (either as Student or Faculty).';
        } elseif (mysqli_num_rows($check_contact_stu) > 0 || mysqli_num_rows($check_contact_fac) > 0) {
            $error = 'This contact number is already registered (either as Student or Faculty).';
        } else {
            $profile_image = $student['profile_image'];
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/students/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $baseName = preg_replace("/[^a-zA-Z0-9\.\-_]/", "_", basename($_FILES['profile_image']['name']));
                $fileName = time() . '_' . $baseName;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadDir . $fileName)) {
                    if ($profile_image && file_exists($uploadDir . $profile_image)) {
                        unlink($uploadDir . $profile_image);
                    }
                    $profile_image = $fileName;
                }
            }
            $res = mysqli_query($conn, "UPDATE students SET name='$name', email='$email', contact='$contact', course='$course', profile_image=" . ($profile_image ? "'$profile_image'" : "NULL") . " WHERE id=$id");
            if ($res) {
                $success = "Student updated successfully!";
                $student['name'] = $name;
                $student['email'] = $email;
                $student['course'] = $course;
                $student['profile_image'] = $profile_image;
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}

// Handle Password Reset
if (isset($_POST['reset_password'])) {
    $new_pass = $_POST['new_password'];
    if (!empty($new_pass)) {
        $hash = password_hash($new_pass, PASSWORD_BCRYPT);
        mysqli_query($conn, "UPDATE students SET password='$hash', plain_password='$new_pass' WHERE id=$id");
        header("Location: edit_student.php?id=$id&tab=security&msg=pwd_reset");
        exit;
    }
}

// Handle Add Fee
if (isset($_POST['add_fee'])) {
    $fee_type = mysqli_real_escape_string($conn, $_POST['fee_type']);
    $amount = (float)$_POST['amount'];
    if ($amount > 0) {
        $st_course = mysqli_real_escape_string($conn, $student['course']);
        $chk_ft = mysqli_query($conn, "SELECT id FROM fee_types WHERE fee_name='$fee_type' AND course='$st_course' LIMIT 1");
        if (mysqli_num_rows($chk_ft) > 0) {
            $ft_id = mysqli_fetch_assoc($chk_ft)['id'];
        } else {
            mysqli_query($conn, "INSERT INTO fee_types (fee_name, amount, course, semester) VALUES ('$fee_type', $amount, '$st_course', 0)");
            $ft_id = mysqli_insert_id($conn);
        }
        mysqli_query($conn, "INSERT INTO student_fees (student_id, fee_type_id, amount, status) VALUES ($id, $ft_id, $amount, 'Pending')");
        mysqli_query($conn, "DELETE FROM hall_tickets WHERE student_id = $id AND status = 'Eligible'");
        header("Location: edit_student.php?id=$id&tab=fees&msg=fee_added");
        exit;
    }
}

// Handle Update Fee Status
if (isset($_POST['mark_fee_paid'])) {
    $fee_id = (int)$_POST['fee_id'];
    mysqli_query($conn, "UPDATE student_fees SET status = 'Paid' WHERE id = $fee_id AND student_id = $id");
    header("Location: edit_student.php?id=$id&tab=fees&msg=fee_paid");
    exit;
}

// Handle Add Disciplinary Action
if (isset($_POST['add_disc'])) {
    $action_type = mysqli_real_escape_string($conn, $_POST['action_type']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    mysqli_query($conn, "INSERT INTO disciplinary_actions (student_id, action_type, reason, status) VALUES ($id, '$action_type', '$reason', 'Active')");
    mysqli_query($conn, "DELETE FROM hall_tickets WHERE student_id = $id AND status = 'Eligible'");
    header("Location: edit_student.php?id=$id&tab=disciplinary&msg=disc_added");
    exit;
}

// Handle Resolve Disciplinary Action
if (isset($_POST['resolve_disc'])) {
    $disc_id = (int)$_POST['resolve_disc_id'];
    mysqli_query($conn, "UPDATE disciplinary_actions SET status = 'Resolved' WHERE id = $disc_id AND student_id = $id");
    header("Location: edit_student.php?id=$id&tab=disciplinary&msg=disc_resolved" . (isset($_GET['ref']) ? "&ref=" . $_GET['ref'] : ""));
    exit;
}

// Handle Remove Photo
if (isset($_POST['remove_photo'])) {
    $profile_image = $student['profile_image'];
    if ($profile_image) {
        $uploadDir = '../uploads/students/';
        if (file_exists($uploadDir . $profile_image)) {
            unlink($uploadDir . $profile_image);
        }
        mysqli_query($conn, "UPDATE students SET profile_image = NULL WHERE id = $id");
        header("Location: edit_student.php?id=$id&tab=profile&msg=photo_removed");
        exit;
    }
}

if(isset($_GET['msg'])) {
    if($_GET['msg'] == 'pwd_reset') $success = "Password has been reset.";
    if($_GET['msg'] == 'fee_added') $success = "Fee record added.";
    if($_GET['msg'] == 'fee_paid') $success = "Fee marked as Paid.";
    if($_GET['msg'] == 'disc_added') $success = "Disciplinary action recorded.";
    if($_GET['msg'] == 'disc_resolved') $success = "Disciplinary action resolved.";
    if($_GET['msg'] == 'photo_removed') $success = "Profile photo removed.";
}

// Fetch Fees & Disciplinary Actions
$fees_q = mysqli_query($conn, "SELECT sf.*, ft.fee_name as fee_type FROM student_fees sf JOIN fee_types ft ON sf.fee_type_id = ft.id WHERE sf.student_id = $id ORDER BY sf.id DESC");
$disc_q = mysqli_query($conn, "SELECT * FROM disciplinary_actions WHERE student_id = $id ORDER BY id DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student – Nova Crest University</title>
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
        .main-content { flex: 1; padding: 48px 56px; overflow-y: auto; display: flex; flex-direction: column; align-items: center; scrollbar-gutter: stable; overflow-x: hidden; }
        .main-content::-webkit-scrollbar { display: none; }
        
        .top-container { width: 100%; max-width: 900px; }

        /* Header Section */
        .header-section { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .header-info h1 { font-size: 32px; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; display: flex; align-items: center; }
        .header-info p { color: rgba(255,255,255,0.6); font-size: 14px; margin-left: 52px; }

        .back-btn { width: 44px; height: 44px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); font-size: 16px; margin-right: 12px; }
        .back-btn:hover { background: rgba(255,255,255,0.15); transform: translateX(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); border-color: rgba(255,255,255,0.3); color: #fff; }

        /* Tabs Navigation */
        .tabs-nav { display:flex; gap:8px; margin-bottom:24px; background:rgba(255,255,255,0.02); padding:6px; border-radius:20px; border:1px solid rgba(255,255,255,0.1); backdrop-filter:blur(20px); position:relative; }
        .tab-trigger { flex:1; padding:12px; border-radius:14px; border:none; background:transparent; color:rgba(255,255,255,0.5); font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; transition:all 0.3s cubic-bezier(0.4, 0, 0.2, 1); display:flex; align-items:center; justify-content:center; gap:8px; position:relative; z-index:2; }
        .tab-trigger i { font-size:14px; opacity:0.8; }
        .tab-trigger:hover { color:#fff; }
        .tab-trigger.active { color:#fff; }
        
        .tab-indicator { position:absolute; top:6px; bottom:6px; left:6px; border-radius:14px; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.1); box-shadow:inset 0 0 10px rgba(255,255,255,0.02); transition:all 0.4s cubic-bezier(0.23,1,0.32,1); z-index:1; }

        /* Tab Content */
        .tab-content { display:none; animation:fadeIn 0.3s ease forwards; width:100%; }
        .tab-content.active { display:block; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }

        /* Form Card */
        .form-card { background: rgba(255, 255, 255, 0.02); backdrop-filter: blur(40px) saturate(120%); -webkit-backdrop-filter: blur(40px) saturate(120%); border-radius: 20px; padding: 32px; border: 1px solid rgba(255,255,255,0.08); border-top: 1px solid rgba(255,255,255,0.25); border-left: 1px solid rgba(255,255,255,0.15); box-shadow: 0 10px 30px rgba(0,0,0,0.2); position:relative; overflow:hidden; }
        .form-card-title { display:flex; align-items:center; gap:10px; font-size:18px; font-weight:700; color:#fff; margin-bottom:24px; padding-bottom:16px; border-bottom:1px solid rgba(255,255,255,0.1); }
        
        .field { margin-bottom:20px; }
        .field label { display:block; font-size:13px; font-weight:600; color:rgba(255,255,255,0.6); margin-bottom:8px; }
        .input-wrap { position:relative; }
        .input-wrap i:not(.no-abs) { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:rgba(255,255,255,0.4); font-size:14px; pointer-events:none; }
        
        input:not([type="file"]), select, textarea { width:100%; padding:14px 16px 14px 44px; border-radius:14px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.03); color:var(--text-main); font-family:inherit; font-size:14px; outline:none; transition:all 0.25s; }
        textarea { padding-left:16px; min-height:100px; }
        input:focus, select:focus, textarea:focus { border-color:rgba(255,255,255,0.3); background:rgba(255,255,255,0.06); }
        
        .btn-submit { width:100%; padding:14px; border-radius:14px; cursor:pointer; font-family:inherit; font-size:14px; font-weight:600; color:#fff; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); transition:all 0.2s; backdrop-filter: blur(10px);}
        .btn-submit:hover { transform:translateY(-2px); background:rgba(255,255,255,0.15); }
        .btn-submit-purple { background:rgba(129, 140, 248, 0.2); border-color:rgba(129, 140, 248, 0.4); }
        .btn-submit-purple:hover { background:rgba(129, 140, 248, 0.3); }

        /* Premium File Input */
        input[type="file"] { width:100%; padding:10px 12px 10px 44px; border-radius:14px; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.03); color:rgba(255,255,255,0.8); cursor:pointer; }
        input[type="file"]::-webkit-file-upload-button { background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.1); color:#fff; padding:8px 16px; border-radius:8px; margin-right:12px; cursor:pointer; transition:all 0.2s; }
        input[type="file"]::-webkit-file-upload-button:hover { background:rgba(255,255,255,0.15); }
        
        .list-table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { text-align:left; padding:14px; border-bottom:1px solid rgba(255,255,255,0.05); }
        th { font-size:11px; text-transform:uppercase; color:rgba(255,255,255,0.5); letter-spacing:1.5px; font-weight:700; }
        td { font-size:14px; color:rgba(255,255,255,0.9); }
        
        .badge { padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1px; }
        .badge.pending { background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3); }
        .badge.paid { background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3); }
        .badge.active { background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3); }
        .badge.resolved { background:rgba(96,165,250,0.15); color:#60a5fa; border:1px solid rgba(96,165,250,0.3); }

        .msg { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:600; padding:14px 20px; border-radius:16px; margin-bottom:24px; }
        .msg.success { color:#10b981; background:rgba(16,185,129,0.1); border:1px solid rgba(16,185,129,0.2); }
        .msg.error { color:#ef4444; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.2); }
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
                    <?php 
                        $back_url = "view_students.php";
                        if(isset($_GET['ref']) && $_GET['ref'] === 'disciplinary') {
                            $back_url = "../disciplinary/manage.php";
                        }
                    ?>
                    <div class="header-info">
                        <h1 style="display:flex; align-items:center;">
                            <a href="<?= $back_url ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
                            Edit Student Profile
                        </h1>
                        <p style="margin-left:52px;">Manage all aspects of <strong style="color:#fff;"><?= htmlspecialchars($student['name']) ?></strong></p>
                    </div>
                </div>

                <?php if ($success): ?><div class="msg success"><i class="fas fa-circle-check"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="msg error"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

                <!-- Tabbed Navigation -->
                <nav class="tabs-nav" id="mainTabs">
                    <div class="tab-indicator" id="indicator"></div>
                    <button class="tab-trigger <?= $active_tab=='profile'?'active':'' ?>" id="trigger-profile" onclick="switchTab('profile')"><i class="fas fa-user-gear"></i> Profile</button>
                    <button class="tab-trigger <?= $active_tab=='fees'?'active':'' ?>" id="trigger-fees" onclick="switchTab('fees')"><i class="fas fa-wallet"></i> Fees</button>
                    <button class="tab-trigger <?= $active_tab=='disciplinary'?'active':'' ?>" id="trigger-disciplinary" onclick="switchTab('disciplinary')"><i class="fas fa-gavel"></i> Conduct</button>
                    <button class="tab-trigger <?= $active_tab=='security'?'active':'' ?>" id="trigger-security" onclick="switchTab('security')"><i class="fas fa-shield-halved"></i> Security</button>
                </nav>

                <!-- Tab 1: Profile -->
                <div id="profile" class="tab-content <?= $active_tab=='profile'?'active':'' ?>">
                    <div class="form-card">
                        <div class="form-card-title"><i class="fas fa-user-pen" style="color:#fff"></i> General Information</div>
                        <form method="POST" enctype="multipart/form-data">
                            <div style="display:flex; gap:24px; margin-bottom:24px; align-items:center; background:rgba(255,255,255,0.02); padding:20px; border-radius:16px; border:1px solid rgba(255,255,255,0.05);">
                                <div style="position:relative; width:80px; height:80px;">
                                    <img src="<?= !empty($student['profile_image']) ? '../uploads/students/'.htmlspecialchars($student['profile_image']) : 'https://ui-avatars.com/api/?name='.urlencode($student['name']) ?>" style="width:100%; height:100%; border-radius:16px; object-fit:cover; border:1px solid rgba(255,255,255,0.2);">
                                    <?php if(!empty($student['profile_image'])): ?>
                                    <button type="submit" name="remove_photo" onclick="return confirm('Remove profile photo?')" style="position:absolute; -webkit-appearance:none; top:-8px; right:-8px; width:28px; height:28px; border-radius:50%; background:#ef4444; border:2px solid #0d0f12; color:#fff; font-size:12px; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:10;"><i class="fas fa-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                                <div style="flex:1;">
                                    <label style="display:block; font-size:13px; font-weight:600; color:rgba(255,255,255,0.6); margin-bottom:8px;">Update Avatar</label>
                                    <div class="input-wrap"><i class="fas fa-camera"></i><input type="file" name="profile_image" accept="image/*"></div>
                                </div>
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                                <div class="field"><label>Student Name</label><div class="input-wrap"><i class="fas fa-user"></i><input type="text" name="name" value="<?= htmlspecialchars($student['name']) ?>" required></div></div>
                                <div class="field"><label>Email Address</label><div class="input-wrap"><i class="fas fa-envelope"></i><input type="email" name="email" value="<?= htmlspecialchars($student['email']) ?>" required></div></div>
                            </div>
                            <div class="field"><label>Contact Number (10 Digits)</label><div class="input-wrap"><i class="fas fa-phone"></i><input type="text" name="contact" value="<?= htmlspecialchars($student['contact'] ?? '') ?>" required oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)"></div></div>
                            <div class="field" style="margin-bottom:28px;"><label>Enrolled Course</label><div class="input-wrap"><i class="fas fa-graduation-cap"></i>
                                <select name="course" required>
                                    <?php $cRes = mysqli_query($conn, "SELECT course_name FROM courses ORDER BY id ASC");
                                          while($cRow = mysqli_fetch_assoc($cRes)): ?>
                                    <option value="<?= htmlspecialchars($cRow['course_name']) ?>" <?= $student['course']==$cRow['course_name']?'selected':'' ?>><?= htmlspecialchars($cRow['course_name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div></div>
                            <button type="submit" name="submit_profile" class="btn-submit btn-submit-purple">Update Profile Info</button>
                        </form>
                    </div>
                </div>

                <!-- Tab 2: Fees -->
                <div id="fees" class="tab-content <?= $active_tab=='fees'?'active':'' ?>">
                    <div class="form-card">
                        <div class="form-card-title"><i class="fas fa-coins" style="color:#fff"></i> Fee Management</div>
                        <form method="POST" style="display:flex; gap:16px; margin-bottom:24px;">
                            <div class="input-wrap" style="flex:1.5;"><i class="fas fa-tag"></i>
                                <select name="fee_type" required>
                                    <option value="College">College Fee</option>
                                    <option value="Exam">Exam Fee</option>
                                </select>
                            </div>
                            <div class="input-wrap" style="flex:1;"><i class="fas fa-indian-rupee-sign"></i><input type="number" step="0.01" name="amount" placeholder="Amount" required></div>
                            <button type="submit" name="add_fee" style="padding:0 24px; border-radius:14px; border:none; background:rgba(255,255,255,0.1); color:#fff; font-weight:700; cursor:pointer; border:1px solid rgba(255,255,255,0.2); transition:all 0.2s;"><i class="fas fa-plus"></i></button>
                        </form>
                        <table class="list-table">
                            <thead><tr><th>Type</th><th>Amount</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
                            <tbody>
                                <?php while($f = mysqli_fetch_assoc($fees_q)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($f['fee_type']) ?></td>
                                    <td>₹<?= number_format($f['amount'],2) ?></td>
                                    <td><span class="badge <?= strtolower($f['status']) ?>"><?= $f['status'] ?></span></td>
                                    <td style="text-align:right;">
                                        <?php if($f['status']=='Pending'): ?>
                                        <form method="POST"><input type="hidden" name="fee_id" value="<?= $f['id'] ?>"><button type="submit" name="mark_fee_paid" style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.3); color:#10b981; cursor:pointer; padding:6px 12px; border-radius:8px; font-weight:600; font-family:'Inter'; transition:all 0.2s;"><i class="fas fa-check"></i> Mark Paid</button></form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 3: Disciplinary -->
                <div id="disciplinary" class="tab-content <?= $active_tab=='disciplinary'?'active':'' ?>">
                    <div class="form-card">
                        <div class="form-card-title"><i class="fas fa-scale-balanced" style="color:#fff"></i> Conduct Log</div>
                        <form method="POST" style="margin-bottom:32px;">
                            <div style="display:flex; gap:16px; margin-bottom:16px;">
                                <div class="input-wrap" style="flex:1;"><i class="fas fa-triangle-exclamation"></i>
                                    <select name="action_type" required>
                                        <option value="Warning">Warning</option>
                                        <option value="Suspension">Suspension</option>
                                        <option value="Termination">Termination</option>
                                    </select>
                                </div>
                                <button type="submit" name="add_disc" class="btn-submit" style="flex:0.4; margin:0; background:rgba(239,68,68,0.2); border-color:rgba(239,68,68,0.4);">Add Action</button>
                            </div>
                            <textarea name="reason" placeholder="Details of the incident..." required></textarea>
                        </form>
                        <table class="list-table">
                            <thead><tr><th>Action</th><th>Reason</th><th>Status</th><th style="text-align:right;">Resolution</th></tr></thead>
                            <tbody>
                                <?php while($d = mysqli_fetch_assoc($disc_q)): ?>
                                <tr>
                                    <td><strong><?= $d['action_type'] ?></strong></td>
                                    <td style="max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($d['reason']) ?></td>
                                    <td><span class="badge <?= strtolower($d['status']) ?>"><?= $d['status'] ?></span></td>
                                    <td style="text-align:right;">
                                        <?php if($d['status']=='Active'): ?>
                                        <form method="POST"><input type="hidden" name="resolve_disc_id" value="<?= $d['id'] ?>"><button type="submit" name="resolve_disc" style="background:rgba(96,165,250,0.15); border:1px solid rgba(96,165,250,0.3); color:#60a5fa; cursor:pointer; padding:6px 12px; border-radius:8px; font-weight:600; font-family:'Inter'; transition:all 0.2s;"><i class="fas fa-handshake-angle"></i> Resolve</button></form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 4: Security -->
                <div id="security" class="tab-content <?= $active_tab=='security'?'active':'' ?>">
                    <div class="form-card" style="max-width:500px; margin:0 auto;">
                        <div class="form-card-title"><i class="fas fa-key" style="color:#fff"></i> Password Manager</div>
                        <form method="POST">
                            <div class="field"><label>Specify New Password</label><div class="input-wrap"><i class="fas fa-lock"></i><input type="password" name="new_password" placeholder="••••••••" required></div></div>
                            <button type="submit" name="reset_password" class="btn-submit">Update Security Credentials</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

<script>
function switchTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelectorAll('.tab-trigger').forEach(t => t.classList.remove('active'));
    
    document.getElementById(tabId).classList.add('active');
    const trigger = document.getElementById(`trigger-${tabId}`);
    trigger.classList.add('active');
    
    // Reposition indicator
    const indicator = document.getElementById('indicator');
    indicator.style.width = trigger.offsetWidth + 'px';
    indicator.style.left = trigger.offsetLeft + 'px';
    
    window.history.replaceState({}, '', `?id=<?= $id ?>&tab=${tabId}`);
}

window.addEventListener('load', () => {
    switchTab('<?= $active_tab ?>');
});
</script>
</body>
</html>


