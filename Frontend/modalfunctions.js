// Placeholder
function alertPlace() {
    alert("Jelenleg ez a funkció nincs implementálva.");
}
// Kategória létrehozása modal
function openCategoryModal(event) {
    event.preventDefault();
    document.getElementById("categoryModal").classList.add('active');
}
document.getElementById("closeCategoryModal").onclick = function() {
    document.getElementById("categoryModal").classList.remove('active');
}
window.onclick = function(event) {
    if (event.target == document.getElementById("categoryModal")) {
        document.getElementById("categoryModal").classList.remove('active');
    }
}
// Új ToDo létrehozása modal
function openTodoAddModal(event) {
    event.preventDefault();
    document.getElementById("todoAddModal").classList.add('active');
}
document.getElementById("closeTodoAddModal").onclick = function() {
    document.getElementById("todoAddModal").classList.remove('active');
}
window.onclick = function(event) {
    if (event.target == document.getElementById("todoAddModal")) {
        document.getElementById("todoAddModal").classList.remove('active');
    }
}
// Kategória lista modal
function openCategoryListModal(event) {
    event.preventDefault();
    document.getElementById("categoryListModal").classList.add('active');
}
document.getElementById("closeCategoryListModal").onclick = function() {
    document.getElementById("categoryListModal").classList.remove('active');
}
window.onclick = function(event) {
    if (event.target == document.getElementById("categoryListModal")) {
        document.getElementById("categoryListModal").classList.remove('active');
    }
}
// ToDo szerkesztése modal
function openEditTodoModal(taskId, title, description, priorityId, categoryId) {
    document.getElementById("editTaskId").value = taskId;
    document.getElementById("editToDoInput").value = title;
    document.getElementById("editDescriptionInput").value = description;
    document.getElementById("editFontossagi").value = priorityId;
    document.getElementById("editCategory").value = categoryId;
    document.getElementById("editTodoModal").classList.add('active');
}
document.getElementById("closeEditTodoModalBtn").onclick = function() {
    document.getElementById("editTodoModal").classList.remove('active');
}

// ToDo leírás
function openDescriptionModal(event, description) {
    event.preventDefault();
    document.getElementById("descriptionContent").textContent = description;
    document.getElementById("descriptionModal").classList.add('active');
}
function closeDescriptionModalBtn() {
    document.getElementById("descriptionModal").classList.remove('active');
}

function openTaskPlannerModal(event) {
    event.preventDefault();
    closeTaskPlannerResults();
    document.getElementById("taskPlannerModal").classList.add('active');
}

document.getElementById("closeTaskPlannerModal").onclick = closeTaskPlannerModal;
document.getElementById("cancelTaskPlanner").onclick = closeTaskPlannerModal;
document.getElementById("closeTaskPlannerResults").onclick = closeTaskPlannerResults;

function closeTaskPlannerModal() {
    document.getElementById("taskPlannerModal").classList.remove('active');
}

function closeTaskPlannerResults() {
    const panel = document.getElementById("taskPlannerResultsPanel");
    panel.classList.remove('active');
    panel.setAttribute("aria-hidden", "true");
}

document.getElementById("taskPlannerForm").addEventListener("submit", async function (event) {
    event.preventDefault();

    const form = event.currentTarget;
    const submitButton = document.getElementById("submitTaskPlanner");
    const errorMessage = document.getElementById("taskPlannerError");
    submitButton.disabled = true;
    errorMessage.hidden = true;

    try {
        const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            headers: { "Accept": "application/json" }
        });
        if (!(response.headers.get("content-type") || "").includes("application/json")) {
            throw new Error("A munkamenet lejárt vagy a szerver nem adott érvényes választ. Frissítsd az oldalt.");
        }
        const result = await response.json();

        if (!response.ok || !result.success || !Array.isArray(result.tasks)) {
            throw new Error(result.error || "A terv elkészítése nem sikerült.");
        }

        const taskList = document.getElementById("taskPlannerResults");
        taskList.replaceChildren();

        if (result.tasks.length === 0) {
            const emptyMessage = document.createElement("li");
            emptyMessage.className = "card";
            emptyMessage.textContent = "Nem találtunk a megadott időbe illő feladatot.";
            taskList.appendChild(emptyMessage);
        }

        result.tasks.forEach(function (task) {
            const item = document.createElement("li");
            item.className = "card task-planner-card";
            const heading = document.createElement("div");
            heading.className = "task-planner-card-heading";
            const title = document.createElement("strong");
            title.className = "card-title";
            title.textContent = task.title;
            const duration = document.createElement("span");
            duration.className = "tag tag-design";
            duration.textContent = task.minutes + " perc";
            heading.append(title, duration);

            const meta = document.createElement("div");
            meta.className = "task-planner-card-meta";
            const priority = document.createElement("span");
            priority.className = "tag tag-feature";
            priority.textContent = task.priority_name;
            meta.appendChild(priority);
            item.append(heading, meta);

            if (task.reason) {
                const reason = document.createElement("p");
                reason.className = "task-planner-reason";
                reason.textContent = task.reason;
                item.appendChild(reason);
            }
            taskList.appendChild(item);
        });

        document.getElementById("taskPlannerTotal").textContent =
            "Becsült idő: " + result.planned_minutes + " / " + result.budget_minutes + " perc";
        form.reset();
        closeTaskPlannerModal();
        const panel = document.getElementById("taskPlannerResultsPanel");
        panel.classList.add('active');
        panel.setAttribute("aria-hidden", "false");
    } catch (error) {
        errorMessage.textContent = error.message || "A terv elkészítése nem sikerült. Próbáld újra.";
        errorMessage.hidden = false;
    } finally {
        submitButton.disabled = false;
    }
});