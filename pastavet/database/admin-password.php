<?php
if (PHP_SAPI !== 'cli') exit;
$password = rtrim((string)fgets(STDIN),"\r\n");
if (strlen($password)<12 || strlen($password)>72) exit("Parolei jābūt 12–72 baitu garai.\n");
$file=__DIR__.'/../app/admin-hash.php';
$tmp=tempnam(dirname($file),'parole-');
file_put_contents($tmp,"<?php return ".var_export(password_hash($password,PASSWORD_DEFAULT),true).";");
if (!rename($tmp,$file)) throw new RuntimeException('Neizdevās saglabāt paroli.');
echo "Administratora parole iestatīta.\n";
