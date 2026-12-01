<?php

session_start();

$role = $_SESSION["role"] ?? "";

$_SESSION = [];

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

if ($role === "tutor") {

    header("Location: ../html/tutor_login.html");

} elseif ($role === "admin") {

    header("Location: ../html/admin_login.html");

} else {

    header("Location: ../html/login.html");

}

exit;

?>
