<?php
    require_once '../Backend/db.php';
    require_once '../Backend/auth.php';

    OnlyLoggedIn();

    if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['task_id'])) {
        header("Location: ../Frontend/index_v2.php?hiba=missing");
        exit;
    }

    $task_id = filter_var($_POST['task_id'], FILTER_VALIDATE_INT);
    if ($task_id === false || $task_id < 1) {
        header("Location: ../Frontend/index_v2.php?hiba=invalid");
        exit;
    }

    $lekerdezes = $connection->prepare("SELECT * FROM tasks WHERE id = ?");
    $lekerdezes->bind_param("i", $task_id);
    $lekerdezes->execute();
    $task = $lekerdezes->get_result()->fetch_assoc();

    if (!$task) {
        header("Location: ../Frontend/index_v2.php?error=error");
        exit;
    }

    if ($task['team_id'] !== null) {
        $team_id = (int)$task['team_id'];
        $lekerdezes = $connection->prepare("SELECT role FROM team_members WHERE user_id = ? AND team_id = ?");
        $lekerdezes->bind_param("ii", $_SESSION['user_id'], $team_id);
        $lekerdezes->execute();
        $membership = $lekerdezes->get_result()->fetch_assoc();

        if (!$membership || !in_array($membership['role'], ['admin', 'member'], true)) {
            header("Location: ../Frontend/index_v2.php?error=not_allowed");
            exit;
        }

        $lekerdezes = $connection->prepare("SELECT id, category_name FROM categories WHERE team_id = ? ORDER BY category_name");
        $lekerdezes->bind_param("i", $team_id);
    } else {
        if ((int)$task['user_id'] !== (int)$_SESSION['user_id']) {
            header("Location: ../Frontend/index_v2.php?error=not_allowed");
            exit;
        }

        $lekerdezes = $connection->prepare("SELECT id, category_name FROM categories WHERE team_id IS NULL AND (user_id = ? OR user_id IS NULL) ORDER BY category_name");
        $lekerdezes->bind_param("i", $_SESSION['user_id']);
    }

    $lekerdezes->execute();
    $categories = $lekerdezes->get_result();
    $taskTitle = $task['title'] !== '' ? $task['title'] : $task['task'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ToDo szerkesztése</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="modal" style="margin: 40px auto;">
        <div class="modal-header">
            <h1>ToDo szerkesztése</h1>
        </div>
        <form action="../Backend/saveEdit.php" method="POST">
            <input type="hidden" name="task_id" value="<?= intval($task['id']) ?>">
            <label for="titleInput">ToDo címe:</label>
            <input type="text" id="titleInput" name="titleInput" maxlength="150" class="form-control" value="<?= htmlspecialchars($taskTitle) ?>" required>
            <br><br>
            <label for="descriptionInput">ToDo leírása:</label>
            <textarea id="descriptionInput" name="descriptionInput" maxlength="500" class="form-control" style="resize: vertical;"><?= htmlspecialchars($task['task']) ?></textarea>
            <br><br>
            <label for="fontossagi">Fontosság:</label>
            <select name="fontossagi" id="fontossagi" class="form-control" required>
                <option value="5" <?= (int)$task['priority_id'] === 5 ? 'selected' : '' ?>>Rendkívül fontos</option>
                <option value="4" <?= (int)$task['priority_id'] === 4 ? 'selected' : '' ?>>Nagyon fontos</option>
                <option value="3" <?= (int)$task['priority_id'] === 3 ? 'selected' : '' ?>>Fontos</option>
                <option value="2" <?= (int)$task['priority_id'] === 2 ? 'selected' : '' ?>>Nem annyira fontos</option>
                <option value="1" <?= (int)$task['priority_id'] === 1 ? 'selected' : '' ?>>Hanyatló</option>
            </select>
            <br><br>
            <label for="category">Kategória:</label>
            <select name="category" id="category" class="form-control" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= intval($category['id']) ?>" <?= (int)$task['category_id'] === (int)$category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <br><br>
            <button type="button" class="btn btn-cancel" onclick="window.location.href='../Frontend/index_v2.php'">Mégse</button>
            <button type="submit" class="btn">Mentés</button>
        </form>
    </main>
</body>
</html>
