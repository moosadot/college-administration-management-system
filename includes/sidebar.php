<?php
// Unified Sidebar for Nova Crest University
// Requires $relPath to be set before including (e.g., $relPath = "../" or "")

if (!isset($_SESSION['admin']) && !isset($_SESSION['faculty']) && !isset($_SESSION['student_id'])) { header("Location: {$relPath}index.php"); exit; }


$isAdmin = isset($_SESSION['admin']);
$isFaculty = isset($_SESSION['faculty']);
$isStudent = isset($_SESSION['student_id']);
$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));

// 1. Determine the Role Mode
$isStudentPortal = ($currentDir === 'portal');

if ($isAdmin && !$isStudentPortal) {
    $mode = 'admin';
} elseif ($isFaculty && !$isStudentPortal) {
    $mode = 'faculty';
} else {
    $mode = 'student';
}

// 2. Set Portal Metadata based on Mode
if ($mode === 'admin') {
    $dashLink = $relPath . "dashboard.php";
    $portalName = "Administrative Portal";
} elseif ($mode === 'faculty') {
    $dashLink = $relPath . "faculty/dashboard.php";
    $portalName = "Faculty Portal";
} else {
    $dashLink = $relPath . "portal/index.php";
    $portalName = "Student Portal";
}

// Active page detection helper
function isActive($page, $dir = null) {
    global $currentFile, $currentDir;
    if ($dir) {
        return ($currentDir === $dir && $currentFile === $page) ? 'active' : '';
    }
    return ($currentFile === $page) ? 'active' : '';
}
?>
<style>
    :root {
        --sidebar-w: 260px;
        --glass-bg: rgba(255, 255, 255, 0.02);
        --glass-border: rgba(255, 255, 255, 0.08);
        --text-main: #ffffff;
        --text-muted: rgba(255, 255, 255, 0.65);
        --accent: #a78bfa;
    }

    /* Global Dropdown Styling Fix */
    select {
        color-scheme: dark;
    }
    select option {
        background-color: #1a1c23 !important;
        color: #ffffff !important;
    }

    .sidebar {
        width: var(--sidebar-w);
        height: 100vh;
        flex-shrink: 0;
        background: rgba(10, 12, 16, 0.2);
        backdrop-filter: blur(40px) saturate(1.5);
        -webkit-backdrop-filter: blur(40px) saturate(1.5);
        border-right: 1px solid var(--glass-border);
        padding: 32px 20px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        overflow-y: auto;
        z-index: 100;
        position: relative;
    }

    /* Sidebar Scrollbar */
    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-track { background: transparent; }
    .sidebar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }

    .sidebar-brand {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 16px;
        padding-bottom: 32px;
        border-bottom: 1px solid var(--glass-border);
        margin-bottom: 24px;
    }

    .brand-icon {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        padding: 4px;
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        transition: 0.4s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .brand-icon:hover { transform: scale(1.05) rotate(5deg); border-color: var(--accent); }

    .brand-icon img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }

    .brand-text strong {
        display: block;
        font-size: 16px;
        font-weight: 800;
        color: #fff;
        letter-spacing: -0.5px;
        margin-bottom: 4px;
    }

    .brand-text span {
        font-size: 11px;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
        background: rgba(255,255,255,0.05);
        padding: 3px 10px;
        border-radius: 50px;
    }

    .nav-label {
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: rgba(255, 255, 255, 0.3);
        padding: 20px 12px 8px;
    }

    .nav-link {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 16px;
        border-radius: 14px;
        color: var(--text-muted);
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: 0.2s ease;
        border: 1px solid transparent;
    }

    .nav-link i {
        width: 20px;
        text-align: center;
        font-size: 16px;
        transition: 0.2s;
    }

    .nav-link:hover {
        background: rgba(255, 255, 255, 0.05);
        color: #fff;
        transform: translateX(4px);
    }

    .nav-link.active {
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        font-weight: 700;
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    
    .nav-link.active i { color: var(--accent); transform: scale(1.1); }

    .sidebar-footer {
        margin-top: auto;
        padding-top: 20px;
        border-top: 1px solid var(--glass-border);
    }

    .nav-link.logout { color: #f87171; }
    .nav-link.logout:hover { background: rgba(248, 113, 113, 0.1); }
</style>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <?php $logoVer = file_exists($relPath.'assets/branding/logo.png') ? filemtime($relPath.'assets/branding/logo.png') : '1'; ?>
            <img src="<?= $relPath ?>assets/branding/logo.png?v=<?= $logoVer ?>" alt="Nova Crest Logo">
        </div>
        <div class="brand-text"><strong>Nova Crest University</strong><span><?= $portalName ?></span></div>
    </div>
    
    <span class="nav-label">Main</span>
    <a href="<?= $dashLink ?>" class="nav-link <?=isActive('dashboard.php') || isActive('dashboard.php', 'faculty') ? 'active' : ''?>">
        <i class="fas fa-house"></i> Dashboard
    </a>

    <?php if ($mode === 'admin'): ?>
        <!-- Administrative Navigation -->
        <a href="<?= $relPath ?>students/view_students.php" class="nav-link <?=isActive('view_students.php', 'students') ? 'active' : ''?>">
            <i class="fas fa-user-graduate"></i> Students
        </a>
        <a href="<?= $relPath ?>faculty/view_faculty.php" class="nav-link <?=isActive('view_faculty.php', 'faculty') || isActive('profile.php', 'faculty') ? 'active' : ''?>">
            <i class="fas fa-user-tie"></i> Faculty
        </a>
        <a href="<?= $relPath ?>hall_tickets/manage_tickets.php" class="nav-link <?=isActive('manage_tickets.php', 'hall_tickets') ? 'active' : ''?>">
            <i class="fas fa-ticket"></i> Hall Tickets
        </a>
        <a href="<?= $relPath ?>fees/manage_fees.php" class="nav-link <?=isActive('manage_fees.php', 'fees') ? 'active' : ''?>">
            <i class="fas fa-hand-holding-dollar"></i> Fees
        </a>
        <a href="<?= $relPath ?>attendance/attendance.php" class="nav-link <?=isActive('attendance.php', 'attendance') ? 'active' : ''?>">
            <i class="fas fa-calendar-check"></i> Attendance
        </a>
        <a href="<?= $relPath ?>projects/view_projects.php" class="nav-link <?=isActive('view_projects.php', 'projects') ? 'active' : ''?>">
            <i class="fas fa-diagram-project"></i> Projects
        </a>
        <a href="<?= $relPath ?>exams/view_exams.php" class="nav-link <?=isActive('view_exams.php', 'exams') ? 'active' : ''?>">
            <i class="fas fa-file-pen"></i> Exams
        </a>
        <a href="<?= $relPath ?>academics/marks.php" class="nav-link <?=isActive('marks.php', 'academics') ? 'active' : ''?>">
            <i class="fas fa-graduation-cap"></i> Academics
        </a>
        <a href="<?= $relPath ?>timetable/timetable.php" class="nav-link <?=isActive('timetable.php', 'timetable') ? 'active' : ''?>">
            <i class="fas fa-calendar-alt"></i> Timetable
        </a>
        <a href="<?= $relPath ?>disciplinary/manage.php" class="nav-link <?=isActive('manage.php', 'disciplinary') ? 'active' : ''?>">
            <i class="fas fa-gavel"></i> Disciplinary
        </a>
        <span class="nav-label">Quick Actions</span>
        <a href="<?= $relPath ?>students/add_student.php" class="nav-link <?=isActive('add_student.php', 'students') ? 'active' : ''?>">
            <i class="fas fa-user-plus"></i> Add Student
        </a>
        <a href="<?= $relPath ?>faculty/add_faculty.php" class="nav-link <?=isActive('add_faculty.php', 'faculty') ? 'active' : ''?>">
            <i class="fas fa-user-tie"></i> Add Faculty
        </a>
        <a href="<?= $relPath ?>projects/add_project.php" class="nav-link <?=isActive('add_project.php', 'projects') ? 'active' : ''?>">
            <i class="fas fa-circle-plus"></i> Add Project
        </a>

    <?php elseif ($mode === 'faculty'): ?>
        <!-- Faculty Navigation -->
        <a href="<?= $relPath ?>attendance/attendance.php" class="nav-link <?=isActive('attendance.php', 'attendance') ? 'active' : ''?>">
            <i class="fas fa-calendar-check"></i> Attendance
        </a>
        <a href="<?= $relPath ?>projects/view_projects.php" class="nav-link <?=isActive('view_projects.php', 'projects') ? 'active' : ''?>">
            <i class="fas fa-diagram-project"></i> Projects
        </a>
        <a href="<?= $relPath ?>exams/view_exams.php" class="nav-link <?=isActive('view_exams.php', 'exams') ? 'active' : ''?>">
            <i class="fas fa-file-pen"></i> Exams
        </a>
        <a href="<?= $relPath ?>academics/marks.php" class="nav-link <?=isActive('marks.php', 'academics') ? 'active' : ''?>">
            <i class="fas fa-graduation-cap"></i> Academics
        </a>
        <a href="<?= $relPath ?>timetable/timetable.php" class="nav-link <?=isActive('timetable.php', 'timetable') ? 'active' : ''?>">
            <i class="fas fa-calendar-alt"></i> Timetable
        </a>
        <span class="nav-label">Management</span>
        <a href="<?= $relPath ?>projects/add_project.php" class="nav-link <?=isActive('add_project.php', 'projects') ? 'active' : ''?>">
            <i class="fas fa-circle-plus"></i> Add Project
        </a>


    <?php else: ?>
        <!-- Student Navigation -->
        <a href="<?= $relPath ?>exams/view_exams.php" class="nav-link <?=isActive('view_exams.php', 'exams') || isActive('exam_hall.php', 'exams') || isActive('exam_hall_3d.php', 'exams') ? 'active' : ''?>">
            <i class="fas fa-file-pen"></i> Exams
        </a>
        <a href="<?= $relPath ?>academics/marks.php" class="nav-link <?=isActive('marks.php', 'academics') ? 'active' : ''?>">
            <i class="fas fa-graduation-cap"></i> Academics
        </a>
        <a href="<?= $relPath ?>projects/view_projects.php" class="nav-link <?=isActive('view_projects.php', 'projects') ? 'active' : ''?>">
            <i class="fas fa-folder-open"></i> Projects
        </a>
        <a href="<?= $relPath ?>hall_tickets/manage_tickets.php" class="nav-link <?=isActive('manage_tickets.php', 'hall_tickets') ? 'active' : ''?>">
            <i class="fas fa-ticket"></i> Hall Ticket
        </a>
        <a href="<?= $relPath ?>timetable/timetable.php" class="nav-link <?=isActive('timetable.php', 'timetable') ? 'active' : ''?>">
            <i class="fas fa-calendar-days"></i> Timetable
        </a>
    <?php endif; ?>

    <div class="sidebar-footer">
        <a href="<?= $relPath ?>logout.php" class="nav-link logout">
            <i class="fas fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>
