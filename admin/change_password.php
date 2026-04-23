<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/../helpers/functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = trim(isset($_POST['current_password']) ? $_POST['current_password'] : '');
    $new     = trim(isset($_POST['new_password']) ? $_POST['new_password'] : '');
    $user    = currentUser();
    $db      = getDB();

    $st = $db->prepare("SELECT password FROM users WHERE id = ?");
    $st->execute([$user['id']]);
    $hash = $st->fetchColumn();

    if (!password_verify($current, $hash)) {
        $_SESSION['settings_msg'] = 'Senha atual incorreta.';
        $_SESSION['settings_msg_type'] = 'danger';
    } elseif (strlen($new) < 8) {
        $_SESSION['settings_msg'] = 'Nova senha mínimo 8 caracteres.';
        $_SESSION['settings_msg_type'] = 'danger';
    } else {
        $newHash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $user['id']]);
        $_SESSION['settings_msg'] = 'Senha alterada com sucesso!';
        $_SESSION['settings_msg_type'] = 'success';
    }
}
header('Location: settings.php');
exit;
