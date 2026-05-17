<?php
/**
 * Weekly Course Breakdown API
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../common/db.php';
$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true);
if (!is_array($data)) {
    $data = [];
}
$action = $_GET['action'] ?? null;
$id = $_GET['id'] ?? null;
$weekId = $_GET['week_id'] ?? null;
$commentId = $_GET['comment_id'] ?? null;

try {
    if ($method === 'GET') {
        if ($action === 'comments') {
            getCommentsByWeek($db, $weekId);
        } elseif ($id !== null) {
            getWeekById($db, $id);
        } else {
            getAllWeeks($db);
        }
    } elseif ($method === 'POST') {
        if ($action === 'comment') {
            createComment($db, $data);
        } else {
            createWeek($db, $data);
        }
    } elseif ($method === 'PUT') {
        updateWeek($db, $data);
    } elseif ($method === 'DELETE') {
        if ($action === 'delete_comment') {
            deleteComment($db, $commentId);
        } elseif ($id !== null) {
            deleteWeek($db, $id);
        } else {
            sendResponse(['success' => false, 'message' => 'Missing id parameter'], 400);
        }
    } else {
        sendResponse(['success' => false, 'message' => 'Method Not Allowed'], 405);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    sendResponse(['success' => false, 'message' => 'Internal Server Error'], 500);
} catch (Exception $e) {
    error_log($e->getMessage());
    sendResponse(['success' => false, 'message' => 'Internal Server Error'], 500);
}

function sendResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

function getAllWeeks(PDO $db): void
{
    $allowedSort = ['title', 'start_date'];
    $sort = $_GET['sort'] ?? 'start_date';
    if (!in_array($sort, $allowedSort, true)) {
        $sort = 'start_date';
    }

    $order = strtolower($_GET['order'] ?? 'asc');
    if (!in_array($order, ['asc', 'desc'], true)) {
        $order = 'asc';
    }

    $search = trim((string) ($_GET['search'] ?? ''));
    $sql = 'SELECT id, title, start_date, description, links, created_at FROM weeks';
    if ($search !== '') {
        $sql .= ' WHERE title LIKE :search OR description LIKE :search';
    }
    $sql .= " ORDER BY {$sort} {$order}";

    $stmt = $db->prepare($sql);
    if ($search !== '') {
        $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
    }
    $stmt->execute();
    $weeks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($weeks as &$week) {
        $week['links'] = json_decode($week['links'], true) ?? [];
    }

    sendResponse(['success' => true, 'data' => $weeks]);
}

function getWeekById(PDO $db, $id): void
{
    if ($id === null || !is_numeric($id)) {
        sendResponse(['success' => false, 'message' => 'Invalid week id'], 400);
    }

    $stmt = $db->prepare('SELECT id, title, start_date, description, links, created_at FROM weeks WHERE id = ?');
    $stmt->execute([(int) $id]);
    $week = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$week) {
        sendResponse(['success' => false, 'message' => 'Week not found'], 404);
    }

    $week['links'] = json_decode($week['links'], true) ?? [];
    sendResponse(['success' => true, 'data' => $week]);
}

function createWeek(PDO $db, array $data): void
{
    $title = trim((string) ($data['title'] ?? ''));
    $start_date = trim((string) ($data['start_date'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $links = $data['links'] ?? [];

    if ($title === '' || $start_date === '') {
        sendResponse(['success' => false, 'message' => 'title and start_date are required'], 400);
    }

    $date = DateTime::createFromFormat('Y-m-d', $start_date);
    if (!$date || $date->format('Y-m-d') !== $start_date) {
        sendResponse(['success' => false, 'message' => 'Invalid start_date format'], 400);
    }

    if (!is_array($links)) {
        $links = [];
    }

    $stmt = $db->prepare('INSERT INTO weeks (title, start_date, description, links) VALUES (?, ?, ?, ?)');
    $result = $stmt->execute([$title, $start_date, $description, json_encode($links)]);

    if ($result && $stmt->rowCount() > 0) {
        sendResponse(['success' => true, 'message' => 'Week created', 'id' => (int) $db->lastInsertId()], 201);
    }

    sendResponse(['success' => false, 'message' => 'Failed to create week'], 500);
}

function updateWeek(PDO $db, array $data): void
{
    $id = $data['id'] ?? null;
    if ($id === null || !is_numeric($id)) {
        sendResponse(['success' => false, 'message' => 'Invalid id'], 400);
    }

    $id = (int) $id;
    $stmt = $db->prepare('SELECT id FROM weeks WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        sendResponse(['success' => false, 'message' => 'Week not found'], 404);
    }

    $fields = [];
    $params = [];

    if (array_key_exists('title', $data)) {
        $fields[] = 'title = ?';
        $params[] = trim((string) $data['title']);
    }
    if (array_key_exists('start_date', $data)) {
        $start_date = trim((string) $data['start_date']);
        $date = DateTime::createFromFormat('Y-m-d', $start_date);
        if (!$date || $date->format('Y-m-d') !== $start_date) {
            sendResponse(['success' => false, 'message' => 'Invalid start_date'], 400);
        }
        $fields[] = 'start_date = ?';
        $params[] = $start_date;
    }
    if (array_key_exists('description', $data)) {
        $fields[] = 'description = ?';
        $params[] = trim((string) $data['description']);
    }
    if (array_key_exists('links', $data)) {
        $links = is_array($data['links']) ? $data['links'] : [];
        $fields[] = 'links = ?';
        $params[] = json_encode($links);
    }

    if (empty($fields)) {
        sendResponse(['success' => false, 'message' => 'No fields to update'], 400);
    }

    $sql = 'UPDATE weeks SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $params[] = $id;
    $stmt = $db->prepare($sql);
    $result = $stmt->execute($params);

    if ($result) {
        sendResponse(['success' => true, 'message' => 'Week updated']);
    }

    sendResponse(['success' => false, 'message' => 'Failed to update week'], 500);
}

function deleteWeek(PDO $db, $id): void
{
    if ($id === null || !is_numeric($id)) {
        sendResponse(['success' => false, 'message' => 'Invalid id'], 400);
    }

    $id = (int) $id;
    $stmt = $db->prepare('SELECT id FROM weeks WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        sendResponse(['success' => false, 'message' => 'Week not found'], 404);
    }

    $stmt = $db->prepare('DELETE FROM weeks WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        sendResponse(['success' => true, 'message' => 'Week deleted']);
    }

    sendResponse(['success' => false, 'message' => 'Failed to delete week'], 500);
}

function getCommentsByWeek(PDO $db, $weekId): void
{
    if ($weekId === null || !is_numeric($weekId)) {
        sendResponse(['success' => false, 'message' => 'Invalid week_id'], 400);
    }

    $stmt = $db->prepare('SELECT id, week_id, author, text, created_at FROM comments_week WHERE week_id = ? ORDER BY created_at ASC');
    $stmt->execute([(int) $weekId]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    sendResponse(['success' => true, 'data' => $comments]);
}

function createComment(PDO $db, array $data): void
{
    $week_id = $data['week_id'] ?? null;
    $author = trim((string) ($data['author'] ?? ''));
    $text = trim((string) ($data['text'] ?? ''));

    if ($week_id === null || !is_numeric($week_id) || $author === '' || $text === '') {
        sendResponse(['success' => false, 'message' => 'week_id, author, and text are required'], 400);
    }

    $week_id = (int) $week_id;
    $stmt = $db->prepare('SELECT id FROM weeks WHERE id = ?');
    $stmt->execute([$week_id]);
    if (!$stmt->fetch()) {
        sendResponse(['success' => false, 'message' => 'Week not found'], 404);
    }

    $stmt = $db->prepare('INSERT INTO comments_week (week_id, author, text) VALUES (?, ?, ?)');
    $result = $stmt->execute([$week_id, $author, $text]);

    if ($result && $stmt->rowCount() > 0) {
        $commentId = (int) $db->lastInsertId();
        $commentStmt = $db->prepare('SELECT id, week_id, author, text, created_at FROM comments_week WHERE id = ?');
        $commentStmt->execute([$commentId]);
        $comment = $commentStmt->fetch(PDO::FETCH_ASSOC);
        sendResponse(['success' => true, 'message' => 'Comment created', 'id' => $commentId, 'data' => $comment], 201);
    }

    sendResponse(['success' => false, 'message' => 'Failed to create comment'], 500);
}

function deleteComment(PDO $db, $commentId): void
{
    if ($commentId === null || !is_numeric($commentId)) {
        sendResponse(['success' => false, 'message' => 'Invalid comment_id'], 400);
    }

    $commentId = (int) $commentId;
    $stmt = $db->prepare('SELECT id FROM comments_week WHERE id = ?');
    $stmt->execute([$commentId]);
    if (!$stmt->fetch()) {
        sendResponse(['success' => false, 'message' => 'Comment not found'], 404);
    }

    $stmt = $db->prepare('DELETE FROM comments_week WHERE id = ?');
    $stmt->execute([$commentId]);

    if ($stmt->rowCount() > 0) {
        sendResponse(['success' => true, 'message' => 'Comment deleted']);
    }

    sendResponse(['success' => false, 'message' => 'Failed to delete comment'], 500);
}
