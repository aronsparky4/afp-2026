<?php
require_once "db.php";
require_once "auth.php";

OnlyLoggedIn();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    
    if (!isset($_POST["comment"], $_POST["task_id"])
        || !is_string($_POST["comment"])
        || !is_string($_POST["task_id"])) {
        header("Location: ../Frontend/index.php?hiba=missing");
        exit;
    }

    $text = trim($_POST['comment']);
    if ($text === "") {
        header("Location: ../Frontend/index.php?hiba=empty");
        exit;
    }

    $task_id = intval($_POST['task_id']);

    
    $lekerdezes = $connection->prepare("SELECT id FROM tasks WHERE user_id = ? AND id = ?");
    if ($lekerdezes === false) {
        error_log("Prepare hiba: " . $connection->error);
        header("Location: ../Frontend/index.php?error=error");
        exit;
    }
    $lekerdezes->bind_param("ii", $_SESSION['user_id'], $task_id);
    $lekerdezes->execute();
    $result = $lekerdezes->get_result();

    if ($result->num_rows === 0) {
        header("Location: ../Frontend/index.php?hiba=invalid");
        exit;
    }

   
    $lekerdezes = $connection->prepare("INSERT INTO comments (user_id, task_id, text) VALUES (?, ?, ?)");
    if ($lekerdezes === false) {
        error_log("Prepare hiba: " . $connection->error);
        header("Location: ../Frontend/index.php?error=error");
        exit;
    }
    $lekerdezes->bind_param("iis", $_SESSION['user_id'], $task_id, $text);

    try {
        if (!$lekerdezes->execute()) {
           
            error_log("Execute hiba: " . $lekerdezes->error);
            header("Location: ../Frontend/index.php?error=error");
            exit;
        }
        header("Location: ../Frontend/index.php?success=comment");
        exit;
    } catch (mysqli_sql_exception $exception) {
        error_log("Adatbázis hiba: " . $exception->getMessage());
        header("Location: ../Frontend/index.php?error=error");
        exit; 
    }
}


header("Location: ../Frontend/index.php");
exit;
?>