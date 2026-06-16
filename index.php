<?php
ob_start();
session_start();

if (isset($_SESSION['admin'])) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_SESSION['faculty'])) {
    header("Location: faculty/dashboard.php");
    exit;
}

if (isset($_SESSION['student_id'])) {
    header("Location: portal/index.php");
    exit;
}

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = false;
    if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        $isAjax = true;
    }
    if(isset($_POST['ajax'])) {
        $isAjax = true;
    }

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $error = '';
    $redirect = '';

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // ADMIN
        if ($username === 'admin' && $password === 'admin123') {
            $_SESSION['admin'] = $username;
            $redirect = 'dashboard.php';
        } else {
            // FACULTY
            $stmt = mysqli_prepare($conn, "SELECT id, name, password, department FROM faculty WHERE email = ?");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            
            if ($fUser = mysqli_fetch_assoc($res)) {
                if (password_verify($password, $fUser['password'])) {
                    $_SESSION['faculty'] = $fUser['id'];
                    $_SESSION['faculty_name'] = $fUser['name'];
                    $_SESSION['faculty_dept'] = $fUser['department'];
                    
                    if (empty($_SESSION['active_course'])) {
                        $_SESSION['active_course'] = $fUser['department'];
                    }
                    $redirect = 'faculty/dashboard.php';
                }
            }
            
            if (!$redirect) {
                // STUDENT
                $stmt = mysqli_prepare($conn, "SELECT id, name, password, student_id, course FROM students WHERE student_id = ? OR email = ?");
                mysqli_stmt_bind_param($stmt, "ss", $username, $username);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                
                if ($sUser = mysqli_fetch_assoc($res)) {
                    if (password_verify($password, $sUser['password'])) {
                        $_SESSION['student_id']     = $sUser['id'];
                        $_SESSION['student_name']   = $sUser['name'];
                        $_SESSION['student_code']   = $sUser['student_id'];
                        $_SESSION['student_course'] = $sUser['course'];
                        
                        mysqli_query($conn, "UPDATE students SET last_login = NOW() WHERE id = ".$sUser['id']);
                        $redirect = 'portal/index.php';
                    }
                }
            }
        }

        if (!$redirect) {
            $error = 'Invalid credentials. Please verify your details.';
        }
    }
    
    if ($isAjax) {
        header('Content-Type: application/json');
        if ($error) {
            echo json_encode(['success' => false, 'error' => $error]);
        } else {
            echo json_encode(['success' => true, 'redirect' => $redirect]);
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nova Crest University</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --base-scale: 1; /* Automatically calculated by Javascript dynamically */
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #040914; 
    font-family: 'Inter', sans-serif;
    overflow: hidden;
    height: 100vh;
    color: white;
}

/* BACKGROUND GRIDS */
.grid {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
    background-size: 40px 40px;
    opacity: 0.6;
    z-index: 0;
}

.sub-grid {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(rgba(255,255,255,0.015) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.015) 1px, transparent 1px);
    background-size: 10px 10px;
    opacity: 0.5;
    z-index: 0;
}

.vignette {
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at center, transparent 10%, rgba(0,0,0,0.85) 90%);
    z-index: 10;
    pointer-events: none;
}

/* SCENE & ANIMATIONS */
.universe {
    position: absolute;
    left: 50%;
    top: 50%;
    width: 2400px;
    height: 1450px;
    transform-origin: 1200px 725px;
    transform: translate(-50%, -50%) scale(var(--base-scale));
    transition: transform 2.8s cubic-bezier(0.25, 1, 0.35, 1), opacity 3s;
    z-index: 5;
}

/* Zoom towards gate */
.universe.zoom-gate {
    transform: translate(-50%, -60%) scale(calc(var(--base-scale) * 1.8));
}

/* Final cinematic zoom through the gate */
.universe.zoom-through {
    transform: translate(-50%, -20%) scale(calc(var(--base-scale) * 6.5));
    opacity: 0;
    filter: blur(8px);
    transition: transform 3.5s cubic-bezier(0.7, 0, 0.3, 1), opacity 2.5s ease-in 1s, filter 3s;
}

.blueprint {
    width: 100%;
    height: 100%;
    opacity: 0.85;
}

/* GATE & LIGHT */
.gateArea {
    position: absolute;
    left: 1200px;
    top: 875px; 
    transform: translate(-50%, -50%);
    width: 330px;
    height: 210px;
    perspective: 2000px;
    z-index: 50;
}

.gateLight {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    width: 800px;
    height: 800px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,255,255,1) 0%, rgba(200,225,255,0.4) 30%, transparent 70%);
    filter: blur(50px);
    opacity: 0;
    transition: opacity 2.5s cubic-bezier(0.25, 1, 0.35, 1);
    pointer-events: none;
}

.gateDoor {
    position: absolute;
    width: 50%;
    height: 100%;
    border: 1.5px solid rgba(255,255,255,0.7);
    background: rgba(255,255,255,0.02);
    backdrop-filter: blur(2px);
    transition: transform 3s cubic-bezier(0.65, 0, 0.15, 1);
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
}

.gateDoor::before {
    content: '';
    position: absolute;
    inset: 0;
    background: repeating-linear-gradient(90deg, transparent, transparent 15px, rgba(255,255,255,0.4) 15px, rgba(255,255,255,0.4) 17px);
}

.leftDoor {
    left: 0;
    transform-origin: left center;
    border-right: 1px solid rgba(255,255,255,0.8);
}

.rightDoor {
    right: 0;
    transform-origin: right center;
    border-left: 1px solid rgba(255,255,255,0.8);
}

.openGate .leftDoor {
    transform: rotateY(-115deg);
}

.openGate .rightDoor {
    transform: rotateY(115deg);
}

.openGate .gateLight {
    opacity: 1;
}

/* LOCK PROMPT INSIDE UNIVERSE */
.lockWrap {
    position: absolute;
    left: 1200px;
    top: 915px; 
    transform: translate(-50%, -50%);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    z-index: 100;
    transition: all 0.8s cubic-bezier(0.25, 1, 0.35, 1);
}

.lockWrap.hide {
    opacity: 0;
    pointer-events: none;
    transform: translate(-50%, -50%) scale(0.85);
}

.lockBtn {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(255,255,255,0.03);
    backdrop-filter: blur(20px);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 
        0 0 40px rgba(255,255,255,0.1),
        inset 0 0 20px rgba(255,255,255,0.05);
    animation: lockPulse 3.5s infinite;
    transition: transform 0.3s, background 0.3s;
}

.lockBtn svg {
    width: 30px;
    height: 30px;
    fill: rgba(255,255,255,0.9);
}

.lockBtn:hover {
    background: rgba(255,255,255,0.08);
    transform: scale(1.05);
}

@keyframes lockPulse {
    0%, 100% { box-shadow: 0 0 40px rgba(255,255,255,0.1); transform: scale(1); }
    50% { box-shadow: 0 0 70px rgba(255,255,255,0.25); transform: scale(1.03); }
}

.lockText {
    font-size: 13px;
    letter-spacing: 5px;
    text-transform: uppercase;
    font-weight: 600;
    color: rgba(255,255,255,0.8);
    text-shadow: 0 0 10px rgba(255,255,255,0.3);
}

/* PREMIUM LOGIN PANEL */
.loginPanel {
    position: absolute;
    left: 50%;
    top: 53%;
    transform: translate(-50%, -40%);
    width: 440px;
    padding: 45px;
    border-radius: 24px;
    background: linear-gradient(135deg, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0.02) 100%);
    backdrop-filter: blur(40px);
    -webkit-backdrop-filter: blur(40px);
    border: 1px solid rgba(255,255,255,0.12);
    box-shadow: 
        0 40px 100px rgba(0,0,0,0.8),
        inset 0 1px 0 rgba(255,255,255,0.2);
    opacity: 0;
    pointer-events: none;
    transition: all 1s cubic-bezier(0.25, 1, 0.35, 1);
    z-index: 200;
}

.loginPanel.show {
    opacity: 1;
    pointer-events: auto;
    transform: translate(-50%, -50%);
}

.loginPanel.hide-success {
    opacity: 0;
    pointer-events: none;
    transform: translate(-50%, -40%) scale(0.95);
    transition: all 0.8s cubic-bezier(0.25, 1, 0.35, 1);
}

.title {
    text-align: center;
    margin-bottom: 35px;
}

.title h1 {
    font-family: 'Cinzel', serif;
    font-size: 34px;
    font-weight: 700;
    letter-spacing: 2px;
    text-shadow: 0 0 20px rgba(255,255,255,0.3);
}

.title p {
    margin-top: 8px;
    font-size: 11px;
    letter-spacing: 5px;
    opacity: 0.6;
    font-weight: 500;
}
.close-panel {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(255,255,255,0.05);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
    color: rgba(255,255,255,0.5);
    z-index: 10;
}
.close-panel:hover {
    background: rgba(255,255,255,0.15);
    color: white;
    transform: rotate(90deg);
}

.caps-warning {
    background: rgba(234, 179, 8, 0.1);
    color: #eab308;
    border: 1px solid rgba(234, 179, 8, 0.3);
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 20px;
    display: none;
    align-items: center;
    gap: 8px;
    text-align: center;
    justify-content: center;
}

.toggle-pw {
    position: absolute;
    right: 16px;
    bottom: 16px;
    color: rgba(255,255,255,0.4);
    cursor: pointer;
    font-size: 14px;
    transition: 0.2s;
    z-index: 5;
}
.toggle-pw:hover { color: #fff; }

.loginPanel.hide-manual {
    opacity: 0;
    pointer-events: none;
    transform: translate(-50%, -60%) scale(0.9);
    transition: all 0.6s cubic-bezier(0.25, 1, 0.35, 1);
}

.error-msg {
    display: none;
    padding: 12px 16px;
    border-radius: 12px;
    background: rgba(255, 60, 60, 0.1);
    border: 1px solid rgba(255, 60, 60, 0.3);
    color: #ffb3b3;
    margin-bottom: 25px;
    font-size: 13px;
    text-align: center;
    font-weight: 500;
}

.field {
    margin-bottom: 22px;
}

.field label {
    display: block;
    margin-bottom: 8px;
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    opacity: 0.6;
    font-weight: 600;
    padding-left: 4px;
}

.field input {
    width: 100%;
    padding: 16px;
    background: rgba(0,0,0,0.2);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 16px;
    outline: none;
    color: white;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    transition: all 0.3s;
    box-shadow: inset 0 2px 10px rgba(0,0,0,0.2);
}

.field input:focus {
    background: rgba(255,255,255,0.05);
    border-color: rgba(255,255,255,0.3);
    box-shadow: 0 0 15px rgba(255,255,255,0.05), inset 0 2px 10px rgba(0,0,0,0.2);
}

.field input::placeholder {
    color: rgba(255,255,255,0.3);
}

.loginBtn {
    width: 100%;
    padding: 16px;
    border: none;
    border-radius: 16px;
    background: white;
    color: black;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 1px;
    margin-top: 10px;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
}

.loginBtn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(255,255,255,0.2);
}

.loginBtn:active {
    transform: translateY(0);
}

/* Spinner */
.spinner {
    display: none;
    width: 16px;
    height: 16px;
    border: 2px solid rgba(0,0,0,0.2);
    border-top: 2px solid black;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    100% { transform: rotate(360deg); }
}

.loginBtn.loading .spinner { display: block; }
.loginBtn.loading .btn-text { opacity: 0.7; }
.loginBtn.loading { pointer-events: none; }

.footer {
    margin-top: 30px;
    text-align: center;
    font-size: 11px;
    opacity: 0.4;
    letter-spacing: 1px;
}

/* SUCCESS ACCESS TEXT */
.access {
    position: absolute;
    left: 50%;
    top: 75%;
    transform: translateX(-50%);
    font-size: 14px;
    letter-spacing: 12px;
    font-weight: 600;
    text-shadow: 0 0 20px rgba(255,255,255,0.8);
    opacity: 0;
    transition: opacity 1.5s ease 0.5s;
    z-index: 500;
}

.openGate .access {
    opacity: 1;
}

@media(max-width: 768px) {
    .universe {
        --base-scale: calc(min(98vw / 2400, 98vh / 1450));
    }
    .loginPanel { width: 90%; padding: 35px 25px; }
    .title h1 { font-size: 28px; }
}
</style>
</head>
<body>

<div class="sub-grid"></div>
<div class="grid"></div>
<div class="vignette"></div>

<!-- SCENE / BLUEPRINT WIREFRAME -->
<div class="universe" id="universe">
    <svg class="blueprint" viewBox="0 -250 2400 1450" fill="none" preserveAspectRatio="xMidYMid meet" style="overflow: visible;">
        <!-- DEFS for Reusable Architecture Blocks -->
        <defs>
            <g id="col">
                <rect x="-15" y="700" width="60" height="20" stroke="rgba(255,255,255,0.7)" stroke-width="1.5" fill="#040914"/>
                <rect x="-5" y="720" width="40" height="10" stroke="rgba(255,255,255,0.4)" stroke-width="1" fill="#040914"/>
                <rect x="0" y="200" width="30" height="500" stroke="rgba(255,255,255,0.6)" stroke-width="1.5" fill="#040914"/>
                <line x1="5" y1="200" x2="5" y2="700" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
                <line x1="10" y1="200" x2="10" y2="700" stroke="rgba(255,255,255,0.3)" stroke-width="1"/>
                <line x1="15" y1="200" x2="15" y2="700" stroke="rgba(255,255,255,0.3)" stroke-width="1"/>
                <line x1="20" y1="200" x2="20" y2="700" stroke="rgba(255,255,255,0.3)" stroke-width="1"/>
                <line x1="25" y1="200" x2="25" y2="700" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
                <rect x="-10" y="180" width="50" height="20" stroke="rgba(255,255,255,0.7)" stroke-width="1.5" fill="#040914"/>
                <rect x="-15" y="165" width="60" height="15" stroke="rgba(255,255,255,0.5)" stroke-width="1" fill="#040914"/>
                <circle cx="15" cy="190" r="4" stroke="rgba(255,255,255,0.3)" stroke-width="0.5"/>
            </g>

            <g id="window">
                <rect x="0" y="0" width="40" height="80" stroke="rgba(255,255,255,0.4)" stroke-width="1" fill="#040914"/>
                <line x1="20" y1="0" x2="20" y2="80" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
                <line x1="0" y1="20" x2="40" y2="20" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
                <line x1="0" y1="40" x2="40" y2="40" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
                <line x1="0" y1="60" x2="40" y2="60" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
                <path d="M 0 0 Q 20 -20 40 0" stroke="rgba(255,255,255,0.4)" stroke-width="1" fill="#040914"/>
            </g>
        </defs>

        <!-- BACKGROUND HORIZONTAL LINES & STEPS (Bottom) -->
        <rect x="-1000" y="730" width="4400" height="8" stroke="rgba(255,255,255,0.3)" stroke-width="1.5" fill="#040914"/>
        <rect x="-1000" y="738" width="4400" height="12" stroke="rgba(255,255,255,0.4)" stroke-width="1.5" fill="#040914"/>
        <rect x="-1000" y="750" width="4400" height="16" stroke="rgba(255,255,255,0.5)" stroke-width="1.5" fill="#040914"/>
        <rect x="-1000" y="766" width="4400" height="20" stroke="rgba(255,255,255,0.6)" stroke-width="1.5" fill="#040914"/>
        <line x1="-1000" y1="786" x2="3400" y2="786" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
        <line x1="-1000" y1="800" x2="3400" y2="800" stroke="rgba(255,255,255,0.1)" stroke-width="1"/>

        <!-- MAIN ARCHITRAVE / ENTABLATURE -->
        <rect x="-1000" y="145" width="4400" height="20" stroke="rgba(255,255,255,0.6)" stroke-width="1.5" fill="#040914"/>
        <rect x="-1000" y="130" width="4400" height="15" stroke="rgba(255,255,255,0.4)" stroke-width="1" fill="#040914"/>
        <rect x="-1000" y="80" width="4400" height="50" stroke="rgba(255,255,255,0.5)" stroke-width="1.5" fill="#040914"/>
        
        <!-- Left Wing Dentils -->
        <g stroke="rgba(255,255,255,0.4)" stroke-width="1" fill="none">
            <?php for($i=-1000; $i<680; $i+=20): ?>
                <rect x="<?= $i ?>" y="115" width="10" height="15"/>
            <?php endfor; ?>
        </g>
        <!-- Right Wing Dentils -->
        <g stroke="rgba(255,255,255,0.4)" stroke-width="1" fill="none">
            <?php for($i=1720; $i<3400; $i+=20): ?>
                <rect x="<?= $i ?>" y="115" width="10" height="15"/>
            <?php endfor; ?>
        </g>
        <rect x="-1000" y="65" width="4400" height="15" stroke="rgba(255,255,255,0.7)" stroke-width="1.5" fill="#040914"/>
        <line x1="-1000" y1="60" x2="3400" y2="60" stroke="rgba(255,255,255,0.3)" stroke-width="1"/>

        <!-- BACK WALL -->
        <rect x="-1000" y="145" width="1700" height="585" fill="#040914" stroke="none"/>
        <rect x="1700" y="145" width="1700" height="585" fill="#040914" stroke="none"/>
        
        <?php 
        for($wx = -940; $wx <= 500; $wx += 120): ?>
            <use href="#window" x="<?= $wx ?>" y="300" />
            <use href="#window" x="<?= $wx ?>" y="500" />
        <?php endfor; ?>
        
        <?php 
        for($wx = 1860; $wx <= 3300; $wx += 120): ?>
            <use href="#window" x="<?= $wx ?>" y="300" />
            <use href="#window" x="<?= $wx ?>" y="500" />
        <?php endfor; ?>

        <!-- LEFT WING COLUMNS -->
        <g opacity="0.9">
            <?php 
            for($cx = -980; $cx <= 580; $cx += 120): ?>
                <use href="#col" x="<?= $cx ?>" y="0" />
            <?php endfor; ?>
        </g>

        <!-- RIGHT WING COLUMNS -->
        <g opacity="0.9">
            <?php 
            for($cx = 1820; $cx <= 3380; $cx += 120): ?>
                <use href="#col" x="<?= $cx ?>" y="0" />
            <?php endfor; ?>
        </g>

        <!-- CENTER GRAND ENTRANCE PAVILION -->
        <g id="center-block">
            <!-- SOLID DARK FILL #040914 PREVENTS BACKGROUND BLEED -->
            <polygon points="660,65 1200,-190 1740,65" stroke="rgba(255,255,255,0.8)" stroke-width="2" fill="#040914"/>
            <polygon points="695,60 1200,-170 1705,60" stroke="rgba(255,255,255,0.5)" stroke-width="1"/>
            
            <circle cx="1200" cy="0" r="15" stroke="rgba(255,255,255,0.4)" stroke-width="1.5"/>
            <circle cx="1200" cy="0" r="25" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>

            <!-- SOLID DARK FILL #040914 -->
            <rect x="700" y="65" width="1000" height="665" stroke="rgba(255,255,255,0.9)" stroke-width="2" fill="#040914"/>
            <rect x="720" y="85" width="960" height="645" stroke="rgba(255,255,255,0.3)" stroke-width="1.5" fill="none"/>

            <rect x="960" y="110" width="480" height="80" stroke="rgba(255,255,255,0.5)" stroke-width="1.5" fill="#040914"/>
            <text x="1200" y="155" fill="rgba(255,255,255,0.9)" font-size="38" font-weight="700" font-family="'Cinzel', serif" text-anchor="middle" letter-spacing="10">
                NOVA CREST
            </text>
            <text x="1200" y="175" fill="rgba(255,255,255,0.5)" font-size="11" font-family="'Inter', sans-serif" text-anchor="middle" letter-spacing="5">
                ACADEMIA ET EXCELLENTIA
            </text>

            <use href="#col" x="770" y="0" />
            <use href="#col" x="870" y="0" />
            <use href="#col" x="1530" y="0" />
            <use href="#col" x="1630" y="0" />

            <path d="M 980 420 Q 1200 130 1420 420" stroke="rgba(255,255,255,0.8)" stroke-width="2" fill="none"/>
            <path d="M 1000 420 Q 1200 160 1400 420" stroke="rgba(255,255,255,0.4)" stroke-width="1.5" fill="none"/>
            
            <!-- Radiating Arch Lines cleanly matching the geometry -->
            <path d="M 960 420 Q 1200 90 1440 420" stroke="rgba(255,255,255,0.3)" stroke-width="1.5" stroke-dasharray="8 20" fill="none"/>
            <path d="M 940 420 Q 1200 50 1460 420" stroke="rgba(255,255,255,0.15)" stroke-width="1.5" stroke-dasharray="4 25" fill="none"/>

            <polygon points="1185,250 1215,250 1225,200 1175,200" stroke="rgba(255,255,255,0.8)" stroke-width="1.5" fill="#040914"/>

            <rect x="1090" y="440" width="220" height="50" stroke="rgba(255,255,255,0.5)" stroke-width="1.5" fill="none"/>
            <path d="M 1110 475 Q 1120 455 1130 475 M 1150 475 Q 1160 445 1170 475 M 1180 475 L 1180 445 M 1200 475 Q 1210 435 1220 475 M 1240 475 L 1260 455 M 1280 475 Q 1285 460 1290 475" stroke="rgba(255,255,255,0.4)" stroke-width="1.5" fill="none"/>

            <!-- Gate Frame -->
            <rect x="1035" y="520" width="330" height="210" stroke="rgba(255,255,255,0.8)" stroke-width="2" fill="none"/>
            <rect x="1050" y="535" width="300" height="195" stroke="rgba(255,255,255,0.3)" stroke-width="1.5" fill="none"/>
        </g>
    </svg>

    <!-- GATE HTML -->
    <div class="gateArea" id="gateArea">
        <div class="gateLight"></div>
        <div class="gateDoor leftDoor"></div>
        <div class="gateDoor rightDoor"></div>
    </div>

    <!-- LOCK PROMPT -->
    <div class="lockWrap" id="lockWrap">
        <div class="lockBtn" id="lockBtn" title="Unlock Portal">
            <svg viewBox="0 0 24 24">
                <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zM9 6c0-1.66 1.34-3 3-3s3 1.34 3 3v2H9V6zm9 14H6V10h12v10zm-6-3c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2z"/>
            </svg>
        </div>
        <div class="lockText">
            Initialize Connection
        </div>
    </div>
</div>

<div class="access" id="accessText">
    WELCOME
</div>

<!-- LOGIN ENTRY PANEL (OUTSIDE UNIVERSE) -->
<div class="loginPanel" id="loginPanel">
    <div class="close-panel" id="closePanelBtn"><i class="fas fa-times"></i></div>

    <div class="title">
        <h1>NOVA CREST UNIVERSITY</h1>
        <p>SECURE ACCESS</p>
    </div>

    <div class="error-msg" id="errorBox"></div>
    <div class="caps-warning" id="capsWarning"><i class="fas fa-exclamation-triangle"></i> Caps Lock is ON</div>

    <form id="loginForm">
        <input type="hidden" name="ajax" value="1">
        <div class="field">
            <label>USERNAME</label>
            <input type="text" name="username" placeholder="Username, Email, or Student ID" required autocomplete="off">
        </div>
        <div class="field" style="position: relative;">
            <label>PASSWORD</label>
            <input type="password" id="passwordField" name="password" placeholder="••••••••" style="padding-right: 40px;" required>
            <i class="fas fa-eye toggle-pw" id="togglePw"></i>
        </div>
        
        <button type="submit" class="loginBtn" id="submitBtn">
            <span class="btn-text">LOG IN</span>
            <div class="spinner"></div>
        </button>
    </form>
    
    <div class="footer">
        © <?= date('Y') ?> Nova Crest University Architecture
    </div>
</div>

<script>
function updateScale() {
    const vW = window.innerWidth * 0.95;
    const vH = window.innerHeight * 0.95;
    const scale = Math.min(vW / 2400, vH / 1450);
    document.documentElement.style.setProperty('--base-scale', scale.toString());
}
window.addEventListener('resize', updateScale);
updateScale(); 


const lockBtn = document.getElementById('lockBtn');
const lockWrap = document.getElementById('lockWrap');
const loginPanel = document.getElementById('loginPanel');
const universe = document.getElementById('universe');
const gateArea = document.getElementById('gateArea');
const loginForm = document.getElementById('loginForm');
const errorBox = document.getElementById('errorBox');
const submitBtn = document.getElementById('submitBtn');

const passwordField = document.getElementById('passwordField');
const togglePw = document.getElementById('togglePw');
const capsWarning = document.getElementById('capsWarning');
const closePanelBtn = document.getElementById('closePanelBtn');

togglePw.addEventListener('click', () => {
    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordField.setAttribute('type', type);
    togglePw.classList.toggle('fa-eye');
    togglePw.classList.toggle('fa-eye-slash');
});

const checkCaps = (e) => {
    if (e.getModifierState && e.getModifierState('CapsLock')) {
        capsWarning.style.display = 'flex';
    } else {
        capsWarning.style.display = 'none';
    }
};
passwordField.addEventListener('keyup', checkCaps);
passwordField.addEventListener('keydown', checkCaps);

closePanelBtn.addEventListener('click', () => {
    loginPanel.classList.remove('show');
    loginPanel.classList.add('hide-manual');
    setTimeout(() => {
        universe.classList.remove('zoom-gate');
        lockWrap.classList.remove('hide');
        loginPanel.classList.remove('hide-manual'); // Reset for next time
    }, 600);
});

lockBtn.addEventListener('click', () => {
    lockWrap.classList.add('hide');
    universe.classList.add('zoom-gate');
    
    setTimeout(() => {
        loginPanel.classList.add('show');
    }, 900);
});

loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    errorBox.style.display = 'none';
    submitBtn.classList.add('loading');
    
    const formData = new FormData(loginForm);
    
    try {
        const response = await fetch('index.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        
        const data = await response.json();
        
        if (data.success) {
            triggerSuccessCinematic(data.redirect);
        } else {
            showError(data.error || 'Authentication failed.');
        }
    } catch (err) {
        showError('Network error occurred. Please try again.');
    } finally {
        submitBtn.classList.remove('loading');
    }
});

function showError(msg) {
    errorBox.textContent = msg;
    errorBox.style.display = 'block';
    
    loginPanel.style.transform = 'translate(-50%, -40%) translateX(-10px)';
    setTimeout(() => loginPanel.style.transform = 'translate(-50%, -40%) translateX(10px)', 100);
    setTimeout(() => loginPanel.style.transform = 'translate(-50%, -40%) translateX(-10px)', 200);
    setTimeout(() => loginPanel.style.transform = 'translate(-50%, -40%) translateX(0)', 300);
}

function triggerSuccessCinematic(redirectUrl) {
    loginPanel.classList.remove('show');
    loginPanel.classList.add('hide-success');
    
    setTimeout(() => {
        gateArea.classList.add('openGate');
    }, 700);
    
    setTimeout(() => {
        universe.classList.remove('zoom-gate');
        universe.classList.add('zoom-through');
        document.getElementById('accessText').style.opacity = '1';
    }, 1500);
    
    setTimeout(() => {
        window.location.href = redirectUrl;
    }, 4500);
}
</script>
</body>
</html>