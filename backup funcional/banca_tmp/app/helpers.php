<?php
// app/helpers.php
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function flash_set(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function flash_get(): ?array {
    if (isset($_SESSION['flash'])) {
        $x = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $x;
    }
    return null;
}
?>
