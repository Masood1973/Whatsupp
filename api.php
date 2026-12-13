<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, apikey, Authorization, Prefer");
header("Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// APNE HOSTINGER DATABASE KI DETAILS YAHAN LIKHEIN:
$DB_NAME = "u312355846_78e8381a";
$DB_USER = "u312355846_78e8381a";
$DB_PASS = "Masud@10578";

try {
  $pdo = new PDO("mysql:host=localhost;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
  ]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["message" => "DB Connection Error: " . $e->getMessage()]);
  exit;
}

$table = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['table'] ?? '');
if (!in_array($table, ['users_v2', 'messages'])) {
  http_response_code(400);
  echo json_encode(["message" => "Invalid table"]);
  exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $where = [];
  $params = [];
  foreach ($_GET as $k => $v) {
    if (in_array($k, ['table', 'select', 'order', 'limit'])) continue;
    $col = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
    if (strpos($v, 'eq.') === 0) {
      $where[] = "`$col` = ?";
      $params[] = substr($v, 3);
    } elseif (strpos($v, 'like.') === 0) {
      $where[] = "`$col` LIKE ?";
      $params[] = str_replace('*', '%', substr($v, 5));
    } elseif ($k === 'or') {
      $inner = trim($v, '()');
      $parts = explode(',', $inner);
      $orClauses = [];
      foreach ($parts as $p) {
        if (preg_match('/^([a-zA-Z0-9_]+)\.eq\.(.+)$/', $p, $m)) {
          $orClauses[] = "`{$m[1]}` = ?";
          $params[] = $m[2];
        }
      }
      if ($orClauses) $where[] = '(' . implode(' OR ', $orClauses) . ')';
    }
  }
  $sql = "SELECT * FROM `$table`" . ($where ? " WHERE " . implode(" AND ", $where) : "");
  if (!empty($_GET['order']) && preg_match('/^([a-zA-Z0-9_]+)\.(asc|desc)$/i', $_GET['order'], $om)) {
    $sql .= " ORDER BY `{$om[1]}` " . strtoupper($om[2]);
  }
  if (!empty($_GET['limit']) && is_numeric($_GET['limit'])) {
    $sql .= " LIMIT " . intval($_GET['limit']);
  }
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  echo json_encode($stmt->fetchAll());
  exit;
}

if ($method === 'POST') {
  $raw = json_decode(file_get_contents("php://input"), true);
  $rows = isset($raw[0]) ? $raw : [$raw];
  $inserted = [];
  foreach ($rows as $row) {
    if (!is_array($row)) continue;
    $cols = array_map(fn($c) => "`" . preg_replace('/[^a-zA-Z0-9_]/', '', $c) . "`", array_keys($row));
    $qs = array_fill(0, count($cols), '?');
    $stmt = $pdo->prepare("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $qs) . ")");
    $stmt->execute(array_values($row));
    $row['id'] = $pdo->lastInsertId();
    $inserted[] = $row;
  }
  echo json_encode($inserted);
  exit;
}

if ($method === 'DELETE') {
  $where = [];
  $params = [];
  foreach ($_GET as $k => $v) {
    if ($k === 'table') continue;
    $col = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
    if (strpos($v, 'eq.') === 0) {
      $where[] = "`$col` = ?";
      $params[] = substr($v, 3);
    }
  }
  if ($where) {
    $stmt = $pdo->prepare("DELETE FROM `$table` WHERE " . implode(" AND ", $where));
    $stmt->execute($params);
  }
  echo json_encode(["deleted" => true]);
  exit;
}
?>
