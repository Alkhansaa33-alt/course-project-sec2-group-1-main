/*
  Requirement: Populate the weekly detail page and handle the discussion forum.
*/

let currentWeekId = null;
let currentComments = [];

const weekTitle = document.getElementById("week-title");
const weekStartDate = document.getElementById("week-start-date");
const weekDescription = document.getElementById("week-description");
const weekLinksList = document.getElementById("week-links-list");
const commentList = document.getElementById("comment-list");
const commentForm = document.getElementById("comment-form");
const newCommentInput = document.getElementById("new-comment");

function getWeekIdFromURL() {
  const params = new URLSearchParams(window.location.search);
  return params.get("id");
}

function renderWeekDetails(week) {
  if (!weekTitle || !weekStartDate || !weekDescription || !weekLinksList) {
    return;
  }

  weekTitle.textContent = week.title;
  weekStartDate.textContent = `Starts on: ${week.start_date}`;
  weekDescription.textContent = week.description;
  weekLinksList.innerHTML = "";

  const links = Array.isArray(week.links) ? week.links : [];
  links.forEach((url) => {
    const li = document.createElement("li");
    const anchor = document.createElement("a");
    anchor.href = url;
    anchor.textContent = url;
    anchor.target = "_blank";
    anchor.rel = "noopener noreferrer";
    li.appendChild(anchor);
    weekLinksList.appendChild(li);
  });
}

function createCommentArticle(comment) {
  const article = document.createElement("article");
  const text = document.createElement("p");
  const footer = document.createElement("footer");

  text.textContent = comment.text;
  footer.textContent = `Posted by: ${comment.author}`;

  article.appendChild(text);
  article.appendChild(footer);
  return article;
}

function renderComments() {
  if (!commentList) {
    return;
  }

  commentList.innerHTML = "";
  currentComments.forEach((comment) => {
    commentList.appendChild(createCommentArticle(comment));
  });
}

async function handleAddComment(event) {
  event.preventDefault();

  if (!newCommentInput) {
    return;
  }

  const weekId = Number(currentWeekId || getWeekIdFromURL() || 0);

  const commentText = newCommentInput.value.trim();
  if (!commentText) {
    return;
  }

  const response = await fetch("./api/index.php?action=comment", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      week_id: Number(currentWeekId),
      author: "Student",
      text: commentText,
    }),
  });

  if (!response.ok) {
    return;
  }

  const json = await response.json();
  if (!json.success || !json.data) {
    return;
  }

  currentComments.push(json.data);
  renderComments();
  newCommentInput.value = "";
}

async function initializePage() {
  currentWeekId = getWeekIdFromURL();

  if (!currentWeekId) {
    if (weekTitle) {
      weekTitle.textContent = "Week not found.";
    }
    return;
  }

  const weekUrl = `./api/index.php?id=${encodeURIComponent(currentWeekId)}`;
  const commentsUrl = `./api/index.php?action=comments&week_id=${encodeURIComponent(currentWeekId)}`;

  const [weekResponse, commentsResponse] = await Promise.all([
    fetch(weekUrl),
    fetch(commentsUrl),
  ]);

  if (!weekResponse.ok) {
    if (weekTitle) {
      weekTitle.textContent = "Week not found.";
    }
    return;
  }

  const [weekJson, commentsJson] = await Promise.all([
    weekResponse.json(),
    commentsResponse.json().catch(() => ({ success: false, data: [] })),
  ]);

  if (!weekJson.success || !weekJson.data) {
    if (weekTitle) {
      weekTitle.textContent = "Week not found.";
    }
    return;
  }

  currentComments = Array.isArray(commentsJson.data) ? commentsJson.data : [];
  renderWeekDetails(weekJson.data);
  renderComments();

  if (commentForm) {
    commentForm.addEventListener("submit", handleAddComment);
  }
}

initializePage();
