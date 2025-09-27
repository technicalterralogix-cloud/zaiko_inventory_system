<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (!in_array($_SESSION['role'], ['admin','manager'])) {
  echo json_encode(['error'=>'Unauthorized']); exit;
}

$id=intval($_POST['id']??0);
if(!$id || !isset($_POST['quantity'])){ echo json_encode(['error'=>'Invalid data']); exit; }

foreach($_POST['quantity'] as $item_id=>$qty){
  $qty=intval($qty);
  if($qty<1) continue;
  $stmt=$conn->prepare("UPDATE materials_request_items SET quantity=? WHERE request_id=? AND item_id=?");
  $stmt->bind_param("iii",$qty,$id,$item_id);
  $stmt->execute();
}

echo json_encode(['success'=>true]);
