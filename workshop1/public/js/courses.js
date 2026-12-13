const courseList = document.getElementById("course-list");
const tableBody = courseList.querySelector("tbody");
const modal = document.getElementById("course-delete-modal");
const modalTitle = document.getElementById("course-delete-title");
const modalBody = modal.querySelector(".modal-body");

let modalController = null;
let deleting = false;

document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-open-delete]");

    if (button && courseList.contains(button)) {
        openDeleteModal(button);
        return;
    }

    if (event.target.closest("[data-modal-close]") || event.target === modal) {
        closeModal();
    }
});

async function openDeleteModal(button) {
    modalController?.abort();
    modalController = new AbortController();
    modalTitle.textContent = "Confirm deletion";
    modalBody.textContent = "Loading...";

    if (!modal.open) {
        modal.showModal();
    }

    const controller = modalController;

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

        if (modalController === controller) {
            modalBody.innerHTML = confirmation;
        }
    } catch (error) {
        if (error.name !== "AbortError" && modalController === controller) {
            modalBody.textContent = "Failed to load the delete confirmation. Please try again.";
        }
    }
}

function closeModal() {
    if (!deleting && modal.open) {
        modal.close();
    }
}

modal.addEventListener("cancel", (event) => {
    if (deleting) {
        event.preventDefault();
    }
});

modal.addEventListener("close", () => {
    if (!deleting) {
        modalController?.abort();
        modalController = null;
    }
});

modalBody.addEventListener("submit", async (event) => {
    const form = event.target.closest("#course-delete-confirmation");

    if (!form) {
        return;
    }

    event.preventDefault();

    const button = form.querySelector('button[type="submit"]');
    const errorMessage = form.querySelector(".delete-error");
    const token = form.querySelector('input[name="_token"]').value;
    deleting = true;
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
            throw new Error("Course deletion failed");
        }

        const courseId = form.dataset.courseId;
        const row = Array.from(tableBody.rows).find(
            (tableRow) => tableRow.dataset.courseId === courseId,
        );
        row?.remove();

        if (tableBody.rows.length === 0) {
            const emptyRow = document.createElement("tr");
            const emptyCell = document.createElement("td");
            emptyCell.colSpan = 7;
            emptyCell.textContent = "No courses found.";
            emptyRow.append(emptyCell);
            tableBody.append(emptyRow);
        }

        modal.close();
    } catch {
        errorMessage.textContent = "Could not delete the course. Please try again.";
        errorMessage.hidden = false;
        button.disabled = false;
        button.textContent = "Yes, Delete";
    } finally {
        deleting = false;
    }
});
