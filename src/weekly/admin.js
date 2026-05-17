/*
  Requirement: Make the "Manage Weekly Breakdown" page interactive.
*/

let weeks = [];
const weekForm = document.getElementById("week-form");
const weekTitleInput = document.getElementById("week-title");
const weekStartDateInput = document.getElementById("week-start-date");
const weekDescriptionTextarea = document.getElementById("week-description");
const weekLinksTextarea = document.getElementById("week-links");
const addWeekButton = document.getElementById("add-week");
const weeksTbody = document.getElementById("weeks-tbody");

function parseLinks(value) {
  return value
    .split("\n")
    .map((line) => line.trim())
    .filter((line) => line.length > 0);
}

function createWeekRow(week) {
  const tr = document.createElement("tr");
  const titleTd = document.createElement("td");
  const startTd = document.createElement("td");
  const descriptionTd = document.createElement("td");
  const actionsTd = document.createElement("td");

  titleTd.textContent = week.title;
  startTd.textContent = week.start_date;
  descriptionTd.textContent = week.description;

  const editBtn = document.createElement("button");
  editBtn.type = "button";
  editBtn.className = "edit-btn";
  editBtn.dataset.id = String(week.id);
  editBtn.textContent = "Edit";

  const deleteBtn = document.createElement("button");
  deleteBtn.type = "button";
  deleteBtn.className = "delete-btn";
  deleteBtn.dataset.id = String(week.id);
  deleteBtn.textContent = "Delete";

  actionsTd.appendChild(editBtn);
  actionsTd.appendChild(deleteBtn);
  tr.appendChild(titleTd);
  tr.appendChild(startTd);
  tr.appendChild(descriptionTd);
  tr.appendChild(actionsTd);

  return tr;
}

function renderTable() {
  if (!weeksTbody) {
    return;
  }
  weeksTbody.innerHTML = "";
  weeks.forEach((week) => {
    weeksTbody.appendChild(createWeekRow(week));
  });
}

async function handleUpdateWeek(id, fields) {
  const response = await fetch("./api/index.php", {
    method: "PUT",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id, ...fields }),
  });

  if (!response.ok) {
    return;
  }

  const json = await response.json();
  if (!json.success) {
    return;
  }

  weeks = weeks.map((week) =>
    week.id === id ? { ...week, ...fields } : week
  );
  renderTable();

  if (weekForm) {
    weekForm.reset();
  }
  if (addWeekButton) {
    addWeekButton.textContent = "Add Week";
    delete addWeekButton.dataset.editId;
  }
}

async function handleAddWeek(event) {
  event.preventDefault();
  if (!weekForm || !addWeekButton) {
    return;
  }

  const title = weekTitleInput?.value.trim() || "";
  const start_date = weekStartDateInput?.value || "";
  const description = weekDescriptionTextarea?.value.trim() || "";
  const links = parseLinks(weekLinksTextarea?.value || "");

  if (!title || !start_date) {
    return;
  }

  const editId = addWeekButton.dataset.editId;
  if (editId) {
    await handleUpdateWeek(Number(editId), { title, start_date, description, links });
    return;
  }

  const response = await fetch("./api/index.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ title, start_date, description, links }),
  });

  if (!response.ok) {
    return;
  }

  const json = await response.json();
  if (!json.success || typeof json.id === "undefined") {
    return;
  }

  weeks.push({ id: Number(json.id), title, start_date, description, links });
  renderTable();

  weekForm.reset();
}

async function handleTableClick(event) {
  const target = event.target;
  const button = target.closest("button");
  if (!button) {
    return;
  }

  if (button.classList.contains("delete-btn")) {
    const id = Number(button.dataset.id);
    if (!id || !confirm("Delete this week?")) {
      return;
    }

    const response = await fetch(`./api/index.php?id=${encodeURIComponent(id)}`, {
      method: "DELETE",
    });

    if (!response.ok) {
      return;
    }

    const json = await response.json();
    if (!json.success) {
      return;
    }

    weeks = weeks.filter((week) => week.id !== id);
    renderTable();
    return;
  }

  if (button.classList.contains("edit-btn")) {
    const id = Number(button.dataset.id);
    const week = weeks.find((entry) => entry.id === id);
    if (!week) {
      return;
    }

    if (weekTitleInput) {
      weekTitleInput.value = week.title;
    }
    if (weekStartDateInput) {
      weekStartDateInput.value = week.start_date;
    }
    if (weekDescriptionTextarea) {
      weekDescriptionTextarea.value = week.description;
    }
    if (weekLinksTextarea) {
      weekLinksTextarea.value = Array.isArray(week.links) ? week.links.join("\n") : "";
    }
    if (addWeekButton) {
      addWeekButton.textContent = "Update Week";
      addWeekButton.dataset.editId = String(id);
    }
  }
}

async function loadAndInitialize() {
  if (!weekForm || !weeksTbody) {
    return;
  }

  const response = await fetch("./api/index.php");
  if (!response.ok) {
    return;
  }

  const json = await response.json();
  weeks = Array.isArray(json.data) ? json.data : [];
  renderTable();

  weekForm.addEventListener("submit", handleAddWeek);
  weeksTbody.addEventListener("click", handleTableClick);
}

loadAndInitialize();
