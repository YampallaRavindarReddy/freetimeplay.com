<?php
session_start(); require_once 'db.php'; header('Content-Type: application/json; charset=utf-8');
if(!isset($_SESSION['user_id'])){echo json_encode(['success'=>false,'message'=>'Please login first.']);exit;}
$userId=(int)$_SESSION['user_id'];$postId=isset($_POST['post_id'])?(int)$_POST['post_id']:0;$text=trim($_POST['comment_text']??'');
if(!$postId||$text===''){echo json_encode(['success'=>false,'message'=>'Comment is required.']);exit;}
$text=mb_substr($text,0,2000);
try{$q=$pdo->prepare('INSERT INTO playplay_comments (user_id,post_id,comment_text) VALUES (?,?,?)');$q->execute([$userId,$postId,$text]);$id=(int)$pdo->lastInsertId();$u=$pdo->prepare('SELECT username,avatar_url FROM playplay_users WHERE id=? LIMIT 1');$u->execute([$userId]);$user=$u->fetch(PDO::FETCH_ASSOC)?:[];echo json_encode(['success'=>true,'comment'=>['id'=>$id,'username'=>$user['username']??'','avatar_url'=>$user['avatar_url']??'','comment_text'=>$text]]);}catch(Throwable $e){echo json_encode(['success'=>false,'message'=>'Unable to post comment.']);}
