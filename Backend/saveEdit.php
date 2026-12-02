<?php
    require_once "db.php";
    require_once "auth.php";

    OnlyLoggedIn();

    if ($_SERVER["REQUEST_METHOD"] !== "POST" || (!isset($_POST["titleInput"]) && !isset($_POST["toDoInput"])) || !isset($_POST["fontossagi"]) || !isset($_POST["category"]) || !isset($_POST["task_id"])) {
        header("Location: ../Frontend/index_v2.php?hiba=missing");
        exit;
    }

    $task_id = filter_var($_POST["task_id"], FILTER_VALIDATE_INT);
    $fontossagi = filter_var($_POST["fontossagi"], FILTER_VALIDATE_INT);
    $category = filter_var($_POST["category"], FILTER_VALIDATE_INT);
    $title = trim($_POST["titleInput"] ?? $_POST["toDoInput"]);
    $toDo = trim($_POST["descriptionInput"] ?? $_POST["toDoInput"] ?? "");

    if ($task_id === false || $task_id < 1 || $title === "" || !in_array($fontossagi, [1, 2, 3, 4, 5], true) || $category === false || $category < 1) {
        header("Location: ../Frontend/index_v2.php?hiba=invalid");
        exit;
    }

    $lekerdezes = $connection->prepare("SELECT id, user_id, team_id FROM tasks WHERE id = ?");
    $lekerdezes->bind_param("i", $task_id);
    $lekerdezes->execute();
    $task = $lekerdezes->get_result()->fetch_assoc();

    if (!$task) {
        header("Location: ../Frontend/index_v2.php?error=error");
        exit;
    }

    $task_owner_id = (int)$task['user_id'];
    $team_id = $task['team_id'] === null ? null : (int)$task['team_id'];
    if ($team_id !== null) {
        $lekerdezes = $connection->prepare("SELECT role FROM team_members WHERE user_id = ? AND team_id = ?");
        $lekerdezes->bind_param("ii", $_SESSION['user_id'], $team_id);
        $lekerdezes->execute();
        $membership = $lekerdezes->get_result()->fetch_assoc();

        if (!$membership || !in_array($membership['role'], ['admin', 'member'], true)) {
            header("Location: ../Frontend/index_v2.php?error=not_allowed");
            exit;
        }

        $lekerdezes = $connection->prepare("SELECT id FROM categories WHERE id = ? AND team_id = ?");
        $lekerdezes->bind_param("ii", $category, $team_id);
    } else {
        if ((int)$task['user_id'] !== (int)$_SESSION['user_id']) {
            header("Location: ../Frontend/index_v2.php?error=not_allowed");
            exit;
        }

        $lekerdezes = $connection->prepare("SELECT id FROM categories WHERE id = ? AND team_id IS NULL AND (user_id = ? OR user_id IS NULL)");
        $lekerdezes->bind_param("ii", $category, $_SESSION['user_id']);
    }
    $lekerdezes->execute();
    if ($lekerdezes->get_result()->num_rows === 0) {
        header("Location: ../Frontend/index_v2.php?hiba=invalid");
        exit;
    }

    $lekerdezes = $connection->prepare("SELECT id FROM tasks WHERE user_id = ? AND title = ? AND task = ? AND category_id = ? AND priority_id = ? AND team_id <=> ? AND id <> ?");
    $lekerdezes->bind_param("issiiii", $task_owner_id, $title, $toDo, $category, $fontossagi, $team_id, $task_id);
    $lekerdezes->execute();
    if ($lekerdezes->get_result()->num_rows > 0) {
        header("Location: ../Frontend/index_v2.php?hiba=exists");
        exit;
    }

    if ($team_id !== null) {
        $lekerdezes = $connection->prepare("UPDATE tasks SET title = ?, task = ?, category_id = ?, priority_id = ? WHERE id = ? AND team_id = ?");
        $lekerdezes->bind_param("ssiiii", $title, $toDo, $category, $fontossagi, $task_id, $team_id);
    } else {
        $lekerdezes = $connection->prepare("UPDATE tasks SET title = ?, task = ?, category_id = ?, priority_id = ? WHERE id = ? AND user_id = ? AND team_id IS NULL");
        $lekerdezes->bind_param("ssiiii", $title, $toDo, $category, $fontossagi, $task_id, $_SESSION['user_id']);
    }

    try {
        if ($lekerdezes->execute()) {
            header("Location: ../Frontend/index_v2.php?message=success");
            exit;
        }
    } catch (mysqli_sql_exception $exception) {
        header("Location: ../Frontend/index_v2.php?error=error");
        exit;
    }

    header("Location: ../Frontend/index_v2.php?error=error");
    exit;
?>
