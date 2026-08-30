<?php
session_start(); require_once 'db.php'; header('Content-Type: application/json; charset=utf-8');
if(!isset($_SESSION['user_id'])){echo json_encode(['success'=>false,'message'=>'Please login first.']);exit;}
$subscriberId=(int)$_SESSION['user_id'];$creatorId=isset($_POST['user_id'])?(int)$_POST['user_id']:0;
if(!$creatorId||$creatorId===$subscriberId){echo json_encode(['success'=>false,'message'=>'Invalid user.']);exit;}
try{$pdo->beginTransaction();$s=$pdo->prepare('SELECT id FROM playplay_subscriptions WHERE subscriber_id=? AND creator_id=? LIMIT 1');$s->execute([$subscriberId,$creatorId]);
if($s->fetchColumn()){$q=$pdo->prepare('DELETE FROM playplay_subscriptions WHERE subscriber_id=? AND creator_id=?');$q->execute([$subscriberId,$creatorId]);$subscribed=false;}else{$q=$pdo->prepare('INSERT INTO playplay_subscriptions (subscriber_id,creator_id) VALUES (?,?)');$q->execute([$subscriberId,$creatorId]);$subscribed=true;}
$c=$pdo->prepare('SELECT COUNT(*) FROM playplay_subscriptions WHERE creator_id=?');$c->execute([$creatorId]);$count=(int)$c->fetchColumn();$pdo->commit();echo json_encode(['success'=>true,'subscribed'=>$subscribed,'subscriber_count'=>$count]);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Unable to update subscription status.']);}
