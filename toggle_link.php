<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Please login first.']); exit; }
$userId=(int)$_SESSION['user_id']; $postId=isset($_POST['post_id'])?(int)$_POST['post_id']:0;
if (!$postId) { echo json_encode(['success'=>false,'message'=>'Invalid post.']); exit; }
try {
 $pdo->beginTransaction();
 $s=$pdo->prepare('SELECT id FROM playplay_posts WHERE id=? LIMIT 1'); $s->execute([$postId]);
 if (!$s->fetchColumn()) throw new Exception('Post not found.');
 $s=$pdo->prepare('SELECT id FROM playplay_post_links WHERE user_id=? AND post_id=? LIMIT 1'); $s->execute([$userId,$postId]);
 if ($s->fetchColumn()) { $d=$pdo->prepare('DELETE FROM playplay_post_links WHERE user_id=? AND post_id=?'); $d->execute([$userId,$postId]); $linked=false; }
 else { $i=$pdo->prepare('INSERT INTO playplay_post_links (user_id,post_id) VALUES (?,?)'); $i->execute([$userId,$postId]); $linked=true; }
 $c=$pdo->prepare('SELECT COUNT(*) FROM playplay_post_links WHERE post_id=?'); $c->execute([$postId]); $count=(int)$c->fetchColumn();
 $pdo->commit(); echo json_encode(['success'=>true,'linked'=>$linked,'link_count'=>$count]);
} catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); echo json_encode(['success'=>false,'message'=>'Unable to update link.']); }
