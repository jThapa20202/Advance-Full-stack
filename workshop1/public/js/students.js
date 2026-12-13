const studentList = document.getElementById("student-list");
const searchInput = document.getElementById("student-search");
const tableBody = studentList.querySelector("tbody");
const modal = document.getElementById("student-delete-modal");
const modalTitle = document.getElementById("student-delete-title");
const modalBody = modal.querySelector(".modal-body");

const state = {
    searchTimeoutId: null,
    searchController: null,
    modalController: null,
    deleteButton: null,
    deleting: false,
};

searchInput.addEventListener("input", () => {
    clearTimeout(state.searchTimeoutId);
    state.searchController?.abort();
    state.searchController = null;
    state.searchTimeoutId = setTimeout(searchStudents, 300);
});

async function searchStudents() {
    const controller = new AbortController();
    state.searchController = controller;
    const params = new URLSearchParams({ search: searchInput.value });

    try {
        const response = await fetch(`${studentList.dataset.indexUrl}?${params}`, {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            signal: controller.signal,
        });

        if (!response.ok) {
            throw new Error("Student search failed");
        }

        const students = await response.json();

        if (state.searchController === controller) {
            renderStudents(students);
        }
    } catch (error) {
        if (error.name !== "AbortError" && state.searchController === controller) {
            renderSearchError();
        }
    } finally {
        if (state.searchController === controller) {
            state.searchController = null;
        }
    }
}

function renderStudents(students) {
    tableBody.replaceChildren();

    if (students.length === 0) {
        appendMessageRow("No students found. Try a different search term.");
        return;
    }

    for (const student of students) {
        const row = document.createElement("tr");
        row.dataset.studentId = student.id;
        appendCell(row, student.id);
        appendCell(row, student.name);
        appendCell(row, student.email);
        appendCell(row, student.phone);

        const actions = document.createElement("td");
        actions.append(createLink("View", studentUrl(studentList.dataset.showUrlTemplate, student.id)));

        if (studentList.dataset.canManage === "true") {
            actions.append(document.createTextNode(" "));
            actions.append(createLink("Edit", studentUrl(studentList.dataset.editUrlTemplate, student.id)));
            actions.append(document.createTextNode(" "));

            const deleteButton = document.createElement("button");
            deleteButton.type = "button";
            deleteButton.textContent = "Delete";
            deleteButton.dataset.openDelete = "";
            deleteButton.dataset.studentId = student.id;
            deleteButton.dataset.confirmationUrl = studentUrl(
                studentList.dataset.deleteConfirmationUrlTemplate,
                student.id,
            );
            actions.append(deleteButton);
        }

        row.append(actions);
        tableBody.append(row);
    }
}

function appendCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value ?? "";
    row.append(cell);
}

function appendMessageRow(message) {
    const row = document.createElement("tr");
    const cell = document.createElement("td");
    cell.colSpan = 5;
    cell.textContent = message;
    row.append(cell);
    tableBody.append(row);
}

function renderSearchError() {
    tableBody.replaceChildren();
    appendMessageRow("Could not load students. Please try again.");
}

function createLink(label, href) {
    const link = document.createElement("a");
    link.textContent = label;
    link.href = href;
    return link;
}

function studentUrl(template, id) {
    return template.replace("STUDENT_ID_PLACEHOLDER", encodeURIComponent(id));
}

document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-open-delete]");

    if (button) {
        openDeleteModal(button);
        return;
    }

    if (event.target.closest("[data-modal-close]") || event.target === modal) {
        closeModal();
    }
});

async function openDeleteModal(button) {
    state.modalController?.abort();
    state.modalController = new AbortController();
    state.deleteButton = button;
    modalTitle.textContent = "Confirm deletion";
    modalBody.textContent = "Loading...";

    if (!modal.open) {
        modal.showModal();
    }

    const controller = state.modalController;

    try {
        const response = await fetch(button.dataset.confirmationUrl, {
            headers: {
                Accept: "text/html",
                "X-Requested-With": "XMLHttpRequest",
            },
            signal: controller.signal,
        });

        if (!response.ok) {
            throw new Error("Could not load confirmation");
        }

        const confirmation = await response.text();

        if (state.modalController === controller) {
            modalBody.innerHTML = confirmation;
        }
    } catch (error) {
        if (error.name !== "AbortError" && state.modalController === controller) {
            modalBody.textContent = "Failed to load the delete confirmation. Please try again.";
        }
    }
}

function closeModal() {
    if (!state.deleting && modal.open) {
        modal.close();
    }
}

modal.addEventListener("cancel", (event) => {
    if (state.deleting) {
        event.preventDefault();
    }
});

modal.addEventListener("close", () => {
    if (!state.deleting) {
        state.modalController?.abort();
        state.modalController = null;
    }
});

modalBody.addEventListener("submit", async (event) => {
    const form = event.target.closest("#delete-confirmation");

    if (!form) {
        return;
    }

    event.preventDefault();

    const button = form.querySelector('button[type="submit"]');
    const errorMessage = form.querySelector(".delete-error");
    const token = form.querySelector('input[name="_token"]').value;
    state.deleting = true;
    button.disabled = true;
    button.textContent = "Deleting...";
    errorMessage.hidden = true;

    try {
        const response = await fetch(form.action, {
            method: "DELETE",
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-TOKEN": token,
            },
        });

        if (!response.ok) {
            throw new Error("Student deletion failed");
        }

        const studentId = state.deleteButton?.dataset.studentId;
        const row = Array.from(tableBody.rows).find(
            (tableRow) => tableRow.dataset.studentId === studentId,
        );
        row?.remove();

        if (tableBody.rows.length === 0) {
            appendMessageRow("No students found.");
        }

        modal.close();
    } catch {
        errorMessage.textContent = "Could not delete the student. Please try again.";
        errorMessage.hidden = false;
        button.disabled = false;
        button.textContent = "Yes, Delete";
    } finally {
        state.deleting = false;
    }
});
