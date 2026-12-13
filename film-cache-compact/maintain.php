<?php
declare(strict_types=1);
namespace FilmCompact;
if (PHP_SAPI !== 'cli') exit(1);
umask(0077);
$root=dirname(__DIR__);
$lib=$root.'/public_html/includes/functions.php';

if (basename($root)!=='filme.bratu-marian.com' || realpath($lib)!==$lib) exit(2);
require __DIR__.'/store.php';
$lock=fopen($root.'/film-cache-daily.lock','c');
if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) exit;
function need($ok,$msg) { if (!$ok) throw new \RuntimeException($msg); }
function status($data) {
    $tmp=__DIR__.'/status.tmp';
    file_put_contents($tmp,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX);
    rename($tmp,__DIR__.'/status.json');
}
function flushRows($db,$rows,$grp) {
    $insert=$db->prepare('INSERT OR IGNORE INTO entries(k,payload) VALUES(?,?)');
    $db->beginTransaction();
    foreach ($rows as [$hash,$path,$raw]) {
        $insert->bindValue(1,$hash);
        $insert->bindValue(2,gzdeflate($raw,1),\PDO::PARAM_LOB);
        $insert->execute();
    }
    $db->commit();
    $count=0;
    foreach ($rows as [$hash,$path,$raw]) {
        if (fetchRaw($db,$hash)!==$raw) continue;
        $held=__DIR__.'/holding/'.$grp.'.'.$hash;
        if (file_exists($held) || !rename($path,$held)) continue;
        if (file_get_contents($held)!==$raw) {
            need(link($held,$path),'Original changed during transfer; retained copy in holding');
        }
        need(unlink($held),'Unable to release verified copy');
        $count++;
    }
    return $count;
}
try {
    foreach (['db','holding'] as $name) {
        $dir=__DIR__.'/'.$name;
        if (!is_dir($dir)) need(mkdir($dir,0700),'Cannot create private store');
        need(realpath($dir)===$dir && (fileperms($dir)&0077)===0,'Private store permission check failed');
    }
    need(is_file($lib) && strpos(file_get_contents($lib), 'film-cache-compact/store.php') !== false,
        'Compact storage must be installed before maintenance');
    require_once $lib;
    need(realpath(\cache_dir())===$root.'/public_html/cache','Unexpected legacy cache directory');
    need(\runtime_cache_put('self-test','scheduled-probe','ok',60) && (\runtime_cache_get('self-test','scheduled-probe',60)['value']??null)==='ok','Application smoke test failed');
    // A previous interrupted transfer is resolved against its committed archive.
    foreach (new \FilesystemIterator(__DIR__.'/holding') as $f) {
        need(preg_match('/\A([a-z0-9_-]+)\.([a-f0-9]{40})\z/',$f->getFilename(),$m)===1,'Unknown held file');
        $raw=file_get_contents($f->getPathname());
        if (fetchRaw(db(archivePath($m[1]),false),$m[2])!==$raw) {
            need(link($f->getPathname(),\cache_dir().'/'.$m[1].'/'.$m[2].'.json'),'Changed file retained for recovery');
        }
        need(unlink($f->getPathname()),'Interrupted transfer recovery failed');
    }
    $end=microtime(true)+205;
    $groups=['people','person-images','tmdb','title-records','related','queries','discover-v16','metadata','remote'];
    $count=0;
    $complete=true;
    foreach ($groups as $g) {
        $dir=\cache_dir().'/'.$g;
        if (!is_dir($dir)) continue;
        need(realpath($dir)===$dir,'Unexpected cache path');
        $db=db(archivePath($g),true);
        $rows=[];$bytes=0;
        foreach (new \FilesystemIterator($dir) as $f) {
            if (microtime(true)>=$end) {$complete=false;break;}
            if (!preg_match('/\A([a-f0-9]{40})\.json\z/',$f->getFilename(),$m) || $f->isLink() || !$f->isFile() || $f->getSize()>8*1024*1024) continue;
            $raw=@file_get_contents($f->getPathname());
            if (!is_string($raw)) continue;
            $rows[]=[$m[1],$f->getPathname(),$raw];
            $bytes+=strlen($raw);
            if (count($rows)>=128 || $bytes>=4*1024*1024) {
                $count+=flushRows($db,$rows,$g);$rows=[];$bytes=0;
            }
        }
        if ($rows) $count+=flushRows($db,$rows,$g);
        if (!$complete) break;
    }
    status(['phase'=>$complete?'pass-complete':'migrating','files_moved_this_pass'=>$count,'time'=>date(DATE_ATOM)]);
} catch (\Throwable $e) {
    status(['phase'=>'error','message'=>$e->getMessage(),'time'=>date(DATE_ATOM)]);exit(1);
}
