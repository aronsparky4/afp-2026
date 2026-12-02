<?php
    require_once "db.php";
    require_once "auth.php";

    OnlyLoggedIn();

    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        if (!isset($_POST["titleInput"]) && !isset($_POST["toDoInput"]) || !isset($_POST["fontossagi"]) || !isset($_POST["category"])) {
            Header("Location: ../Frontend/index_v2.php?hiba=missing");
            exit;
        }
        else {
            $title = trim($_POST["titleInput"] ?? $_POST["toDoInput"]);
            $toDo = trim($_POST["descriptionInput"] ?? $_POST["toDoInput"] ?? "");
            if ($title === "") {
                Header("Location: ../Frontend/index_v2.php?hiba=empty");
                exit;
            }
            $fontossagi = intval($_POST["fontossagi"]);
            $category = intval($_POST["category"]);
        }

        if (!in_array($fontossagi, [1, 2, 3, 4, 5], true)) {
            Header("Location: ../Frontend/index_v2.php?hiba=invalid");
            exit;
        }


        if (!empty($_SESSION["team_id"])) {
            $team_id = intval($_SESSION["team_id"]);
            $lekerdezes = $connection->prepare("SELECT id FROM team_members WHERE user_id = ? AND team_id = ?");
            $lekerdezes->bind_param("ii", $_SESSION['user_id'], $team_id);
            $lekerdezes->execute();
            $team_result = $lekerdezes->get_result();

            if ($team_result->num_rows == 0) {
                Header("Location: ../Frontend/index_v2.php?hiba=invalid_team");
                exit;
            }

        }
        else {
            $team_id = null;
        }

        if ($_SESSION['team_id'] !== null) {
            $lekerdezes = $connection->prepare("SELECT role FROM team_members WHERE user_id = ? AND team_id = ?");
            $lekerdezes->bind_param("ii",  $_SESSION['user_id'], $_SESSION['team_id']);
            $lekerdezes->execute();
            $role_result = $lekerdezes->get_result();
            $role_row = $role_result->fetch_assoc();
            $user_role = $role_row['role'];

            if ($user_role !== 'admin' && $user_role !== 'member') {
                header("Location: ../Frontend/index_v2.php?error=not_allowed");
                exit();
            }
        }

        $lekerdezes = $connection->prepare("SELECT id FROM tasks WHERE user_id = ? AND title = ? AND task = ? AND category_id = ? AND priority_id = ? AND team_id <=> ?");
        $lekerdezes->bind_param("issiii", $_SESSION['user_id'], $title, $toDo, $category, $fontossagi, $team_id);
        $lekerdezes->execute();
        $result = $lekerdezes->get_result();

        if ($result->num_rows > 0) {
            Header("Location: ../Frontend/index_v2.php?hiba=exists");
            exit;
        } else {
            $lekerdezes = $connection->prepare("INSERT INTO tasks (user_id, title, task, category_id, priority_id, team_id) VALUES (?, ?, ?, ?, ?, ?)");
            $lekerdezes->bind_param("issiii", $_SESSION['user_id'], $title, $toDo, $category, $fontossagi, $team_id);
            try {if ($lekerdezes->execute()) {
                header("Location: ../Frontend/index_v2.php?message=success");
                exit();
                }
            } catch (mysqli_sql_exception $exception) {
                header("Location: ../Frontend/index_v2.php?error=error");
                $hiba = "Adatbázis hiba: " . $exception->getMessage();
            }
        }
    }
    Header("Location: ../Frontend/index_v2.php");
    exit;
?>