/*
  Requirement: Populate the "Weekly Course Breakdown" list page.
*/

const weekListSection = document.getElementById("week-list-section");

function createWeekArticle(week) {
  const article = document.createElement("article");
  const title = document.createElement("h2");
  const start = document.createElement("p");
  const description = document.createElement("p");
  const link = document.createElement("a");

  title.textContent = week.title;
  start.textContent = `Starts on: ${week.start_date}`;
  description.textContent = week.description;
  link.href = `details.html?id=${encodeURIComponent(week.id)}`;
  link.textContent = "View Details & Discussion";

  article.appendChild(title);
  article.appendChild(start);
  article.appendChild(description);
  article.appendChild(link);

  return article;
}

async function loadWeeks() {
  if (!weekListSection) {
    return;
  }

  const response = await fetch("./api/index.php");
  if (!response.ok) {
    return;
  }

  const json = await response.json();
  if (!json.success || !Array.isArray(json.data)) {
    return;
  }

  weekListSection.innerHTML = "";
  json.data.forEach((week) => {
    weekListSection.appendChild(createWeekArticle(week));
  });
}

loadWeeks();
