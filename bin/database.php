<?php
    date_default_timezone_set('Asia/Jakarta');

    if (!defined('ROOT_PATH')) {
        define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
    }

    if (!defined('BASE_URL')) {
        $doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $app_root = str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH);
        $base_url = '';
        if ($doc_root !== '' && stripos($app_root, $doc_root) === 0) {
            $base_url = substr($app_root, strlen($doc_root));
        }
        define('BASE_URL', rtrim($base_url, '/'));
    }

    $host = "sql106.infinityfree.com";
    $user = "if0_43480766";
    $password = "ampirono2026";
    $database = "if0_43480766_amp_store";

    $koneksi = mysqli_connect($host,$user,$password,$database);

    if ($koneksi) {
        mysqli_query($koneksi, "SET time_zone = '+07:00'");
    }

    if(!$koneksi){
        echo "koneksi gagal!";
    }
?>
