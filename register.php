<?php
// ════════════════════════════════════════════════════════
//  register.php  –  Registration Page + AJAX handler
// ════════════════════════════════════════════════════════
require_once __DIR__ . '/db.php';

// ── AJAX POST handler ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    ensureTable();
    $pdo = getDB();

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name']  ?? '');
    $email      = trim($_POST['email']      ?? '');
    $username   = trim($_POST['username']   ?? '');
    $password   = $_POST['password']        ?? '';
    $phone      = trim($_POST['phone']      ?? '');
    $role       = trim($_POST['role']       ?? 'member');

    $errors = [];
    if (strlen($first_name) < 2)            $errors[] = 'First name must be at least 2 characters.';
    if (strlen($last_name)  < 2)            $errors[] = 'Last name must be at least 2 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) $errors[] = 'Username: 3-20 chars, letters/numbers/underscore.';
    if (strlen($password) < 8)              $errors[] = 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Z]/', $password))  $errors[] = 'Password needs at least one uppercase letter.';
    if (!preg_match('/[0-9]/', $password))  $errors[] = 'Password needs at least one number.';

    if ($errors) { echo json_encode(['success' => false, 'errors' => $errors]); exit; }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'errors' => ['Email or username already exists.']]);
        exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $ip   = $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $pdo->prepare("
        INSERT INTO users (first_name, last_name, email, username, password, phone, role, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$first_name, $last_name, $email, $username, $hash, $phone ?: null, $role, $ip]);
    echo json_encode(['success' => true, 'message' => 'Account created!', 'id' => $pdo->lastInsertId()]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account — Lumina</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;0,900;1,400&family=DM+Sans:wght@300;400;500&family=Cormorant+Garamond:ital,wght@1,300&display=swap" rel="stylesheet">
<style>
:root {
  --void:       #0A0E27;
  --deep-space: #1A1F3A;
  --space-bg:   #0F1629;
  --cyan:       #00D4FF;
  --cyan-light: #4DFFFF;
  --magenta:    #FF006E;
  --purple:     #9D4EDD;
  --purple-light: #C77DFF;
  --neon-blue:  #3A86FF;
  --pink:       #FF10F0;
  --white:      #E8F0FF;
  --text-dark:  #B0BBFF;
  --error:      #FF4757;
  --success:    #00D4AA;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{min-height:100vh;background:linear-gradient(135deg,var(--void) 0%,var(--deep-space) 50%,#0D1B2A 100%);font-family:'DM Sans',sans-serif;color:var(--text-dark);overflow-x:hidden;cursor:none;position:relative;}
body::before{content:'';position:fixed;inset:0;background:radial-gradient(circle at 20% 50%,rgba(157,78,221,0.1) 0%,transparent 50%),radial-gradient(circle at 80% 80%,rgba(0,212,255,0.08) 0%,transparent 50%);pointer-events:none;z-index:1;}
@keyframes drift{0%{transform:translateX(0);} 100%{transform:translateX(100px);}}

/* CURSOR */
#mag-cursor{position:fixed;z-index:9999;pointer-events:none;top:0;left:0;}
.cur-dot{position:absolute;transform:translate(-50%,-50%);border-radius:50%;mix-blend-mode:screen;}
.cur-dot-inner{width:8px;height:8px;background:var(--cyan);box-shadow:0 0 12px var(--cyan),0 0 24px rgba(0,212,255,0.6);}
.cur-dot-outer{width:44px;height:44px;border:1.5px solid var(--cyan);opacity:.6;transition:width .25s,height .25s,opacity .25s;box-shadow:0 0 20px var(--cyan),inset 0 0 10px rgba(0,212,255,0.3);}
body.cursor-hover .cur-dot-outer{width:60px;height:60px;opacity:.9;background:rgba(0,212,255,.15);box-shadow:0 0 40px var(--cyan),inset 0 0 20px rgba(0,212,255,0.4);}

/* BLOBS / NEBULAS */
.blob-scene{position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none;}
.blob{position:absolute;border-radius:50%;filter:blur(80px);opacity:.4;animation:blob-morph ease-in-out infinite;}
.blob-1{width:700px;height:600px;top:-200px;left:-150px;background:radial-gradient(ellipse,#C77DFF 0%,#9D4EDD 40%,transparent 70%);animation-duration:16s;box-shadow:0 0 120px #9D4EDD;}
.blob-2{width:500px;height:600px;bottom:-100px;right:-100px;background:radial-gradient(ellipse,#00D4FF 0%,#3A86FF 50%,transparent 70%);animation-duration:20s;animation-delay:-8s;box-shadow:0 0 100px #00D4FF;}
.blob-3{width:400px;height:350px;top:40%;left:55%;background:radial-gradient(ellipse,#FF10F0 0%,#FF006E 50%,transparent 70%);animation-duration:24s;animation-delay:-12s;box-shadow:0 0 80px #FF10F0;}
.blob-4{width:300px;height:280px;top:60%;left:5%;background:radial-gradient(ellipse,#00D4AA 0%,#4DFFFF 50%,transparent 70%);animation-duration:18s;animation-delay:-4s;box-shadow:0 0 70px #00D4AA;}
@keyframes blob-morph{
  0%  {transform:translate(0,0) scale(1) rotate(0deg);border-radius:60% 40% 55% 45%/50% 60% 40% 50%;}
  25% {transform:translate(30px,-20px) scale(1.05) rotate(2deg);border-radius:40% 60% 45% 55%/60% 40% 60% 40%;}
  50% {transform:translate(-20px,30px) scale(.97) rotate(-1deg);border-radius:55% 45% 60% 40%/45% 55% 45% 55%;}
  75% {transform:translate(15px,15px) scale(1.02) rotate(1deg);border-radius:45% 55% 40% 60%/55% 45% 55% 45%;}
  100%{transform:translate(0,0) scale(1) rotate(0deg);border-radius:60% 40% 55% 45%/50% 60% 40% 50%;}
}
.noise{position:fixed;inset:0;z-index:1;pointer-events:none;opacity:.02;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");background-size:180px 180px;animation:drift 25s linear infinite;}

/* STARFIELD */
.stars{position:fixed;inset:0;z-index:1;pointer-events:none;overflow:hidden;}
.star{position:absolute;border-radius:50%;background:#fff;animation:twinkle 3s infinite;}
.star.small{width:1px;height:1px;opacity:0.6;}
.star.medium{width:2px;height:2px;opacity:0.8;}
.star.large{width:3px;height:3px;opacity:1;filter:drop-shadow(0 0 2px #fff);}
@keyframes twinkle{0%,100%{opacity:0.2;} 50%{opacity:1;}}

/* LAYOUT */
.page{position:relative;z-index:10;min-height:100vh;display:grid;grid-template-columns:1fr 1fr;perspective:1200px;transform-style:preserve-3d;}
html{scroll-behavior:smooth;}
body{perspective:1200px;}

/* LEFT */
.left-panel{display:flex;flex-direction:column;justify-content:center;padding:60px 64px 60px 72px;position:relative;transform-style:preserve-3d;transform:translateZ(50px);}
.left-panel::after{content:'';position:absolute;top:10%;right:0;bottom:10%;width:1px;background:linear-gradient(to bottom,transparent,rgba(200,146,42,.3) 30%,rgba(200,146,42,.3) 70%,transparent);opacity:.6;transform:translateZ(-20px);}
.brand-mark{display:flex;align-items:center;gap:12px;margin-bottom:72px;animation:fade-up .8s cubic-bezier(.16,1,.3,1) both;}
.brand-icon{width:40px;height:40px;background:linear-gradient(135deg,var(--cyan),var(--magenta));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;box-shadow:0 0 30px var(--cyan),0 0 60px rgba(0,212,255,0.4);}
.brand-name{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--cyan);text-shadow:0 0 10px var(--cyan);}
.hero-tag{font-size:11px;letter-spacing:4px;color:var(--cyan);font-weight:500;text-transform:uppercase;margin-bottom:20px;animation:fade-up .8s .1s cubic-bezier(.16,1,.3,1) both;text-shadow:0 0 10px var(--cyan);}
.hero-heading{font-family:'Playfair Display',serif;font-size:clamp(40px,4.5vw,62px);font-weight:900;line-height:1.08;letter-spacing:-1.5px;color:var(--white);margin-bottom:24px;animation:fade-up .8s .18s cubic-bezier(.16,1,.3,1) both;}
.hero-heading em{font-style:italic;font-weight:400;color:var(--magenta);text-shadow:0 0 15px var(--magenta);}
.hero-sub{font-size:16px;line-height:1.7;color:var(--text-dark);max-width:380px;margin-bottom:48px;font-weight:300;animation:fade-up .8s .26s cubic-bezier(.16,1,.3,1) both;}
.features{display:flex;flex-direction:column;gap:16px;animation:fade-up .8s .34s cubic-bezier(.16,1,.3,1) both;}
.feature{display:flex;align-items:center;gap:14px;padding:14px 20px;background:rgba(58,134,255,0.1);border:1.5px solid rgba(0,212,255,0.3);border-radius:14px;backdrop-filter:blur(10px);transition:transform .3s cubic-bezier(.16,1,.3,1),box-shadow .3s;cursor:default;position:relative;transform-style:preserve-3d;}
.feature::before{content:'';position:absolute;inset:0;border-radius:14px;background:linear-gradient(135deg,rgba(0,212,255,0.1) 0%,transparent 100%);opacity:0;transition:opacity .3s;}
.feature:hover{transform:translateY(-8px) rotateX(5deg) translateZ(30px);box-shadow:0 0 30px rgba(0,212,255,0.3),0 20px 40px rgba(0,212,255,0.15),inset 0 1px 0 rgba(255,255,255,0.2);}
.feature:hover::before{opacity:1;}
.feature-icon{width:36px;height:36px;flex-shrink:0;background:rgba(0,212,255,0.2);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;box-shadow:0 0 15px rgba(0,212,255,0.3);}
.feature-text strong{display:block;font-size:14px;font-weight:500;color:var(--cyan);}
.feature-text span{font-size:12px;color:var(--text-dark);}
.step-progress{display:flex;gap:8px;align-items:center;margin-top:48px;animation:fade-up .8s .42s cubic-bezier(.16,1,.3,1) both;}
.step-dot{width:8px;height:8px;border-radius:50%;background:rgba(0,212,255,0.25);transition:all .4s cubic-bezier(.16,1,.3,1);}
.step-dot.active{width:28px;border-radius:4px;background:var(--cyan);box-shadow:0 0 15px var(--cyan);}
.step-label{margin-left:8px;font-size:12px;color:var(--cyan);letter-spacing:1px;text-shadow:0 0 5px var(--cyan);}

/* RIGHT */
.right-panel{display:flex;align-items:center;justify-content:center;padding:48px 64px 48px 48px;position:relative;transform-style:preserve-3d;}
.right-panel::before{content:'';position:absolute;inset:0;background:radial-gradient(circle at 50% 0%,rgba(200,146,42,.08),transparent 70%);pointer-events:none;transform:translateZ(-100px);}
.card{width:100%;max-width:500px;background:rgba(26,31,58,0.8);border:2px solid;border-image:linear-gradient(135deg,var(--cyan) 0%,var(--magenta) 50%,var(--neon-blue) 100%) 1;border-radius:20px;box-shadow:0 0 40px rgba(0,212,255,0.3),0 0 80px rgba(157,78,221,0.2),inset 0 0 20px rgba(0,212,255,0.1);backdrop-filter:blur(30px) saturate(1.2);-webkit-backdrop-filter:blur(30px) saturate(1.2);padding:44px 44px 40px;animation:card-enter 1s cubic-bezier(.16,1,.3,1) both;position:relative;overflow:hidden;transform-style:preserve-3d;transform:translateZ(100px);}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--cyan),var(--magenta),var(--cyan),transparent);background-size:200% 100%;animation:neon-shimmer 3s linear infinite;border-radius:20px 20px 0 0;}
@keyframes neon-shimmer{to{background-position:-200% 0;}}
@keyframes card-enter{from{opacity:0;transform:translateY(40px) translateZ(-50px) scale(.95);}to{opacity:1;transform:translateY(0) translateZ(0) scale(1);}}
@keyframes fade-up{from{opacity:0;transform:translateY(28px) translateZ(-20px);}to{opacity:1;transform:translateY(0) translateZ(0);}}

/* STEP TABS */
.steps-header{display:flex;gap:0;background:rgba(58,134,255,0.1);border-radius:14px;padding:4px;margin-bottom:32px;position:relative;box-shadow:inset 0 4px 12px rgba(0,212,255,0.1),0 0 20px rgba(0,212,255,0.15);transform-style:preserve-3d;border:1px solid rgba(0,212,255,0.2);}
.step-tab{flex:1;padding:10px 8px;font-size:11px;font-weight:500;letter-spacing:1.5px;text-transform:uppercase;text-align:center;color:var(--text-dark);border-radius:11px;cursor:pointer;transition:color .3s;position:relative;z-index:1;user-select:none;transform-style:preserve-3d;}
.step-tab:hover{color:var(--cyan);text-shadow:0 0 8px var(--cyan);}
.step-tab.active{color:var(--cyan);}
.steps-slider{position:absolute;top:4px;bottom:4px;left:4px;background:rgba(0,212,255,0.1);border-radius:10px;box-shadow:0 0 20px rgba(0,212,255,0.3),inset 0 1px 0 rgba(0,212,255,0.4);transition:transform .4s cubic-bezier(.16,1,.3,1),width .4s cubic-bezier(.16,1,.3,1);z-index:0;transform:translateZ(8px);border:1px solid rgba(0,212,255,0.3);}

/* STEP PANELS */
.step-panel{display:none;animation:panel-in .5s cubic-bezier(.16,1,.3,1);}
.step-panel.active{display:block;}
@keyframes panel-in{from{opacity:0;transform:translateX(24px);}to{opacity:1;transform:translateX(0);}}

/* FIELDS */
.field-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.field{margin-bottom:20px;position:relative;}
.field label{display:block;font-size:11px;font-weight:500;letter-spacing:2px;text-transform:uppercase;color:var(--cyan);margin-bottom:7px;transition:color .3s;text-shadow:0 0 5px rgba(0,212,255,0.3);}
.field:focus-within label{color:var(--magenta);text-shadow:0 0 10px var(--magenta);}
.liquid-wrap{position:relative;transform-style:preserve-3d;}
.liquid-wrap input,.liquid-wrap select{width:100%;background:rgba(26,31,58,0.6);border:1.5px solid rgba(0,212,255,0.3);border-radius:12px;padding:14px 16px;font-family:'DM Sans',sans-serif;font-size:15px;font-weight:400;color:var(--white);outline:none;transition:background .3s,border-color .3s,box-shadow .3s,transform .3s;-webkit-appearance:none;transform-style:preserve-3d;}
.liquid-wrap input::placeholder{color:rgba(176,187,255,0.3);}
.liquid-wrap input:focus,.liquid-wrap select:focus{background:rgba(26,31,58,0.9);border-color:var(--cyan);box-shadow:0 0 0 4px rgba(0,212,255,0.15),0 12px 40px rgba(0,212,255,0.25),inset 0 1px 2px rgba(0,212,255,0.1);transform:translateZ(8px);}
.liquid-line{position:absolute;bottom:0;left:0;right:0;height:2px;border-radius:0 0 12px 12px;overflow:hidden;pointer-events:none;}
.liquid-line::after{content:'';display:block;height:100%;background:linear-gradient(90deg,var(--magenta),var(--cyan),var(--magenta));background-size:200% 100%;transform:scaleX(0);transform-origin:left;transition:transform .4s cubic-bezier(.16,1,.3,1);animation:neon-wave 2s linear infinite paused;}
.field:focus-within .liquid-line::after{transform:scaleX(1);animation-play-state:running;}
.field-icon{position:absolute;right:14px;top:50%;transform:translateY(-50%);color:var(--text-dark);font-size:15px;pointer-events:none;transition:color .3s,transform .3s,text-shadow .3s;}
.field:focus-within .field-icon{color:var(--cyan);transform:translateY(-50%) scale(1.15);text-shadow:0 0 10px var(--cyan);}
@keyframes neon-wave{to{background-position:-200% 0;}}
.eye-toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;padding:4px;color:var(--text-dark);font-size:15px;transition:color .3s,text-shadow .3s;}
.eye-toggle:hover{color:var(--cyan);text-shadow:0 0 8px var(--cyan);}
.select-wrap{position:relative;}
.select-wrap::after{content:'▾';position:absolute;right:16px;top:50%;transform:translateY(-50%);color:var(--cyan);pointer-events:none;font-size:13px;text-shadow:0 0 5px var(--cyan);}
.select-wrap select{padding-right:36px;cursor:pointer;}
.select-wrap select option{background:var(--deep-space);color:var(--white);}

/* STRENGTH */
.strength-viz{margin-top:10px;}
.strength-track{height:4px;background:rgba(0,212,255,0.1);border-radius:2px;overflow:hidden;margin-bottom:5px;border:1px solid rgba(0,212,255,0.2);}
.strength-fill{height:100%;width:0%;border-radius:2px;transition:width .4s cubic-bezier(.16,1,.3,1),background .4s;background:linear-gradient(90deg,var(--magenta),var(--cyan));box-shadow:0 0 10px var(--cyan);}
.strength-checks{display:flex;gap:12px;flex-wrap:wrap;}
.s-check{font-size:10px;letter-spacing:.5px;color:var(--text-dark);display:flex;align-items:center;gap:4px;transition:color .3s;}
.s-check::before{content:'○';font-size:9px;color:var(--text-dark);}
.s-check.ok{color:var(--success);text-shadow:0 0 5px var(--success);}
.s-check.ok::before{content:'●';color:var(--success);}

/* TERMS */
.terms-wrap{display:flex;align-items:flex-start;gap:12px;margin-bottom:24px;}
.custom-check{width:20px;height:20px;flex-shrink:0;border:2px solid rgba(0,212,255,0.4);border-radius:6px;background:rgba(0,212,255,0.05);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .3s cubic-bezier(.16,1,.3,1);font-size:11px;color:transparent;margin-top:1px;box-shadow:inset 0 2px 4px rgba(0,0,0,0.3);transform-style:preserve-3d;}
.terms-wrap input[type=checkbox]{display:none;}
.terms-wrap input[type=checkbox]:checked + .custom-check{background:linear-gradient(135deg,var(--cyan),var(--magenta));border-color:var(--cyan);color:#fff;box-shadow:0 0 20px var(--cyan),inset 0 1px 0 rgba(255,255,255,0.3);transform:scale(1.05) translateZ(4px);}
.terms-text{font-size:13px;color:var(--text-dark);line-height:1.5;}
.terms-text a{color:var(--cyan);text-decoration:none;font-weight:500;transition:color .2s,text-shadow .2s;}
.terms-text a:hover{text-decoration:underline;color:var(--magenta);text-shadow:0 0 10px var(--magenta);}

/* AVATAR */
.avatar-upload{display:flex;align-items:center;gap:16px;padding:16px;background:rgba(0,212,255,0.05);border-radius:14px;border:1.5px dashed rgba(0,212,255,0.4);cursor:pointer;transition:all .3s cubic-bezier(.16,1,.3,1);margin-bottom:20px;position:relative;transform-style:preserve-3d;}
.avatar-upload:hover{border-color:var(--cyan);background:rgba(0,212,255,0.1);box-shadow:0 0 30px rgba(0,212,255,0.2),inset 0 1px 0 rgba(255,255,255,0.1);transform:translateZ(8px);}
.avatar-preview{width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,var(--magenta),var(--cyan));display:flex;align-items:center;justify-content:center;font-size:22px;overflow:hidden;flex-shrink:0;box-shadow:0 0 20px var(--cyan),0 0 40px rgba(0,212,255,0.3),inset 0 1px 2px rgba(255,255,255,0.2);}
.avatar-preview img{width:100%;height:100%;object-fit:cover;display:none;}
.avatar-upload-text strong{display:block;font-size:14px;font-weight:500;color:var(--cyan);}
.avatar-upload-text span{font-size:12px;color:var(--text-dark);}
#avatar-input{display:none;}

/* BUTTONS */
.btn-row{display:flex;gap:12px;}
.btn-back{padding:14px 24px;background:transparent;border:1.5px solid rgba(0,212,255,0.3);border-radius:14px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;color:var(--cyan);cursor:pointer;transition:all .25s cubic-bezier(.16,1,.3,1);flex-shrink:0;position:relative;transform-style:preserve-3d;}
.btn-back:hover{border-color:var(--cyan);background:rgba(0,212,255,0.1);box-shadow:0 0 20px var(--cyan);transform:translateZ(4px);}
.btn-back:active{transform:translateZ(0);}
.btn-next,.btn-submit{flex:1;padding:15px 24px;background:linear-gradient(135deg,var(--cyan) 0%,var(--magenta) 50%,var(--neon-blue) 100%);background-size:200% 100%;border:none;border-radius:14px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:600;letter-spacing:.5px;color:#000;cursor:pointer;position:relative;overflow:hidden;transition:transform .2s cubic-bezier(.16,1,.3,1),box-shadow .3s;box-shadow:0 0 30px rgba(0,212,255,0.5),0 8px 30px rgba(0,212,255,0.3),0 2px 8px rgba(255,16,240,0.2),inset 0 1px 0 rgba(255,255,255,0.2);transform-style:preserve-3d;}
.btn-next:hover,.btn-submit:hover{transform:translateY(-4px) translateZ(16px);box-shadow:0 0 50px rgba(0,212,255,0.8),0 15px 50px rgba(0,212,255,0.4),0 8px 20px rgba(255,16,240,0.3),inset 0 1px 0 rgba(255,255,255,0.3);}
.btn-next:active,.btn-submit:active{transform:translateZ(2px) translateY(-1px);box-shadow:0 0 30px rgba(0,212,255,0.4),inset 0 1px 0 rgba(255,255,255,0.1);}
.btn-arrow{margin-left:8px;display:inline-block;transition:transform .2s;}
.btn-next:hover .btn-arrow{transform:translateX(5px);}
.btn-ripple{position:absolute;border-radius:50%;width:10px;height:10px;background:rgba(255,255,255,.4);transform:scale(0);animation:btn-ripple .6s ease-out forwards;pointer-events:none;}
@keyframes btn-ripple{to{transform:scale(30);opacity:0;}}
.btn-spinner{display:none;width:18px;height:18px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;margin:0 auto;}
.btn-submit.loading .btn-text{display:none;}
.btn-submit.loading .btn-spinner{display:block;}
@keyframes spin{to{transform:rotate(360deg);}}

/* ERROR */
.error-box{display:none;background:rgba(255,71,87,0.1);border:1px solid rgba(255,71,87,0.3);border-radius:12px;padding:14px 16px;margin-bottom:20px;font-size:13px;color:var(--error);line-height:1.5;box-shadow:0 0 20px rgba(255,71,87,0.2),inset 0 1px 0 rgba(255,255,255,0.1);position:relative;transform-style:preserve-3d;}
.error-box.show{display:block;animation:shake-3d .4s ease;}
@keyframes shake-3d{0%,100%{transform:translateX(0) translateZ(0);}20%,60%{transform:translateX(-6px) translateZ(-4px);}40%,80%{transform:translateX(6px) translateZ(-4px);}}

/* SUCCESS */
.success-screen{display:none;flex-direction:column;align-items:center;text-align:center;padding:20px 0 10px;animation:fade-up .6s cubic-bezier(.16,1,.3,1);}
.success-screen.show{display:flex;}
.form-body.hidden{display:none;}
.success-ring{width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,rgba(0,212,170,0.2),rgba(0,212,255,0.2));display:flex;align-items:center;justify-content:center;margin-bottom:24px;position:relative;box-shadow:0 0 40px var(--success),inset 0 1px 2px rgba(255,255,255,0.2);transform-style:preserve-3d;}
.success-ring::before{content:'';position:absolute;inset:-4px;border-radius:50%;border:3px solid transparent;border-top-color:var(--success);animation:spin 1s linear 1;}
.success-ring .tick{font-size:40px;}
.success-title{font-family:'Playfair Display',serif;font-size:28px;font-weight:900;color:var(--cyan);margin-bottom:10px;text-shadow:0 0 15px var(--cyan);}
.success-msg{font-size:15px;color:var(--text-dark);line-height:1.6;margin-bottom:28px;max-width:300px;}
.success-user{font-family:'Cormorant Garamond',serif;font-style:italic;font-size:20px;color:var(--magenta);text-shadow:0 0 10px var(--magenta);}
.btn-go{display:inline-block;margin-top:24px;padding:14px 40px;background:linear-gradient(135deg,var(--cyan),var(--magenta));color:#000;border-radius:14px;text-decoration:none;font-size:14px;font-weight:600;box-shadow:0 0 30px var(--cyan),0 10px 40px rgba(0,212,255,0.3);transition:all .3s cubic-bezier(.16,1,.3,1);cursor:pointer;border:none;font-family:'DM Sans',sans-serif;position:relative;transform-style:preserve-3d;}
.btn-go:hover{transform:translateY(-6px) translateZ(12px);box-shadow:0 0 50px var(--cyan),0 20px 60px rgba(0,212,255,0.4);}
.confetti{position:absolute;pointer-events:none;}
.c-dot{position:absolute;width:8px;height:8px;border-radius:50%;animation:c-fly .8s ease-out forwards;opacity:0;filter:drop-shadow(0 0 4px currentColor);}
@keyframes c-fly{0%{opacity:1;transform:translate(0,0) scale(1);}100%{opacity:0;transform:translate(var(--tx),var(--ty)) scale(.3);}}
.signin-link{text-align:center;margin-top:20px;font-size:13px;color:var(--text-dark);}
.signin-link a{color:var(--cyan);text-decoration:none;font-weight:600;transition:color .2s,text-shadow .2s;}
.signin-link a:hover{text-decoration:underline;color:var(--magenta);text-shadow:0 0 10px var(--magenta);}

@media(max-width:900px){
  .page{grid-template-columns:1fr;}
  .left-panel{display:none;}
  .right-panel{padding:32px 20px;}
  .card{padding:36px 24px 32px;}
  .field-row{grid-template-columns:1fr;gap:0;}
}
</style>
</head>
<body>
<div id="mag-cursor">
  <div class="cur-dot cur-dot-outer"></div>
  <div class="cur-dot cur-dot-inner"></div>
</div>
<div class="blob-scene">
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>
  <div class="blob blob-3"></div>
  <div class="blob blob-4"></div>
</div>
<div class="noise"></div>

<div class="page">
  <!-- LEFT PANEL -->
  <div class="left-panel">
    <div class="brand-mark">
      <div class="brand-icon">✦</div>
      <span class="brand-name">Lumina</span>
    </div>
    <div class="hero-tag">Begin your journey</div>
    <h1 class="hero-heading">Create your<br><em>brilliant</em><br>account today.</h1>
    <p class="hero-sub">Join thousands of creators, developers, and dreamers who have already unlocked a world of possibilities.</p>
    <div class="features">
      <div class="feature">
        <div class="feature-icon">🔐</div>
        <div class="feature-text"><strong>Bank-grade security</strong><span>BCrypt encryption, IP tracking &amp; more</span></div>
      </div>
      <div class="feature">
        <div class="feature-icon">⚡</div>
        <div class="feature-text"><strong>Instant access</strong><span>Your account is live the moment you register</span></div>
      </div>
      <div class="feature">
        <div class="feature-icon">🎨</div>
        <div class="feature-text"><strong>Fully customizable</strong><span>Personalize every aspect of your experience</span></div>
      </div>
    </div>
    <div class="step-progress" id="leftProgress">
      <div class="step-dot active" id="ldot0"></div>
      <div class="step-dot" id="ldot1"></div>
      <div class="step-dot" id="ldot2"></div>
      <span class="step-label" id="stepLabel">STEP 1 OF 3</span>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="right-panel">
    <div class="card">
      <div class="steps-header" id="stepsHeader">
        <div class="step-tab active" data-step="0">Identity</div>
        <div class="step-tab" data-step="1">Security</div>
        <div class="step-tab" data-step="2">Profile</div>
        <div class="steps-slider" id="stepsSlider"></div>
      </div>
      <div class="error-box" id="errorBox"></div>

      <!-- SUCCESS -->
      <div class="success-screen" id="successScreen">
        <div class="success-ring"><span class="tick">✓</span></div>
        <div class="confetti" id="confetti"></div>
        <div class="success-title">Welcome aboard!</div>
        <p class="success-msg">Your account has been created. Get ready to experience something extraordinary.</p>
        <div class="success-user" id="successName"></div>
        <button class="btn-go" onclick="window.location='login.php'">Enter the Portal →</button>
      </div>

      <!-- FORM -->
      <div id="formBody">

        <!-- STEP 1 -->
        <div class="step-panel active" id="step-0">
          <div class="field-row">
            <div class="field">
              <label>First Name</label>
              <div class="liquid-wrap">
                <input type="text" id="first_name" placeholder="Jane" autocomplete="given-name">
                <div class="liquid-line"></div>
                <span class="field-icon">👤</span>
              </div>
            </div>
            <div class="field">
              <label>Last Name</label>
              <div class="liquid-wrap">
                <input type="text" id="last_name" placeholder="Smith" autocomplete="family-name">
                <div class="liquid-line"></div>
              </div>
            </div>
          </div>
          <div class="field">
            <label>Email Address</label>
            <div class="liquid-wrap">
              <input type="email" id="email" placeholder="jane@example.com" autocomplete="email">
              <div class="liquid-line"></div>
              <span class="field-icon">✉</span>
            </div>
          </div>
          <div class="field">
            <label>Username</label>
            <div class="liquid-wrap">
              <input type="text" id="username" placeholder="jane_smith" autocomplete="username">
              <div class="liquid-line"></div>
              <span class="field-icon">@</span>
            </div>
          </div>
          <div class="field">
            <label>Role</label>
            <div class="liquid-wrap select-wrap">
              <select id="role">
                <option value="member">Member</option>
                <option value="developer">Developer</option>
                <option value="designer">Designer</option>
                <option value="admin">Administrator</option>
                <option value="other">Other</option>
              </select>
              <div class="liquid-line"></div>
            </div>
          </div>
          <div class="btn-row">
            <button type="button" class="btn-next" onclick="goStep(1)"><span>Continue</span><span class="btn-arrow">→</span></button>
          </div>
        </div>

        <!-- STEP 2 -->
        <div class="step-panel" id="step-1">
          <div class="field">
            <label>Password</label>
            <div class="liquid-wrap">
              <input type="password" id="password" placeholder="At least 8 characters" autocomplete="new-password">
              <div class="liquid-line"></div>
              <button type="button" class="eye-toggle" id="eyeBtn">👁</button>
            </div>
            <div class="strength-viz">
              <div class="strength-track"><div class="strength-fill" id="strFill"></div></div>
              <div class="strength-checks">
                <div class="s-check" id="sc-len">8+ chars</div>
                <div class="s-check" id="sc-upper">Uppercase</div>
                <div class="s-check" id="sc-num">Number</div>
                <div class="s-check" id="sc-sym">Symbol</div>
              </div>
            </div>
          </div>
          <div class="field">
            <label>Confirm Password</label>
            <div class="liquid-wrap">
              <input type="password" id="confirm_password" placeholder="Repeat password" autocomplete="new-password">
              <div class="liquid-line"></div>
            </div>
          </div>
          <div class="field">
            <label>Phone <span style="font-size:10px;opacity:.6">(optional)</span></label>
            <div class="liquid-wrap">
              <input type="tel" id="phone" placeholder="+91 98765 43210" autocomplete="tel">
              <div class="liquid-line"></div>
              <span class="field-icon">📱</span>
            </div>
          </div>
          <div class="terms-wrap">
            <input type="checkbox" id="terms">
            <div class="custom-check" id="customCheck" onclick="toggleTerms()">✓</div>
            <span class="terms-text">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
          </div>
          <div class="btn-row">
            <button type="button" class="btn-back" onclick="goStep(0)">← Back</button>
            <button type="button" class="btn-next" onclick="goStep(2)"><span>Continue</span><span class="btn-arrow">→</span></button>
          </div>
        </div>

        <!-- STEP 3 -->
        <div class="step-panel" id="step-2">
          <label class="avatar-upload" for="avatar-input">
            <div class="avatar-preview" id="avatarPreview">🙂</div>
            <div class="avatar-upload-text">
              <strong>Upload a profile photo</strong>
              <span>Optional — PNG, JPG up to 2MB</span>
            </div>
          </label>
          <input type="file" id="avatar-input" accept="image/*">
          <div class="field">
            <label>About You <span style="font-size:10px;opacity:.6">(optional)</span></label>
            <div class="liquid-wrap">
              <input type="text" id="bio" placeholder="e.g. Designer &amp; coffee enthusiast…">
              <div class="liquid-line"></div>
              <span class="field-icon">✏</span>
            </div>
          </div>
          <div style="background:var(--paper);border-radius:14px;padding:16px 18px;margin-bottom:24px;border:1px solid rgba(200,146,42,.15);">
            <div style="font-size:11px;letter-spacing:2px;color:var(--ink-soft);margin-bottom:10px;text-transform:uppercase;">Summary</div>
            <div style="font-size:14px;color:var(--ink);line-height:1.8;" id="summaryText">—</div>
          </div>
          <button type="button" class="btn-submit" id="submitBtn" onclick="submitForm()">
            <span class="btn-text">✦ Create My Account</span>
            <div class="btn-spinner"></div>
          </button>
          <div class="btn-row" style="margin-top:12px;">
            <button type="button" class="btn-back" style="width:100%;text-align:center;" onclick="goStep(1)">← Back</button>
          </div>
        </div>

      </div><!-- /formBody -->

      <div class="signin-link">Already have an account? <a href="login.php">Sign in →</a></div>
    </div>
  </div>
</div>

<script>
// CURSOR
const mc=document.getElementById('mag-cursor');
const inner=mc.querySelector('.cur-dot-inner');
const outer=mc.querySelector('.cur-dot-outer');
let mx=0,my=0,ox=0,oy=0;
document.addEventListener('mousemove',e=>{mx=e.clientX;my=e.clientY;});
(function cl(){ox+=(mx-ox)*.13;oy+=(my-oy)*.13;inner.style.left=mx+'px';inner.style.top=my+'px';outer.style.left=ox+'px';outer.style.top=oy+'px';requestAnimationFrame(cl);})();
document.querySelectorAll('input,button,a,select,.feature,.avatar-upload').forEach(el=>{
  el.addEventListener('mouseenter',()=>document.body.classList.add('cursor-hover'));
  el.addEventListener('mouseleave',()=>document.body.classList.remove('cursor-hover'));
});

// STEPS
let cur=0;
const tabs=document.querySelectorAll('.step-tab');
const panels=document.querySelectorAll('.step-panel');
const slider=document.getElementById('stepsSlider');
const ldots=[document.getElementById('ldot0'),document.getElementById('ldot1'),document.getElementById('ldot2')];
const stepLabel=document.getElementById('stepLabel');
function posSlider(n){const t=tabs[n],p=document.getElementById('stepsHeader'),pr=p.getBoundingClientRect(),tr=t.getBoundingClientRect();slider.style.width=tr.width+'px';slider.style.transform='translateX('+(tr.left-pr.left)+'px)';}
window.addEventListener('load',()=>posSlider(0));
window.addEventListener('resize',()=>posSlider(cur));
function goStep(n){
  if(n>cur){const e=validateStep(cur);if(e.length){showErrors(e);return;}hideErrors();}
  panels[cur].classList.remove('active');tabs[cur].classList.remove('active');ldots[cur].classList.remove('active');
  cur=n;
  panels[cur].classList.add('active');tabs[cur].classList.add('active');ldots[cur].classList.add('active');
  posSlider(cur);stepLabel.textContent='STEP '+(cur+1)+' OF 3';
  if(cur===2)updateSummary();
}
tabs.forEach((t,i)=>t.addEventListener('click',()=>{if(i<=cur)goStep(i);}));

// VALIDATION
function v(id){return document.getElementById(id)?.value.trim()||'';}
function validateStep(s){
  const e=[];
  if(s===0){
    if(v('first_name').length<2)e.push('First name must be at least 2 characters.');
    if(v('last_name').length<2) e.push('Last name must be at least 2 characters.');
    if(!/\S+@\S+\.\S+/.test(v('email')))e.push('Please enter a valid email address.');
    if(!/^[a-zA-Z0-9_]{3,20}$/.test(v('username')))e.push('Username: 3-20 chars, letters/numbers/underscore only.');
  }
  if(s===1){
    const p=v('password');
    if(p.length<8)e.push('Password must be at least 8 characters.');
    if(!/[A-Z]/.test(p))e.push('Password needs at least one uppercase letter.');
    if(!/[0-9]/.test(p))e.push('Password needs at least one number.');
    if(p!==v('confirm_password'))e.push('Passwords do not match.');
    if(!document.getElementById('terms').checked)e.push('Please accept the Terms of Service.');
  }
  return e;
}
function showErrors(errs){const b=document.getElementById('errorBox');b.innerHTML=errs.map(e=>'⚠ '+e).join('<br>');b.classList.add('show');b.scrollIntoView({behavior:'smooth',block:'nearest'});}
function hideErrors(){document.getElementById('errorBox').classList.remove('show');}

// PASSWORD STRENGTH
document.getElementById('password').addEventListener('input',function(){
  const p=this.value;
  const checks={'sc-len':p.length>=8,'sc-upper':/[A-Z]/.test(p),'sc-num':/[0-9]/.test(p),'sc-sym':/[^A-Za-z0-9]/.test(p)};
  let sc=Object.values(checks).filter(Boolean).length;
  const fill=document.getElementById('strFill');
  const cols=['#E74C3C','#E67E22','#F1C40F','#2ECC71'];
  fill.style.width=(sc*25)+'%';fill.style.background=cols[sc-1]||'transparent';
  Object.entries(checks).forEach(([id,ok])=>document.getElementById(id).classList.toggle('ok',ok));
});
document.getElementById('eyeBtn').addEventListener('click',function(){
  const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'👁':'🙈';
});

// TERMS
function toggleTerms(){const cb=document.getElementById('terms');cb.checked=!cb.checked;}

// AVATAR
document.getElementById('avatar-input').addEventListener('change',function(){
  const f=this.files[0];if(!f)return;
  const r=new FileReader();r.onload=e=>{const p=document.getElementById('avatarPreview');p.textContent='';const img=document.createElement('img');img.src=e.target.result;img.style.display='block';p.appendChild(img);};r.readAsDataURL(f);
});

// SUMMARY
function updateSummary(){
  const fn=v('first_name'),ln=v('last_name'),em=v('email'),un=v('username'),rl=v('role')||'member';
  document.getElementById('summaryText').innerHTML='<b>'+fn+' '+ln+'</b> &nbsp;·&nbsp; '+em+'<br>@'+un+' &nbsp;·&nbsp; '+rl.charAt(0).toUpperCase()+rl.slice(1);
}

// RIPPLE
document.querySelectorAll('.btn-next,.btn-submit').forEach(btn=>{
  btn.addEventListener('click',function(e){
    const r=this.getBoundingClientRect(),rip=document.createElement('span');
    rip.className='btn-ripple';rip.style.left=(e.clientX-r.left-5)+'px';rip.style.top=(e.clientY-r.top-5)+'px';
    this.appendChild(rip);setTimeout(()=>rip.remove(),700);
  });
});

// CONFETTI - COSMIC PARTICLES
function launchConfetti(){
  const c=document.getElementById('confetti');
  const cols=['#00D4FF','#FF006E','#9D4EDD','#4DFFFF','#3A86FF','#FF10F0','#C77DFF','#00D4AA'];
  for(let i=0;i<40;i++){
    const d=document.createElement('div');d.className='c-dot';
    const ang=Math.random()*360,dist=100+Math.random()*150;
    const tx=Math.cos(ang*Math.PI/180)*dist+'px',ty=-(80+Math.random()*120)+'px';
    const color=cols[i%cols.length];
    d.style.cssText='--tx:'+tx+';--ty:'+ty+';background:'+color+';left:50%;top:50%;animation-delay:'+Math.random()*.4+'s;animation-duration:'+(0.8+Math.random()*.6)+'s;width:'+(8+Math.random()*8)+'px;height:'+(8+Math.random()*8)+'px;box-shadow:0 0 10px '+color+';';
    c.appendChild(d);setTimeout(()=>d.remove(),1500);
  }
}

// SUBMIT
function submitForm(){
  const errs=validateStep(1);if(errs.length){goStep(1);showErrors(errs);return;}hideErrors();
  const btn=document.getElementById('submitBtn');btn.classList.add('loading');
  const fd=new FormData();fd.append('ajax','1');
  ['first_name','last_name','email','username','password','phone','role'].forEach(k=>{fd.append(k,document.getElementById(k)?.value||'');});
  fetch('register.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(data=>{
      btn.classList.remove('loading');
      if(data.success){
        document.getElementById('formBody').classList.add('hidden');
        document.getElementById('stepsHeader').style.display='none';
        const ss=document.getElementById('successScreen');ss.classList.add('show');
        document.getElementById('successName').textContent=v('first_name')+' '+v('last_name');
        launchConfetti();
      } else {
        const msgs=data.errors||[data.message||'Something went wrong.'];showErrors(msgs);goStep(0);
      }
    })
    .catch(()=>{btn.classList.remove('loading');showErrors(['Network error — please try again.']);});
}

// ═════════════════════════════════════════════════════════════
// STARFIELD GENERATION - GALAXY EXPLORATION
// ═════════════════════════════════════════════════════════════

function generateStarfield(){
  const starsContainer=document.createElement('div');
  starsContainer.className='stars';
  document.body.appendChild(starsContainer);
  
  for(let i=0;i<120;i++){
    const star=document.createElement('div');
    const type=Math.random();
    let className='star ';
    if(type<0.5)className+='small';
    else if(type<0.8)className+='medium';
    else className+='large';
    
    star.className=className;
    star.style.left=Math.random()*100+'%';
    star.style.top=Math.random()*100+'%';
    star.style.animationDelay=(Math.random()*3)+'s';
    star.style.animationDuration=(2+Math.random()*2)+'s';
    starsContainer.appendChild(star);
  }
}

generateStarfield();

// ═════════════════════════════════════════════════════════════
// 4D/3D INTERACTIVE EFFECTS - SPACE WARP & PARALLAX
// ═════════════════════════════════════════════════════════════

// 3D SPACE WARP EFFECT ON CARD
const card=document.querySelector('.card');
const page=document.querySelector('.page');
let mouseX=0,mouseY=0;

document.addEventListener('mousemove',e=>{
  mouseX=(e.clientX/window.innerWidth-0.5)*2;
  mouseY=(e.clientY/window.innerHeight-0.5)*2;
  
  // Card tilt with more dramatic warp effect
  if(card){
    const tiltX=mouseY*5;
    const tiltY=mouseX*-5;
    const warp=Math.sqrt(mouseX*mouseX+mouseY*mouseY)*20;
    card.style.transform=`perspective(1000px) rotateX(${tiltX}deg) rotateY(${tiltY}deg) translateZ(${100+warp}px) scale(${1-warp*0.01})`;
  }
  
  // Parallax nebula blobs with depth layers
  const blobs=document.querySelectorAll('.blob');
  blobs.forEach((blob,i)=>{
    const depth=(i+1)*8;
    const moveX=mouseX*depth*3;
    const moveY=mouseY*depth*3;
    const scale=1+(Math.sqrt(mouseX*mouseX+mouseY*mouseY)*(i+1)*0.02);
    blob.style.transform=`translate(${moveX}px, ${moveY}px) scale(${scale})`;
  });
  
  // Parallax left panel with space effect
  const leftPanel=document.querySelector('.left-panel');
  if(leftPanel){
    leftPanel.style.transform=`translateZ(50px) translateX(${mouseX*10}px) translateY(${mouseY*10}px)`;
  }
  
  // Starfield parallax
  const stars=document.querySelectorAll('.star');
  stars.forEach((star,i)=>{
    const depth=0.1+(i%3)*0.15;
    const moveX=mouseX*50*depth;
    const moveY=mouseY*50*depth;
    star.style.transform=`translate(${moveX}px, ${moveY}px)`;
  });
});

// SMOOTH RESET ON MOUSE LEAVE - SPACE DRIFT
document.addEventListener('mouseleave',()=>{
  if(card)card.style.transform='perspective(1000px) rotateX(0) rotateY(0) translateZ(100px) scale(1)';
  const leftPanel=document.querySelector('.left-panel');
  if(leftPanel)leftPanel.style.transform='translateZ(50px) translateX(0) translateY(0)';
  const stars=document.querySelectorAll('.star');
  stars.forEach(star=>star.style.transform='translate(0,0)');
});

// COSMIC FLOATING ANIMATION WITH GLOW
const style=document.createElement('style');
style.textContent=`
  @keyframes cosmic-float{
    0%,100%{transform:translateY(0) translateZ(0) rotateZ(0deg);}
    33%{transform:translateY(-12px) translateZ(8px) rotateZ(2deg);}
    66%{transform:translateY(-6px) translateZ(4px) rotateZ(-2deg);}
  }
  .feature{animation:cosmic-float 4s ease-in-out infinite;}
  .feature:nth-child(2){animation-delay:0.3s;}
  .feature:nth-child(3){animation-delay:0.6s;}
  
  @keyframes neon-pulse{
    0%,100%{filter:drop-shadow(0 0 10px var(--cyan));}
    50%{filter:drop-shadow(0 0 20px var(--cyan)) drop-shadow(0 0 30px rgba(0,212,255,0.5));}
  }
  .brand-name{animation:neon-pulse 3s ease-in-out infinite;}
  .hero-heading em{animation:neon-pulse 2.5s ease-in-out infinite;}
`;
document.head.appendChild(style);

// INPUT FIELD COSMIC GLOW EFFECT
document.querySelectorAll('.liquid-wrap input, .liquid-wrap select').forEach(input=>{
  input.addEventListener('focus',function(){
    const wrap=this.closest('.liquid-wrap');
    if(wrap){
      wrap.style.transform='perspective(800px) rotateX(-2deg) translateZ(12px)';
      wrap.style.boxShadow='0 0 30px rgba(0,212,255,0.5), 0 20px 60px rgba(0,212,255,0.3)';
    }
  });
  input.addEventListener('blur',function(){
    const wrap=this.closest('.liquid-wrap');
    if(wrap){
      wrap.style.transform='perspective(800px) rotateX(0) translateZ(0)';
      wrap.style.boxShadow='none';
    }
  });
});

// BUTTON NEON GLOW EFFECT
document.querySelectorAll('.btn-next, .btn-submit, .btn-go').forEach(btn=>{
  btn.addEventListener('mouseenter',function(){
    this.style.filter='drop-shadow(0 0 20px #00D4FF) drop-shadow(0 0 40px rgba(0,212,255,0.6)) drop-shadow(0 20px 60px rgba(0,212,255,0.4))';
  });
  btn.addEventListener('mouseleave',function(){
    this.style.filter='drop-shadow(0 0 15px rgba(0,212,255,0.4))';
  });
});
</script>
</body>
</html>