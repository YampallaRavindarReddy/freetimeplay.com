<?php
session_start(); require_once 'db.php'; header('Content-Type: application/json; charset=utf-8');
if(!isset($_SESSION['user_id'])){echo json_encode(['success'=>false,'message'=>'Please login first.']);exit;}
$followerId=(int)$_SESSION['user_id'];$followingId=isset($_POST['user_id'])?(int)$_POST['user_id']:0;
if(!$followingId||$followingId===$followerId){echo json_encode(['success'=>false,'message'=>'Invalid user.']);exit;}
try{$pdo->beginTransaction();$s=$pdo->prepare('SELECT id FROM playplay_follows WHERE follower_id=? AND following_id=? LIMIT 1');$s->execute([$followerId,$followingId]);
if($s->fetchColumn()){$q=$pdo->prepare('DELETE FROM playplay_follows WHERE follower_id=? AND following_id=?');$q->execute([$followerId,$followingId]);$following=false;}else{$q=$pdo->prepare('INSERT INTO playplay_follows (follower_id,following_id) VALUES (?,?)');$q->execute([$followerId,$followingId]);$following=true;}
$c=$pdo->prepare('SELECT COUNT(*) FROM playplay_follows WHERE following_id=?');$c->execute([$followingId]);$followers=(int)$c->fetchColumn();$pdo->commit();echo json_encode(['success'=>true,'following'=>$following,'followers_count'=>$followers]);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();echo json_encode(['success'=>false,'message'=>'Unable to update follow status.']);}
