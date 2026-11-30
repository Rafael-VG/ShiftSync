import { apiRequest } from "./api.js";

const availabilityForm = document.getElementById("availabilityForm");
const availabilityTable = document.getElementById("availabilityTable");

const employeeSelect = document.getElementById("availabilityEmployeeSelect");

const days = [
    "Sunday", "Monday", "Tuesday", "Wednesday",
    "Thursday", "Friday", "Saturday"
];

// Retrieve and display employee availability.
export async function loadAvailability() {

    availabilityTable.textContent = "";

    const employeeId = employeeSelect.value;

    if (employeeId === "") {
        return;
    }

    const records = await apiRequest("getAvailability", "GET", {
        employee_id: employeeId
    });

    if (employeeSelect.value !== employeeId) {
        return;
    }

    for (const record of records) {

        const row = document.createElement("tr");

        const values = [
            days[record.day_of_week],
            record.start_time.substring(0, 5),
            record.end_time.substring(0, 5)
        ];

        for (const value of values) {

            const cell = document.createElement("td");
            cell.textContent = value;
            row.appendChild(cell);
        }

        const actions = document.createElement("td");

        const editButton = document.createElement("button");
        editButton.textContent = "Edit";

        editButton.addEventListener("click", function () {
            editAvailability(record);
        });

        const deleteButton = document.createElement("button");
        deleteButton.textContent = "Delete";

        deleteButton.addEventListener("click", function () {
            deleteAvailability(record.id);
        });

        actions.appendChild(editButton);
        actions.appendChild(deleteButton);

        row.appendChild(actions);
        availabilityTable.appendChild(row);
    }
}

// Create or update availability.
async function saveAvailability(event) {

    event.preventDefault();

    const id = availabilityForm.elements["id"].value;

    const data = {
        employee_id: employeeSelect.value,
        day_of_week: availabilityForm.elements["day_of_week"].value,
        start_time: availabilityForm.elements["start_time"].value,
        end_time: availabilityForm.elements["end_time"].value
    };

    try {

        let result;

        if (id === "") {

            result = await apiRequest(
                "createAvailability", "POST", data
            );

        } else {

            data.id = id;

            result = await apiRequest(
                "updateAvailability", "PUT", data
            );
        }

        resetAvailabilityForm();

        await loadAvailability();

        showAvailabilityMessage(result.message);

    } catch (error) {

        showAvailabilityMessage(error.message, true);
    }
}

// Fill the form with existing availability.
function editAvailability(record) {

    availabilityForm.elements["id"].value = record.id;

    availabilityForm.elements["day_of_week"].value =
        record.day_of_week;

    availabilityForm.elements["start_time"].value =
        record.start_time.substring(0, 5);

    availabilityForm.elements["end_time"].value =
        record.end_time.substring(0, 5);
}

// Delete an availability record.
async function deleteAvailability(id) {

    if (!confirm("Delete this availability?")) {
        return;
    }

    try {

        const result = await apiRequest(
            "deleteAvailability", "DELETE", { id: id }
        );

        resetAvailabilityForm();

        await loadAvailability();

        showAvailabilityMessage(result.message);

    } catch (error) {

        showAvailabilityMessage(error.message, true);
    }
}

// Clear the fields without changing the selected employee.
export function resetAvailabilityForm() {

    availabilityForm.elements["id"].value = "";
    availabilityForm.elements["day_of_week"].value = "0";
    availabilityForm.elements["start_time"].value = "";
    availabilityForm.elements["end_time"].value = "";
}

function showAvailabilityMessage(message, isError = false) {

    const output = document.getElementById("message");

    output.textContent = message;

    if (isError) {
        output.className = "error";
    } else {
        output.className = "success";
    }
}

// Clear availability information on logout.
export function clearAvailability() {

    resetAvailabilityForm();

    employeeSelect.value = "";
    availabilityTable.textContent = "";
}

availabilityForm.addEventListener("submit", saveAvailability);

availabilityForm.addEventListener("reset", function (event) {

    event.preventDefault();

    resetAvailabilityForm();
});

employeeSelect.addEventListener("change", async function () {

    resetAvailabilityForm();

    try {

        await loadAvailability();

    } catch (error) {

        showAvailabilityMessage(error.message, true);
    }
});