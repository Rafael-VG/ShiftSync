import { apiRequest } from "./api.js";

const roleForm = document.getElementById("roleForm");
const roleTable = document.getElementById("roleTable");

const assignRoleForm = document.getElementById("assignRoleForm");
const employeeRoleTable = document.getElementById("employeeRoleTable");

const employeeSelect = document.getElementById("roleEmployeeSelect");
const roleSelect = document.getElementById("employeeRoleSelect");
const shiftRoleSelect = document.getElementById("shiftRoleSelect");

// Retrieve and display all roles.
export async function loadRoles() {

    const roles = await apiRequest("getRoles");

    roleTable.textContent = "";

    for (const role of roles) {

        const row = document.createElement("tr");

        const name = document.createElement("td");
        name.textContent = role.name;

        const actions = document.createElement("td");

        const editButton = document.createElement("button");
        editButton.textContent = "Edit";

        editButton.addEventListener("click", function () {
            roleForm.elements["id"].value = role.id;
            roleForm.elements["name"].value = role.name;
        });

        const deleteButton = document.createElement("button");
        deleteButton.textContent = "Delete";

        deleteButton.addEventListener("click", function () {
            deleteRole(role.id);
        });

        actions.appendChild(editButton);
        actions.appendChild(deleteButton);

        row.appendChild(name);
        row.appendChild(actions);

        roleTable.appendChild(row);
    }

    loadRoleOptions(roles);
}

// Populate role dropdown menus.
function loadRoleOptions(roles) {

    const selects = [roleSelect, shiftRoleSelect];

    for (const select of selects) {

        const previousValue = select.value;

        select.textContent = "";

        const placeholder = document.createElement("option");

        placeholder.value = "";
        placeholder.textContent = "Select a role";

        select.appendChild(placeholder);

        for (const role of roles) {

            const option = document.createElement("option");

            option.value = role.id;
            option.textContent = role.name;

            select.appendChild(option);

            if (option.value === previousValue) {
                option.selected = true;
            }
        }
    }
}

// Create or update a role.
async function saveRole(event) {

    event.preventDefault();

    const id = roleForm.elements["id"].value;

    const data = {
        name: roleForm.elements["name"].value
    };

    try {

        let result;

        if (id === "") {

            result = await apiRequest("createRole", "POST", data);

        } else {

            data.id = id;

            result = await apiRequest("updateRole", "PUT", data);
        }

        roleForm.reset();

        await loadRoles();
        await loadEmployeeRoles();

        showRoleMessage(result.message);

    } catch (error) {

        showRoleMessage(error.message, true);
    }
}

// Delete a role.
async function deleteRole(id) {

    if (!confirm("Delete this role and its associated shifts?")) {
        return;
    }

    try {

        const result = await apiRequest("deleteRole", "DELETE", {
            id: id
        });

        roleForm.reset();

        await loadRoles();
        await loadEmployeeRoles();

        showRoleMessage(result.message);

    } catch (error) {

        showRoleMessage(error.message, true);
    }
}

// Retrieve roles assigned to the selected employee.
export async function loadEmployeeRoles() {

    employeeRoleTable.textContent = "";

    const employeeId = employeeSelect.value;

    if (employeeId === "") {
        return;
    }

    const roles = await apiRequest("getEmployeeRoles", "GET", {
        employee_id: employeeId
    });

    for (const role of roles) {

        const row = document.createElement("tr");

        const name = document.createElement("td");
        name.textContent = role.name;

        const actions = document.createElement("td");

        const removeButton = document.createElement("button");
        removeButton.textContent = "Remove";

        removeButton.addEventListener("click", function () {
            removeRole(employeeId, role.id);
        });

        actions.appendChild(removeButton);

        row.appendChild(name);
        row.appendChild(actions);

        employeeRoleTable.appendChild(row);
    }
}

// Assign a role to an employee.
async function assignRole(event) {

    event.preventDefault();

    const data = {
        employee_id: employeeSelect.value,
        role_id: roleSelect.value
    };

    try {

        const result = await apiRequest("assignRole", "POST", data);

        await loadEmployeeRoles();

        showRoleMessage(result.message);

    } catch (error) {

        showRoleMessage(error.message, true);
    }
}

// Remove an employee qualification.
async function removeRole(employeeId, roleId) {

    try {

        const result = await apiRequest("removeRole", "DELETE", {
            employee_id: employeeId,
            role_id: roleId
        });

        await loadEmployeeRoles();

        showRoleMessage(result.message);

    } catch (error) {

        showRoleMessage(error.message, true);
    }
}

function showRoleMessage(message, isError = false) {

    const output = document.getElementById("message");

    output.textContent = message;

    if (isError) {
        output.className = "error";
    } else {
        output.className = "success";
    }
}

// Clear role information when logging out.
export function clearRoles() {

    roleForm.reset();
    assignRoleForm.reset();

    roleTable.textContent = "";
    employeeRoleTable.textContent = "";

    roleSelect.textContent = "";
    shiftRoleSelect.textContent = "";
}

roleForm.addEventListener("submit", saveRole);
assignRoleForm.addEventListener("submit", assignRole);

roleForm.addEventListener("reset", function () {
    roleForm.elements["id"].value = "";
});

employeeSelect.addEventListener("change", async function () {

    try {
        await loadEmployeeRoles();
    } catch (error) {
        showRoleMessage(error.message, true);
    }
});