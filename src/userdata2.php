<?php
// File-based reimplementation of csTimer's userdata2.php sync backend.
// Stores data under CSTIMER_DATA_DIR (default /var/www/data).
header("Access-Control-Allow-Origin: *");
$dir = getenv('CSTIMER_DATA_DIR') ?: '/var/www/data';
if (!is_dir($dir)) mkdir($dir, 0777, true);

function fail($code, $reason) { echo json_encode(['retcode' => $code, 'reason' => $reason]); exit(0); }
if (!isset($_POST['id']) || !preg_match('/^[a-zA-Z0-9]+$/', $_POST['id']) || strlen($_POST['id']) >= 250) fail(400, 'invalid uid');
$uid = $_POST['id'];
$offset = (isset($_POST['offset']) && preg_match('/^[0-9]+$/', $_POST['offset'])) ? (int)$_POST['offset'] : 0;

function path_for($dir, $key) { return $dir . '/' . $key . '.txt'; }
function versions($dir, $uid) {
    $files = glob($dir . '/' . $uid . '.*.txt') ?: [];
    usort($files, function ($a, $b) { return filemtime($b) <=> filemtime($a); });
    return $files;
}

if (isset($_POST['data'])) { // SET (keep last 10 versions)
    if (!preg_match('/^[a-zA-Z0-9+\-]+$/', $_POST['data'])) fail(400, 'invalid data');
    $f = $dir . '/' . $uid . '.' . time() . '.' . substr(md5($_POST['data']), 0, 8) . '.txt';
    file_put_contents($f, $_POST['data']);
    foreach (array_slice(versions($dir, $uid), 10) as $old) unlink($old);
    echo '{"retcode":0}';
} else if (isset($_POST['cnt'])) { // CNT
    $arr = [];
    foreach (array_slice(versions($dir, $uid), 0, 10) as $f) {
        $arr[] = ['size' => '0', 'nsolv' => '-1', 'modifiedTime' => date('c', filemtime($f))];
    }
    echo json_encode(['retcode' => 0, 'data' => (string)count($arr), 'files' => $arr]);
} else if (isset($_POST['datas'])) { // SETMUL
    if (!preg_match('/^[a-zA-Z0-9,]+$/', $_POST['ids'] ?? '')) fail(400, 'invalid ids');
    if (!preg_match('/^[a-zA-Z0-9+\-,]+$/', $_POST['datas'])) fail(400, 'invalid data');
    $ids = explode(',', $_POST['ids']);
    $datas = explode(',', $_POST['datas']);
    if (count($ids) !== count($datas)) fail(400, 'invalid datas');
    foreach ($ids as $i => $id1) {
        if (strlen($id1) >= 250 || strlen($id1) < 1) fail(400, 'invalid ids');
        file_put_contents(path_for($dir, $id1), $datas[$i]);
    }
    echo '{"retcode":0}';
} else if (isset($_POST['exists'])) { // EXISTS
    if (!preg_match('/^[a-zA-Z0-9,]+$/', $_POST['exists'])) fail(400, 'invalid ids');
    $arr = [];
    foreach (explode(',', $_POST['exists']) as $id1) {
        if (file_exists(path_for($dir, $id1))) $arr[] = $id1;
    }
    echo json_encode(['retcode' => 0, 'datas' => $arr]);
} else if (isset($_POST['ids'])) { // GETMUL
    if (!preg_match('/^[a-zA-Z0-9,]+$/', $_POST['ids'])) fail(400, 'invalid ids');
    $arr = new stdClass();
    foreach (explode(',', $_POST['ids']) as $id1) {
        $p = path_for($dir, $id1);
        if (file_exists($p)) $arr->$id1 = file_get_contents($p);
    }
    echo json_encode(['retcode' => 0, 'datas' => $arr]);
} else { // GET
    $files = versions($dir, $uid);
    if (!isset($files[$offset])) fail(404, 'not found');
    echo json_encode(['retcode' => 0, 'data' => file_get_contents($files[$offset])]);
}
