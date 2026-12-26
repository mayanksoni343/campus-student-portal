<?php
session_name('CAMPUSFRIEND');
session_set_cookie_params(['path'=>'/student_friend/','httponly'=>true,'samesite'=>'Lax']);
session_start();
// Local XAMPP defaults. Update these only if your MySQL settings differ.
try { $db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=student_mgm_friend1;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]); }
catch (PDOException $e) { http_response_code(500); exit('Database connection failed. Check XAMPP MySQL and database settings in index.php.'); }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect() { header('Location: index.php'); exit; }
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$error = ''; $notice = $_SESSION['notice'] ?? ''; unset($_SESSION['notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(403); exit('Invalid request. Refresh and try again.'); }
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        $email = trim($_POST['email'] ?? ''); $password = $_POST['password'] ?? '';
        $q = $db->prepare('SELECT adminid, email, password FROM admin WHERE email = ? LIMIT 1'); $q->execute([$email]); $admin = $q->fetch();
        $hash = $admin && password_get_info($admin['password'])['algo'] !== null;
        if ($admin && ($hash ? password_verify($password, $admin['password']) : hash_equals($admin['password'], $password))) {
            if (!$hash) { $q = $db->prepare('UPDATE admin SET password = ? WHERE adminid = ?'); $q->execute([password_hash($password, PASSWORD_DEFAULT), $admin['adminid']]); }
            session_regenerate_id(true); $_SESSION['admin'] = $admin['email']; $_SESSION['csrf'] = bin2hex(random_bytes(32)); redirect();
        }
        $error = 'Email or password is incorrect.';
    } elseif (isset($_SESSION['admin'])) {
        if ($action === 'logout') { $_SESSION = []; session_destroy(); redirect(); }
        if ($action === 'delete') {
            $q = $db->prepare('DELETE FROM students_data WHERE id = ?'); $q->execute([(int)($_POST['id'] ?? 0)]); $_SESSION['notice'] = 'Student deleted.'; redirect();
        }
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $course = trim($_POST['course'] ?? ''); $gender = $_POST['gender'] ?? ''; $email = trim($_POST['email'] ?? ''); $password = $_POST['password'] ?? '';
            if ($name === '' || $course === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($gender, ['Male','Female','Other'], true) || (!$id && $password === '') || strlen($name)>100 || strlen($course)>100 || strlen($email)>255 || strlen($password)>72) $error = 'Please fill all required fields with valid details. Password must be at most 72 bytes.';
            else {
                if ($id && $password === '') { $q=$db->prepare('UPDATE students_data SET name=?, course=?, gender=?, email=? WHERE id=?'); $q->execute([$name,$course,$gender,$email,$id]); }
                elseif ($id) { $q=$db->prepare('UPDATE students_data SET name=?, course=?, gender=?, email=?, password=? WHERE id=?'); $q->execute([$name,$course,$gender,$email,password_hash($password,PASSWORD_DEFAULT),$id]); }
                else { $q=$db->prepare('INSERT INTO students_data (name,course,gender,email,password) VALUES (?,?,?,?,?)'); $q->execute([$name,$course,$gender,$email,password_hash($password,PASSWORD_DEFAULT)]); }
                $_SESSION['notice'] = $id ? 'Student updated.' : 'Student added.'; redirect();
            }
        }
    } else { http_response_code(403); exit('Please sign in.'); }
}
$logged = isset($_SESSION['admin']); $edit = null; $students = []; $total = 0;
if ($logged) {
    if (isset($_GET['edit'])) { $q=$db->prepare('SELECT id,name,course,gender,email FROM students_data WHERE id=?'); $q->execute([(int)$_GET['edit']]); $edit=$q->fetch(); }
    if ($error && ($_POST['action'] ?? '') === 'save') $edit = $_POST;
    $search=trim($_GET['search'] ?? ''); $q=$db->prepare('SELECT id,name,course,gender,email,mysqlTime FROM students_data WHERE name LIKE ? OR course LIKE ? OR email LIKE ? ORDER BY id DESC'); $term='%'.$search.'%'; $q->execute([$term,$term,$term]); $students=$q->fetchAll(); $total=$db->query('SELECT COUNT(*) FROM students_data')->fetchColumn(); $courses=$db->query('SELECT COUNT(DISTINCT course) FROM students_data')->fetchColumn();
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Campus Portal</title><link rel="stylesheet" href="style.css"></head><body>
<?php if (!$logged): ?>
<main class="login-wrap"><div class="login card"><div class="brandmark">C</div><p class="eyebrow">CAMPUS STUDENT PORTAL</p><h1>Campus access</h1><p class="muted">Sign in to manage student records.</p><?php if ($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="login"><label>Email address<input type="email" name="email" placeholder="admin@example.com" required></label><label>Password<input type="password" name="password" placeholder="Enter your password" required></label><button class="button full">Sign in <span>→</span></button></form><p class="foot">Local college project · Admin access</p></div></main>
<?php else: ?>
<header><div class="header-inner"><div class="logo"><span class="brandmark small">C</span><div><strong>Campus Portal</strong><small>REGISTRAR CONSOLE</small></div></div><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="logout"><button class="outline">Log out</button></form></div></header>
<aside class="sidebar"><strong>Campus Portal</strong><small>ADMIN CONSOLE</small><a href="index.php">Overview</a><a href="#register">Registration</a><a href="#directory">Student directory</a><p>Independent student workspace</p></aside><main class="container"><section class="intro"><div><p class="eyebrow">REGISTRAR WORKSPACE</p><h1>Student directory</h1><p class="muted">Manage your student information in one place.</p></div><div class="stat"><span>Total students</span><strong><?=h($total)?></strong></div><div class="stat"><span>Courses</span><strong><?=h($courses)?></strong></div></section>
<?php if ($notice): ?><div class="alert success"><?=h($notice)?></div><?php endif; ?><?php if ($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<section id="register" class="card form-card"><div class="section-head"><div><h2><?= $edit ? 'Edit student' : 'Add a student' ?></h2><p class="muted">Enter the student's details below.</p></div><?php if ($edit): ?><a href="index.php">Cancel edit</a><?php endif; ?></div><form method="post" class="grid"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h($edit['id'] ?? '')?>"><label>Full name<input name="name" maxlength="100" required value="<?=h($edit['name'] ?? '')?>" placeholder="Student name"></label><label>Course<input name="course" maxlength="100" required value="<?=h($edit['course'] ?? '')?>" placeholder="e.g. B.Tech CSE"></label><label>Gender<select name="gender" required><option value="">Select gender</option><?php foreach (['Male','Female','Other'] as $g): ?><option <?=($edit['gender'] ?? '') === $g ? 'selected' : ''?>><?=h($g)?></option><?php endforeach; ?></select></label><label>Email<input type="email" name="email" maxlength="255" required value="<?=h($edit['email'] ?? '')?>" placeholder="student@example.com"></label><label>Password <?= $edit ? '<small>(leave blank to keep)</small>' : '' ?><input type="password" name="password" <?= $edit ? '' : 'required' ?> placeholder="<?= $edit ? 'Leave blank to keep current' : 'Create a password' ?>"></label><div class="form-action"><button class="button"><?= $edit ? 'Save changes' : '+ Add student' ?></button></div></form></section>
<section id="directory" class="card table-card"><div class="section-head table-head"><div><h2>All students</h2><p class="muted">Showing <?=count($students)?> records</p></div><form method="get" class="search"><input name="search" value="<?=h($search)?>" placeholder="Search name, course or email"><button class="outline">Search</button><?php if ($search !== ''): ?><a href="index.php">Clear</a><?php endif; ?></form></div><div class="table-scroll"><table><thead><tr><th>ID</th><th>NAME</th><th>COURSE</th><th>GENDER</th><th>EMAIL</th><th>ACTIONS</th></tr></thead><tbody><?php foreach ($students as $s): ?><tr><td>#<?=h($s['id'])?></td><td><strong><?=h($s['name'])?></strong></td><td><?=h($s['course'])?></td><td><?=h($s['gender'] ?: '—')?></td><td><?=h($s['email'])?></td><td class="actions"><a href="?edit=<?=h($s['id'])?>">Edit</a><form method="post" onsubmit="return confirm('Delete this student?')"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=h($s['id'])?>"><button class="delete">Delete</button></form></td></tr><?php endforeach; ?><?php if (!$students): ?><tr><td colspan="6" class="empty">No matching students found.</td></tr><?php endif; ?></tbody></table></div></section><footer>Campus Student Portal · College project</footer></main><?php endif; ?></body></html>
