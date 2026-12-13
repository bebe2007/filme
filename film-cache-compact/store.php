<?php
// The live cache is bounded. The migration archive retains byte-exact legacy entries.
namespace FilmCompact;

function db($path, $create) {
    static $connections = [];
    if (isset($connections[$path])) return $connections[$path];
    if (!$create && !is_file($path)) return null;
    $dir = dirname($path);
    if ($create && !is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) {
        throw new \RuntimeException('Cannot initialize compact cache');
    }
    $new = !is_file($path);
    $pdo = new \PDO('sqlite:'.$path, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA busy_timeout=1000');
    if ($create) {
        $pdo->exec('PRAGMA synchronous=FULL');
        $pdo->exec('CREATE TABLE IF NOT EXISTS entries (k TEXT PRIMARY KEY, payload BLOB NOT NULL) WITHOUT ROWID');
        if ($new) chmod($path, 0600);
    }
    return $connections[$path] = $pdo;
}
function fetchRaw($pdo, $key) {
    if (!$pdo) return false;
    $stmt = $pdo->prepare('SELECT payload FROM entries WHERE k=?');
    $stmt->execute([$key]);
    $blob = $stmt->fetchColumn();
    return is_string($blob) ? gzinflate($blob) : false;
}
function groupOk($g) { return is_string($g) && preg_match('/\A[a-z0-9_-]{1,60}\z/D',$g); }
function livePath($hash) { return __DIR__.'/db/live-'.$hash[0].'.sqlite'; }
function archivePath($g) { return __DIR__.'/db/archive-'.$g.'.sqlite'; }
function read($g,$id) {
    if (!groupOk($g)) return false;
    $h=sha1($id);
    try {
        $raw=fetchRaw(db(livePath($h),false),$g.'/'.$h);
        if ($raw!==false) return $raw;
    } catch (\Throwable $e) {}
    $file=\cache_dir().'/'.$g.'/'.$h.'.json';
    if (is_file($file)) {
        $raw=@file_get_contents($file);
        if ($raw!==false) return $raw;
    }
    try { return fetchRaw(db(archivePath($g),false),$h); }
    catch (\Throwable $e) { return false; }
}
function write($g,$id,$raw) {
    if (!groupOk($g)) return false;
    $h=sha1($id);
    $pdo=null;
    try {
        $pdo=db(livePath($h),true);
        // SQLite reuses freed pages. Each of the 16 files stays below 24 MiB.
        $pageSize=(int)$pdo->query('PRAGMA page_size')->fetchColumn();
        $cap=intdiv(24*1024*1024,$pageSize);
        $pdo->exec('PRAGMA max_page_count='.$cap);
        $blob=gzdeflate($raw,1);
        if ($blob===false || strlen($blob)>2*1024*1024) return false;
        $pdo->beginTransaction();
        $used=(int)$pdo->query('PRAGMA page_count')->fetchColumn()-(int)$pdo->query('PRAGMA freelist_count')->fetchColumn();
        if ($used*$pageSize+strlen($blob)>20*1024*1024) {
            // Evict a sample of regenerable live cache entries. Archives are independent.
            $pdo->exec('DELETE FROM entries WHERE k IN (SELECT k FROM entries ORDER BY random() LIMIT 256)');
        }
        $q=$pdo->prepare('INSERT OR REPLACE INTO entries(k,payload) VALUES(?,?)');
        $q->bindValue(1,$g.'/'.$h);
        $q->bindValue(2,$blob,\PDO::PARAM_LOB);
        $q->execute();
        return $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}
