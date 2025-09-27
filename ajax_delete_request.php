<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!in_array($_SESSION['role'], ['admin','manager'])) {
  echo json_encode(['error'=>'Unauthorized']); exit;
}

$id=intval($_POST['id']??0);
if(!$id){ echo json_encode(['error'=>'Invalid ID']); exit; }

$stmt=$conn->prepare("DELETE FROM materials_request_items WHERE request_id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

$stmt=$conn->prepare("DELETE FROM materials_requests WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

echo json_encode(['success'=>true]);
