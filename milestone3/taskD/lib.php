<?php
declare(strict_types=1);
session_start();
function db():PDO{static $p;if(!$p){$c=require __DIR__.'/config.php';$p=new PDO($c['dsn'],$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}return $p;}
function h(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrf():string{return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function user():array{$id=(int)($_SESSION['user']??10);$q=db()->prepare('SELECT UserID,DisplayName,Role,Status FROM `User` WHERE UserID=?');$q->execute([$id]);return $q->fetch()?:throw new RuntimeException('Load Task C data first.');}
function guard(array $u,bool $admin=false):void{if($u['Status']!=='active'||($admin&&$u['Role']!=='admin'))throw new RuntimeException('Access denied.');}
function post():void{if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($_SESSION['csrf']??'',(string)($_POST['csrf']??'')))throw new RuntimeException('Invalid request token.');}
function go(string $url):never{header('Location: '.$url);exit;}
function money($v):string{return '$'.number_format((float)$v,2);}
