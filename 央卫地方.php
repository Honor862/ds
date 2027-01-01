<?php
/**
 * 央卫地方+河南聚合 - 酷9 PHP 融合版
 * 
 * 包含源：央视频、北京台、爱齐鲁、广东台、咪咕、凤凰秀、河南（省级+地方）、南阳、郑州
 * 
 * 用法：
 *   ?list=txt          → 输出完整 TXT 频道列表
 *   ?id=cctv1          → 央视频 CCTV-1
 *   ?id=kaku           → 北京卡酷少儿
 *   ?id=43             → 广东卫视
 *   ?id=hnws_hn        → 河南卫视
 *   ?id=nyxwzh         → 南阳新闻综合
 *   ?id=zzxwzh         → 郑州新闻综合
 *   ?pid=608807420     → 咪咕
 */
error_reporting(0);
ini_set('display_errors', 0);
set_time_limit(60);

// ==================== PHP 5.3 兼容垫片 ====================
if (!function_exists('hex2bin')) {
    function hex2bin($hex) { return pack('H*', $hex); }
}
if (!function_exists('random_bytes')) {
    function random_bytes($length) {
        $bytes = '';
        for ($i = 0; $i < $length; $i++) { $bytes .= chr(mt_rand(0, 255)); }
        return $bytes;
    }
}
if (!defined('JSON_UNESCAPED_UNICODE')) {
    define('JSON_UNESCAPED_UNICODE', 256);
}
if (!defined('JSON_UNESCAPED_SLASHES')) {
    define('JSON_UNESCAPED_SLASHES', 64);
}

// ==================== 配置区 ====================
define('BJ_USID', '43b480ee7a0dce37133569e847176708');
define('BJ_TYPE_ID', '151');
define('BJ_SECRET', 'TtJSg@2g*$K4PjUH');
define('GDTV_API_KEY', '89541943007407288657755311868534');
define('GDTV_SIGN_KEY', 'dfkcY1c3sfuw1Cii9DWj8UO3iQy2hqlDxyvDXd1oVMxwYVDSgeB6phO9eW1dfuwX');

$FHX_PHONE = '18635118128';   // 18635118128，例如 13800138000
$FHX_PWD = 'zwb20061014';     // 凤
$FHX_PREFIX = '86'; // 手机前缀，大陆 86，香港 852，美国 1

$CACHE_DIR = sys_get_temp_dir() . '/fusion_live_' . substr(md5(__FILE__), 0, 8);
if (!is_dir($CACHE_DIR)) { @mkdir($CACHE_DIR, 0755, true); }

// ==================== 统一工具函数 ====================
function self_url() {
    if (php_sapi_name() === 'cli' || !isset($_SERVER['HTTP_HOST'])) {
        return 'http://127.0.0.1:9980/央卫地方.php';
    }
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '127.0.0.1:9980';
    $script = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/央卫地方.php';
    return $scheme . '://' . $host . $script;
}

function http_get($url, $headers = array(), $timeout = 15, $returnHeaders = false, $follow = true) {
    $ch = curl_init();
    $opts = array(
        CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_FOLLOWLOCATION => $follow
    );
    if ($headers) $opts[CURLOPT_HTTPHEADER] = $headers;
    if ($returnHeaders) $opts[CURLOPT_HEADER] = true;
    curl_setopt_array($ch, $opts);
    $r = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    return array($r, $info);
}

function cache_get($key) {
    global $CACHE_DIR;
    $file = $CACHE_DIR . '/' . md5($key) . '.cache';
    if (!file_exists($file)) return null;
    $data = @file_get_contents($file);
    if ($data === false) return null;
    $decoded = @json_decode($data, true);
    if (!$decoded || !isset($decoded['expire']) || !isset($decoded['value'])) return null;
    if (time() > $decoded['expire']) { @unlink($file); return null; }
    return $decoded['value'];
}

function cache_set($key, $value, $ttl = 300) {
    global $CACHE_DIR;
    $file = $CACHE_DIR . '/' . md5($key) . '.cache';
    @file_put_contents($file, json_encode(array('expire' => time() + $ttl, 'value' => $value)));
}

function cache_del($key) {
    global $CACHE_DIR;
    $file = $CACHE_DIR . '/' . md5($key) . '.cache';
    if (file_exists($file)) @unlink($file);
}

function pack_bytes($bytes) {
    $s = '';
    foreach ($bytes as $b) $s .= chr($b & 0xFF);
    return $s;
}

function base_url_from($url) {
    $lastSlash = strrpos($url, '/');
    return $lastSlash !== false ? substr($url, 0, $lastSlash + 1) : $url . '/';
}

// ==================== 5.1 央视频 ====================
$YSP_CHANNELS = array(
    'cctv1' => array('2024078201', '600001859', 'fhd'),
    'cctv2' => array('2024075401', '600001800', 'fhd'),
    'cctv3' => array('2024068501', '600001801', 'fhd'),
    'cctv4' => array('2029797101', '600001814', 'fhd'),
    'cctv5' => array('2024078401', '600001818', 'fhd'),
    'cctv5p' => array('2024078001', '600001817', 'fhd'),
    'cctv6' => array('2013693901', '600108442', 'fhd'),
    'cctv7' => array('2024072001', '600004092', 'fhd'),
    'cctv8' => array('2029793001', '600001803', 'fhd'),
    'cctv9' => array('2024078601', '600004078', 'fhd'),
    'cctv10' => array('2024078701', '600001805', 'fhd'),
    'cctv11' => array('2027248701', '600001806', 'fhd'),
    'cctv12' => array('2027248801', '600001807', 'fhd'),
    'cctv13' => array('2029797201', '600001811', 'fhd'),
    'cctv14' => array('2027248901', '600001809', 'fhd'),
    'cctv15' => array('2027249001', '600001815', 'fhd'),
    'cctv16' => array('2027249101', '600098637', 'fhd'),
    'cctv164k' => array('2027249301', '600099502', 'fhd'),
    'cctv17' => array('2027249401', '600001810', 'fhd'),
    'cctv4k' => array('2029810301', '600002264', 'fhd'),
    'cctv8k' => array('2026774101', '600156816', 'fhd'),
    'cgtn' => array('2024181701', '600014550', 'fhd'),
    'cgtnfy' => array('2024181801', '600084704', 'fhd'),
    'cgtney' => array('2024181901', '600084758', 'fhd'),
    'cgtnalby' => array('2024182001', '600084782', 'fhd'),
    'cgtnxby' => array('2024182101', '600084744', 'fhd'),
    'cgtnwyjl' => array('2024182301', '600084781', 'fhd'),
    'cctvfyjc' => array('2025637103', '600099658', 'shd'),
    'cctvdyjc' => array('2026874203', '600099655', 'shd'),
    'cctvhjjc' => array('2026874303', '600099620', 'shd'),
    'cctvsjdl' => array('2026874403', '600099637', 'shd'),
    'cctvfyyy' => array('2026874503', '600099660', 'shd'),
    'cctvbqkj' => array('2026874603', '600099649', 'shd'),
    'cctvfyzq' => array('2026966203', '600099636', 'shd'),
    'cctvgeqwq' => array('2026874703', '600099659', 'shd'),
    'cctvnxss' => array('2026874803', '600099650', 'shd'),
    'cctvyswhjp' => array('2026874903', '600099653', 'shd'),
    'cctvystq' => array('2026875003', '600099652', 'shd'),
    'cctvdszn' => array('2026875103', '600099656', 'shd'),
    'cctvwsjk' => array('2025637003', '600099651', 'shd'),
    'bjws' => array('2024052703', '600002309', 'fhd'),
    'jsws' => array('2024171103', '600002521', 'fhd'),
    'dfws' => array('2024054503', '600002483', 'fhd'),
    'zjws' => array('2024054703', '600002520', 'fhd'),
    'hnws' => array('2024054803', '600002475', 'fhd'),
    'hbws' => array('2024171203', '600002508', 'fhd'),
    'gdws' => array('2024060903', '600002485', 'fhd'),
    'gxws' => array('2024060703', '600002509', 'fhd'),
    'hljws' => array('2029797003', '600002498', 'fhd'),
    'hnws2' => array('2024055603', '600002506', 'fhd'),
    'cqws' => array('2024061103', '600002531', 'fhd'),
    'szws' => array('2024061303', '600002481', 'fhd'),
    'scws' => array('2024061403', '600002516', 'fhd'),
    'henanws' => array('2029797303', '600002525', 'fhd'),
    'fjdnhz' => array('2024061503', '600002484', 'fhd'),
    'gzhws' => array('2024061603', '600002490', 'fhd'),
    'jxws' => array('2024061703', '600002503', 'fhd'),
    'lnws' => array('2024171303', '600002505', 'fhd'),
    'ahws' => array('2024171403', '600002532', 'fhd'),
    'hbws2' => array('2024171503', '600002493', 'fhd'),
    'sdws' => array('2029787903', '600002513', 'fhd'),
    'tjws' => array('2019927003', '600152137', 'fhd'),
    'jlws' => array('2025561503', '600190405', 'fhd'),
    'shanxiws' => array('2029795103', '600190400', 'fhd'),
    'nxws' => array('2025608503', '600190737', 'fhd'),
    'nmgws' => array('2025561203', '600190401', 'fhd'),
    'ynws' => array('2025561303', '600190402', 'fhd'),
    'shanxiws2' => array('2025560803', '600190407', 'fhd'),
    'qhws' => array('2025559103', '600190406', 'fhd'),
    'xzws' => array('2025558003', '600190403', 'fhd'),
    'cetv1' => array('2022823801', '600171827', 'fhd'),
    'gxpd' => array('2029360403', '600213139', 'fhd'),
    'xjws' => array('2019927403', '600152138', 'fhd')
);

class CKeyManager {
    var $DELTA = 0x9e3779b9;
    var $ROUNDS = 16;
    var $LOG_ROUNDS = 4;
    var $SALT_LEN = 2;
    var $ZERO_LEN = 7;
    var $TEA_CKEY = '59b2f7cf725ef43c34fdd7c123411ed3';
    var $GUARD_TEA_KEY = '110DBEC10C23E7D2E56A1CAD6914EF1B';
    var $xorKey = array(0x84, 0x2E, 0xED, 0x08, 0xF0, 0x66, 0xE6, 0xEA, 0x48, 0xB4, 0xCA, 0xA9, 0x91, 0xED, 0x6F, 0xF3);
    var $guardXorKey = array(0xB3, 0xC9, 0x53, 0xA0, 0x69, 0x13, 0xAD, 0x4D);
    var $standardAlphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=';
    var $customAlphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_-=';
    var $guid = '';

    function CKeyManager() { $this->generateGuid(); }

    function generateGuid() {
        $this->guid = sprintf('%08s%04s%04s%04s%12s',
            dechex(mt_rand(0, 0xffffffff)), dechex(mt_rand(0, 0xffff)),
            dechex(mt_rand(0, 0xffff)), dechex(mt_rand(0, 0xffff)),
            dechex(mt_rand(0, 0xffffffffffff)));
        if (strlen($this->guid) !== 32) $this->guid = str_pad($this->guid, 32, '0', STR_PAD_LEFT);
        return $this->guid;
    }

    function getGuid() { return $this->guid; }
    function resetGuid() { return $this->generateGuid(); }

    function spvcode($defn) {
        $height = 1080;
        if (preg_match('/(4k|8k|hdr)/i', $defn)) $height = 2160;
        $parts = array();
        foreach (array(30, 60, 90, 120) as $fps) $parts[] = $fps . ':' . $height;
        $s = implode(',', $parts);
        return base64_encode('H(' . $s . '|' . $s . ');2(' . $s . '|' . $s . ')');
    }

    function calcSignature($buffer) {
        $signature = 0;
        foreach ($buffer as $byte) $signature = (0x83 * $signature + ($byte & 0xFF)) & 0x7FFFFFFF;
        return $signature;
    }

    function customDecode($text) {
        if (empty($text)) return '';
        $text = rtrim($text, '=');
        if (strlen($text) % 4 != 0) $text .= str_repeat('=', 4 - (strlen($text) % 4));
        $table = array();
        $len = min(strlen($this->customAlphabet), strlen($this->standardAlphabet));
        for ($i = 0; $i < $len; $i++) $table[$this->customAlphabet[$i]] = $this->standardAlphabet[$i];
        return base64_decode(strtr($text, $table));
    }

    function customEncode($text) {
        $encoded = base64_encode($text);
        $table = array();
        $len = min(strlen($this->standardAlphabet), strlen($this->customAlphabet));
        for ($i = 0; $i < $len; $i++) $table[$this->standardAlphabet[$i]] = $this->customAlphabet[$i];
        return rtrim(strtr($encoded, $table), '=');
    }

    function xorArray($byteArray) {
        $ret = array();
        $len = count($byteArray);
        for ($i = 0; $i < $len; $i++) $ret[] = $byteArray[$i] ^ $this->xorKey[$i & 0xF];
        return $ret;
    }

    function teaEncryptECB($pInBuf, $pKey) {
        if (strlen($pInBuf) < 8) $pInBuf = str_pad($pInBuf, 8, "\0");
        $unpacked = unpack('N2', $pInBuf);
        $y = $unpacked[1]; $z = $unpacked[2];
        $k = array();
        $t = unpack('N', substr($pKey, 0, 4)); $k[0] = $t[1];
        $t = unpack('N', substr($pKey, 4, 4)); $k[1] = $t[1];
        $t = unpack('N', substr($pKey, 8, 4)); $k[2] = $t[1];
        $t = unpack('N', substr($pKey, 12, 4)); $k[3] = $t[1];
        $sum = 0;
        for ($i = 0; $i < $this->ROUNDS; $i++) {
            $sum = ($sum + $this->DELTA) & 0xFFFFFFFF;
            $y = ($y + ((($z << 4) + $k[0]) ^ ($z + $sum) ^ (($z >> 5) + $k[1]))) & 0xFFFFFFFF;
            $z = ($z + ((($y << 4) + $k[2]) ^ ($y + $sum) ^ (($y >> 5) + $k[3]))) & 0xFFFFFFFF;
        }
        return pack('N2', $y, $z);
    }

    function teaDecryptECB($pInBuf, $pKey) {
        $unpacked = unpack('N2', $pInBuf);
        $y = $unpacked[1]; $z = $unpacked[2];
        $k = array();
        $t = unpack('N', substr($pKey, 0, 4)); $k[0] = $t[1];
        $t = unpack('N', substr($pKey, 4, 4)); $k[1] = $t[1];
        $t = unpack('N', substr($pKey, 8, 4)); $k[2] = $t[1];
        $t = unpack('N', substr($pKey, 12, 4)); $k[3] = $t[1];
        $sum = ($this->DELTA << $this->LOG_ROUNDS) & 0xFFFFFFFF;
        for ($i = 0; $i < $this->ROUNDS; $i++) {
            $z = ($z - ((($y << 4) + $k[2]) ^ ($y + $sum) ^ (($y >> 5) + $k[3]))) & 0xFFFFFFFF;
            $y = ($y - ((($z << 4) + $k[0]) ^ ($z + $sum) ^ (($z >> 5) + $k[1]))) & 0xFFFFFFFF;
            $sum = ($sum - $this->DELTA) & 0xFFFFFFFF;
        }
        return pack('N2', $y, $z);
    }

    function oiSymmetryEncrypt2($pInBuf, $nInBufLen, $pKey) {
        $nPadSaltBodyZeroLen = $nInBufLen + 1 + $this->SALT_LEN + $this->ZERO_LEN;
        $nPadlen = $nPadSaltBodyZeroLen % 8;
        if ($nPadlen) $nPadlen = 8 - $nPadlen;
        $pOutBuf = '';
        $src_buf = array_fill(0, 8, 0);
        $src_buf[0] = (mt_rand(0, 255) & 0xF8) | $nPadlen;
        $src_i = 1;
        while ($nPadlen) { $src_buf[$src_i] = mt_rand(0, 255); $src_i++; $nPadlen--; }
        $iv_plain = array_fill(0, 8, 0);
        $iv_crypt = $iv_plain;
        $i = 0;
        while ($i < $this->SALT_LEN) {
            if ($src_i < 8) { $src_buf[$src_i] = mt_rand(0, 255); $src_i++; $i++; }
            if ($src_i == 8) {
                for ($j = 0; $j < 8; $j++) $src_buf[$j] ^= $iv_crypt[$j];
                $temp_out = $this->teaEncryptECB(pack_bytes($src_buf), $pKey);
                $tmp = unpack('C*', $temp_out);
                $temp_bytes = array_values($tmp);
                for ($j = 0; $j < 8; $j++) $temp_bytes[$j] ^= $iv_plain[$j];
                $iv_plain = $src_buf; $iv_crypt = $temp_bytes;
                $pOutBuf .= pack_bytes($temp_bytes); $src_i = 0;
            }
        }
        $pInBufIndex = 0;
        while ($nInBufLen) {
            if ($src_i < 8) { $src_buf[$src_i] = ord($pInBuf[$pInBufIndex]); $pInBufIndex++; $src_i++; $nInBufLen--; }
            if ($src_i == 8) {
                for ($j = 0; $j < 8; $j++) $src_buf[$j] ^= $iv_crypt[$j];
                $temp_out = $this->teaEncryptECB(pack_bytes($src_buf), $pKey);
                $tmp = unpack('C*', $temp_out);
                $temp_bytes = array_values($tmp);
                for ($j = 0; $j < 8; $j++) $temp_bytes[$j] ^= $iv_plain[$j];
                $iv_plain = $src_buf; $iv_crypt = $temp_bytes;
                $pOutBuf .= pack_bytes($temp_bytes); $src_i = 0;
            }
        }
        $i = 0;
        while ($i < $this->ZERO_LEN) {
            if ($src_i < 8) { $src_buf[$src_i] = 0; $src_i++; $i++; }
            if ($src_i == 8) {
                for ($j = 0; $j < 8; $j++) $src_buf[$j] ^= $iv_crypt[$j];
                $temp_out = $this->teaEncryptECB(pack_bytes($src_buf), $pKey);
                $tmp = unpack('C*', $temp_out);
                $temp_bytes = array_values($tmp);
                for ($j = 0; $j < 8; $j++) $temp_bytes[$j] ^= $iv_plain[$j];
                $iv_plain = $src_buf; $iv_crypt = $temp_bytes;
                $pOutBuf .= pack_bytes($temp_bytes); $src_i = 0;
            }
        }
        if ($src_i > 0) {
            for ($j = $src_i; $j < 8; $j++) $src_buf[$j] = 0;
            for ($j = 0; $j < 8; $j++) $src_buf[$j] ^= $iv_crypt[$j];
            $temp_out = $this->teaEncryptECB(pack_bytes($src_buf), $pKey);
            $tmp = unpack('C*', $temp_out);
            $temp_bytes = array_values($tmp);
            for ($j = 0; $j < 8; $j++) $temp_bytes[$j] ^= $iv_plain[$j];
            $pOutBuf .= pack_bytes($temp_bytes);
        }
        return $pOutBuf;
    }

    function generateCkGuardTime($timestamp, $guid, $guardData = '-1', $packageName = 'null', $processName = 'null') {
        $body = pack('N', $timestamp);
        $parts = array(
            $this->guardLastFive($guid),
            $this->guardLastFive($packageName),
            $this->guardLastFive($processName),
            $guardData
        );
        foreach ($parts as $part) $body .= pack('n', strlen($part)) . $part;
        $plain = pack('n', strlen($body)) . $body;
        $tmp = unpack('C*', $plain);
        $checksum = $this->calcSignature(array_values($tmp));
        $encrypted = $this->oiSymmetryEncrypt2($plain, strlen($plain), hex2bin($this->GUARD_TEA_KEY));
        $encrypted .= pack('N', $checksum);
        $tmp2 = unpack('C*', $encrypted);
        $bytes = array_values($tmp2);
        $len = count($bytes);
        for ($i = 0; $i < $len; $i++) $bytes[$i] ^= $this->guardXorKey[$i & 7];
        return strtoupper(bin2hex(pack_bytes($bytes)));
    }

    function guardLastFive($value) {
        $value = (string)$value;
        return strlen($value) >= 5 ? substr($value, -5) : '';
    }

    function encryptDataToCKey($data) {
        $teaCkey = hex2bin($this->TEA_CKEY);
        $data_len = strlen($data);
        $tmp = unpack('C*', $data);
        $data_array = array_values($tmp);
        $checksum = $this->calcSignature($data_array);
        $encrypted = $this->oiSymmetryEncrypt2($data, $data_len, $teaCkey);
        $encrypted .= pack('N', $checksum);
        $tmp2 = unpack('C*', $encrypted);
        $encrypted_array = array_values($tmp2);
        $xor_array = $this->xorArray($encrypted_array);
        $xor_encrypted = pack_bytes($xor_array);
        return '--01' . $this->customEncode($xor_encrypted);
    }

    function buildPacket($params) {
        $data = '';
        $data .= hex2bin('0000004200000004000004d2');
        $data .= pack('N', $params['Platform']);
        $data .= pack('N', 0);
        $data .= pack('N', $params['Timestamp']);
        $sdtfrom = $params['Sdtfrom'];
        $data .= pack('n', strlen($sdtfrom)) . $sdtfrom;
        $randFlag = $params['randFlag'];
        $data .= pack('n', strlen($randFlag)) . $randFlag;
        $appVer = $params['appVer'];
        $data .= pack('n', strlen($appVer)) . $appVer;
        $vid = $params['vid'];
        $data .= pack('n', strlen($vid)) . $vid;
        $guid = $params['guid'];
        $data .= pack('n', strlen($guid)) . $guid;
        $data .= pack('N', 1);
        $data .= pack('N', 1);
        $uid = '2622783A';
        $data .= pack('n', strlen($uid)) . $uid;
        $bundleID = 'nil';
        $data .= pack('n', strlen($bundleID)) . $bundleID;
        $uuid4 = $params['uuid4'];
        $data .= pack('n', strlen($uuid4)) . $uuid4;
        $data .= pack('n', strlen($bundleID)) . $bundleID;
        $ckeyVersion = 'v0.1.000';
        $data .= pack('n', strlen($ckeyVersion)) . $ckeyVersion;
        $packageName = 'com.cctv.yangshipin.app.iphone';
        $data .= pack('n', strlen($packageName)) . $packageName;
        $platform_str = '4330403';
        $data .= pack('n', strlen($platform_str)) . $platform_str;
        $data .= pack('n', 11) . 'ex_json_bus';
        $data .= pack('n', 10) . 'ex_json_vs';
        $ck_guard_time = $params['ck_guard_time'];
        $data .= pack('n', strlen($ck_guard_time)) . $ck_guard_time;
        $body_length = strlen($data);
        $buffer = pack('n', $body_length) . $data;
        $tmp = unpack('C*', $buffer);
        $buffer_array = array_values($tmp);
        $signature = $this->calcSignature($buffer_array);
        $buffer = substr($buffer, 0, 18) . pack('N', $signature) . substr($buffer, 22);
        return $buffer;
    }

    function generateCKey($cnlid, $timestamp = null) {
        if ($timestamp === null) $timestamp = time();
        $uuid4 = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff));
        $ck_guard_time = $this->generateCkGuardTime($timestamp, $this->guid);
        $params = array(
            'Platform' => 4330403, 'Timestamp' => $timestamp, 'Sdtfrom' => 'dcgh',
            'vid' => $cnlid, 'guid' => $this->guid, 'appVer' => 'V8.22.1035.3031',
            'randFlag' => '_zj1A5Gh6QYcxWjIUGos2w==',
            'uuid4' => '57eab0c4-2c58-44c6-8ae9-dd2757525dc5',
            'ck_guard_time' => $ck_guard_time
        );
        $buffer = $this->buildPacket($params);
        return array('ckey' => $this->encryptDataToCKey($buffer), 'params' => $params);
    }

    function makeLiveRequest($cnlid, $livepid = '600001859', $defn = 'fhd', $playseek = null) {
        $this->generateGuid();
        $ckeyResult = $this->generateCKey($cnlid);
        $ckey = $ckeyResult['ckey'];
        $params = $ckeyResult['params'];
        $flowid = sprintf('%s_%d', sprintf('%04X%04X-%04X-%04X-%04X-%04X%04X%04X',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)), 4330403);
        $isPlayback = !empty($playseek);
        $playbackTimestamp = null;
        if ($isPlayback) {
            $parts = explode('-', $playseek);
            $startTimeStr = $parts[0];
            $playbackTimestamp = strtotime(substr($startTimeStr, 0, 4) . '-' .
                substr($startTimeStr, 4, 2) . '-' . substr($startTimeStr, 6, 2) . ' ' .
                substr($startTimeStr, 8, 2) . ':' . substr($startTimeStr, 10, 2) . ':' .
                substr($startTimeStr, 12, 2));
            if ($playbackTimestamp === false) return array('success' => false, 'error' => '回看时间格式错误');
        }
        $request_params = array(
            'atime' => '120', 'livepid' => $livepid, 'cnlid' => $cnlid,
            'appVer' => 'V8.22.1035.3031', 'app_version' => '300090', 'caplv' => '1', 'cmd' => '2',
            'defn' => $defn, 'device' => 'iPhone', 'encryptVer' => '4.2', 'getpreviewinfo' => '0',
            'hevclv' => '33', 'lang' => 'zh-Hans_JP', 'livequeue' => '0', 'logintype' => '1',
            'nettype' => '1', 'newnettype' => '1', 'newplatform' => '4330403', 'platform' => '4330403',
            'sdtfrom' => 'v3021', 'spacode' => '23', 'spaudio' => '1', 'spdemuxer' => '6',
            'spdrm' => '2', 'spdynamicrange' => '7', 'spflv' => '1', 'spflvaudio' => '1',
            'sphdrfps' => '60', 'sphttps' => '0',
            'spvcode' => 'MSgzMDoyMTYwLDYwOjIxNjB8MzA6MjE2MCw2MDoyMTYwKTsyKDMwOjIxNjAsNjA6MjE2MHwzMDoyMTYwLDYwOjIxNjAp',
            'spvideo' => '4', 'stream' => '1', 'system' => '1', 'sysver' => 'ios18.2.1',
            'uhd_flag' => '4', 'cKey' => $ckey, 'guid' => $this->guid,
            'fntick' => $params['Timestamp'], 'flowid' => $flowid
        );
        if ($isPlayback) {
            $request_params['playbacktime'] = $playbackTimestamp;
            $response = $this->sendHttpRequest($request_params);
            if ($response['success'] && isset($response['response']['playurl'])) return $response;
            unset($request_params['playbacktime']);
            $response = $this->sendHttpRequest($request_params);
            if ($response['success'] && isset($response['response']['playurl'])) {
                $url = $response['response']['playurl'];
                $parts = explode('/', $url);
                if (count($parts) >= 3) {
                    $parts[2] = 'tlivecloud-playback-cdn.ysp.cctv.cn/tcloud.cctv.com';
                    $url = implode('/', $parts) . (strpos($url, '?') !== false ? '&' : '?') . 'starttime=' . $playbackTimestamp;
                }
                $response['response']['playurl'] = $url;
                return $response;
            }
            return array('success' => false, 'error' => '无法获取回看地址');
        } else {
            $request_params['playbacktime'] = '0';
            return $this->sendHttpRequest($request_params);
        }
    }

    function sendHttpRequest($params) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://bkliveinfo.ysp.cctv.cn?' . http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('User-Agent: qqlive', 'Connection: Keep-Alive', 'Accept: application/json'));
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($error) return array('success' => false, 'error' => 'cURL错误: ' . $error);
        $data = json_decode($response, true);
        if ($data && isset($data['iretcode'])) {
            $result = array('success' => $data['iretcode'] == 0, 'response' => $data);
            if ($data['iretcode'] == 0) $result['playurl'] = isset($data['playurl']) ? $data['playurl'] : null;
            else $result['error'] = isset($data['errinfo']) ? $data['errinfo'] : '未知错误';
            return $result;
        }
        return array('success' => false, 'error' => '无效JSON响应');
    }

    function getPlayUrl($cnlid, $livepid = '600001859', $defn = 'fhd', $playseek = null) {
        $result = $this->makeLiveRequest($cnlid, $livepid, $defn, $playseek);
        if ($result['success'] && isset($result['playurl'])) return $result['playurl'];
        return null;
    }
}

function source_ysp($id, $playseek = '') {
    global $YSP_CHANNELS;
    if (!isset($YSP_CHANNELS[$id])) return array('error' => '无效频道ID');
    $cnlid = $YSP_CHANNELS[$id][0];
    $livepid = $YSP_CHANNELS[$id][1];
    $defn = $YSP_CHANNELS[$id][2];
    $isLive = empty($playseek);
    $cacheKey = 'ysp_' . $id . '_' . $defn;
    if ($isLive) {
        $cached = cache_get($cacheKey);
        if ($cached && isset($cached['url'])) {
            $playUrl = $cached['url'];
            $m3u8Content = @file_get_contents($playUrl);
            if ($m3u8Content !== false && strlen($m3u8Content) > 0) {
                $baseUrl = base_url_from($playUrl);
                header('Content-Type: application/vnd.apple.mpegurl');
                return preg_replace('/(.*?.ts)/i', $baseUrl . '$1', $m3u8Content);
            }
            cache_del($cacheKey);
        }
    }
    $ckeyManager = new CKeyManager();
    $playUrl = $ckeyManager->getPlayUrl($cnlid, $livepid, $defn, $playseek);
    if (!$playUrl) return array('error' => '获取播放地址失败');
    if (!$isLive) { header('Location: ' . $playUrl); exit; }
    cache_set($cacheKey, array('url' => $playUrl), 80);
    $m3u8Content = @file_get_contents($playUrl);
    if ($m3u8Content === false || strlen($m3u8Content) == 0) {
        cache_del($cacheKey);
        return array('error' => '无法获取M3U8内容');
    }
    $baseUrl = base_url_from($playUrl);
    header('Content-Type: application/vnd.apple.mpegurl');
    return preg_replace('/(.*?.ts)/i', $baseUrl . '$1', $m3u8Content);
}

// ==================== 5.2 北京台 ====================
$BJ_CHANNELS = array(
    'kaku'   => array('55skfjq618b9kcq9tfjr5qllb7r', '卡酷少儿'),
    'bjws4k' => array('5755n511tbk8flo40l4c71l0sdf', '北京卫视4K'),
    'bjws'   => array('573ib1kp5nk92irinpumbo9krlb', '北京卫视'),
    'bjjs'   => array('54hv0f3pq079d4oiil2k12dkvsc', '北京休闲体育'),
    'btvwy'  => array('54db6gi5vfj8r8q1e6r89imd64s', '北京文艺'),
    'btvkj'  => array('53bn9rlalq08lmb8nf8iadoph0b', '北京纪实科教'),
    'btvys'  => array('50mqo8t4n4e8gtarqr3orj9l93v', '北京影视'),
    'btvcj'  => array('50e335k9dq488lb7jo44olp71f5', '北京财经'),
    'btvsh'  => array('50j015rjrei9vmp3h8upblr41jf', '北京生活'),
    'btvxw'  => array('53gpt1ephlp86eor6ahtkg5b2hf', '北京新闻')
);

function source_beijing($id) {
    global $BJ_CHANNELS;
    if (!isset($BJ_CHANNELS[$id])) return array('error' => '无效频道ID');
    $pid = $BJ_CHANNELS[$id][0];
    $timestamp = (string)time();
    $timestamp_ms = (string)round(microtime(true) * 1000);
    $sign = substr(md5($pid . BJ_TYPE_ID . $timestamp . BJ_SECRET), 0, 8);
    $api_url = 'https://pc.api.btime.com/video/play?from=pc&id=' . urlencode($pid) .
        '&type_id=' . BJ_TYPE_ID . '&timestamp=' . $timestamp . '&sign=' . $sign . '&_=' . $timestamp_ms;
    $headers = array(
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        'Referer: https://www.btime.com/',
        'Origin: https://www.btime.com',
        'Cookie: usid=' . BJ_USID . '; lf=1',
        'Accept: application/json, text/plain, */*'
    );
    list($body, $info) = http_get($api_url, $headers);
    $code = isset($info['http_code']) ? $info['http_code'] : 0;
    if ($body === false || $code !== 200) return array('error' => 'API请求失败');
    $data = json_decode($body, true);
    if (!is_array($data)) return array('error' => 'JSON解析失败');
    $stream_url = isset($data['data']['video_stream'][0]['stream_url']) ? $data['data']['video_stream'][0]['stream_url'] : '';
    if (empty($stream_url)) return array('error' => '未找到播放地址');
    if (strpos($stream_url, 'http') !== 0) {
        $reversed = strrev($stream_url);
        $decoded1 = base64_decode($reversed);
        if ($decoded1 === false) return array('error' => 'Base64解码失败(1)');
        $decoded2 = base64_decode($decoded1);
        if ($decoded2 === false) return array('error' => 'Base64解码失败(2)');
        $stream_url = $decoded2;
    }
    if (strpos($stream_url, 'http') !== 0) return array('error' => '无效播放地址');
    return array('parse' => 0, 'url' => $stream_url, 'header' => array(
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        'Referer' => 'https://www.btime.com/',
        'Origin' => 'https://www.btime.com'
    ));
}

// ==================== 5.3 爱齐鲁 ====================
$AIQILU_CHANNELS = array(
    'jncqxw' => array(171, 2, '长清新闻'), 'jncqsh' => array(171, 20, '长清生活'),
    'jnjrtv' => array(303, 1, '济铁电视台'), 'jnjyzh' => array(85, 1, '济阳综合'),
    'jnjyys' => array(85, 2, '济阳影视'), 'jnlcxw' => array(261, 1, '历城新闻综合'),
    'jnpyzh' => array(257, 1, '平阴综合'), 'jnpyxc' => array(257, 3, '平阴乡村振兴'),
    'jnshzh' => array(97, 1, '商河综合'), 'jnshys' => array(97, 2, '商河影视'),
    'jnzqzh' => array(195, 1, '章丘综合'), 'jnzqgg' => array(195, 2, '章丘公共'),
    'dyxwzh' => array(537, 1, '东营新闻综合'), 'dygg' => array(537, 3, '东营公共'),
    'dygg2' => array(29, 90, '东营公共2'), 'dykj' => array(537, 7, '东营科教'),
    'dydyqxw' => array(163, 5, '东营区新闻综合'), 'dydyqkj' => array(163, 7, '东营区科教影视'),
    'dygrzh' => array(237, 1, '广饶综合'), 'dygrkj' => array(237, 5, '广饶科教文艺'),
    'dyklxw' => array(269, 3, '垦利新闻综合'), 'dyljzh' => array(153, 1, '利津综合'),
    'dyljwh' => array(153, 3, '利津文化生活'),
    'qdcytv' => array(403, 5, '城阳综合'), 'qdhdzh' => array(227, 1, '黄岛综合'),
    'qdhdsh' => array(227, 3, '黄岛生活'), 'qdjmzh' => array(221, 2, '即墨综合'),
    'qdjmsh' => array(221, 3, '即墨生活服务'), 'qdjzzh' => array(305, 1, '胶州综合'),
    'qdjzsh' => array(305, 3, '胶州生活'), 'qdlc' => array(173, 1, '李沧TV'),
    'qdls' => array(295, 1, '崂山TV'), 'qdlxzh' => array(253, 1, '莱西综合'),
    'qdlxsh' => array(253, 3, '莱西生活'), 'qdpdxw' => array(45, 4, '平度新闻综合'),
    'qdpdsh' => array(45, 5, '平度生活服务'),
    'wfxwzh' => array(635, 1, '潍坊新闻综合'), 'wfsh' => array(635, 5, '潍坊生活'),
    'wfyszy' => array(635, 7, '潍坊影视综艺'), 'wfkjwl' => array(635, 9, '潍坊科教文旅'),
    'wfgxq' => array(421, 14, '潍坊高新区'), 'wfaqzh' => array(137, 3, '安丘综合'),
    'wfaqms' => array(137, 4, '安丘民生'), 'wfbhxw' => array(199, 1, '滨海新闻综合'),
    'wfclzh' => array(1, 3, '昌乐综合'), 'wfcyzh' => array(47, 1, '昌邑综合'),
    'wfcyjj' => array(47, 2, '昌邑经济生活'), 'wffzxw' => array(285, 1, '坊子新闻综合'),
    'wfgmzh' => array(71, 24, '高密综合'), 'wfgmdj' => array(71, 38, '高密党建农科'),
    'wfhtxw' => array(133, 1, '寒亭新闻'), 'wfkwtv' => array(127, 17, '奎文电视台'),
    'wflqzh' => array(205, 39, '临朐新闻综合'), 'wfqzzh' => array(125, 2, '青州综合'),
    'wfqzwh' => array(125, 3, '青州文化旅游'), 'wfwc' => array(15, 3, '潍城TV'),
    'wfzczh' => array(115, 23, '诸城新闻综合'), 'wfzcsh' => array(115, 25, '诸城生活娱乐'),
    'wfsgzh' => array(279, 1, '寿光综合'), 'wfsgsc' => array(279, 3, '寿光蔬菜'),
    'ytcd' => array(175, 1, '长岛TV'), 'ytfszh' => array(189, 4, '福山综合'),
    'ytfssh' => array(189, 5, '福山生活'), 'ythyzh' => array(255, 1, '海阳综合'),
    'ytlkzh' => array(57, 1, '龙口综合'), 'ytlksh' => array(57, 2, '龙口生活'),
    'ytlszh' => array(245, 4, '莱山综合'), 'ytlsys' => array(245, 6, '莱山影视'),
    'ytlyzh' => array(241, 4, '莱阳综合'), 'ytlyms' => array(241, 7, '莱阳民生综艺'),
    'ytlzzh' => array(239, 1, '莱州综合'), 'ytmpzh' => array(281, 1, '牟平综合'),
    'ytplzh' => array(109, 1, '蓬莱综合'), 'ytplzy' => array(109, 2, '蓬莱综艺'),
    'ytqxzh' => array(165, 12, '栖霞综合'), 'ytqxpg' => array(165, 14, '栖霞苹果'),
    'ytzyzh' => array(55, 2, '招远综合'), 'ytzyzy' => array(55, 4, '招远综艺'),
    'zbbsxw' => array(17, 8, '博山新闻'), 'zbbstw' => array(17, 9, '博山图文'),
    'zbgqzh' => array(61, 1, '高青综合'), 'zbgqys' => array(61, 2, '高青影视'),
    'zbht1' => array(23, 15, '桓台综合'), 'zbht2' => array(23, 16, '桓台影视'),
    'zblzxw' => array(151, 6, '临淄新闻综合'), 'zblzsh' => array(151, 7, '临淄生活服务'),
    'zbyyzh' => array(203, 6, '沂源综合'), 'zbyysh' => array(203, 7, '沂源生活'),
    'zbzcxw' => array(75, 1, '淄川新闻'), 'zbzcsh' => array(75, 2, '淄川生活'),
    'zbzd1' => array(101, 1, '张店综合'), 'zbzd2' => array(101, 6, '张店2'),
    'zbzctv1' => array(259, 1, '周村新闻'), 'zbzctv2' => array(259, 3, '周村生活'),
    'zzstzh' => array(243, 1, '山亭综合'), 'zzszzh' => array(233, 1, '枣庄市中综合'),
    'zztezxw' => array(185, 2, '台儿庄新闻综合'), 'zztzzh' => array(103, 2, '滕州综合'),
    'zzxcxw' => array(37, 8, '薛城新闻综合'), 'zzyczh' => array(209, 1, '峄城综合'),
    'bzbctv' => array(249, 35, '滨城TV'), 'bzbxzh' => array(207, 3, '博兴综合'),
    'bzbxsh' => array(207, 4, '博兴生活'), 'bzhmzh' => array(211, 2, '惠民综合'),
    'bzhmys' => array(211, 3, '惠民影视'), 'bzwdzh' => array(169, 1, '无棣综合'),
    'bzwdzy' => array(169, 21, '无棣综艺'), 'bzyxxw' => array(217, 1, '阳信新闻综合'),
    'bzzhzh' => array(277, 1, '沾化综合'), 'bzzhzy' => array(277, 9, '沾化综艺'),
    'bzzpzh' => array(11, 15, '邹平综合'), 'bzzpms' => array(11, 16, '邹平民生'),
    'dzxwzh' => array(179, 1, '德州新闻综合'), 'dzjjsh' => array(179, 2, '德州经济生活'),
    'dztw' => array(179, 9, '德州图文'), 'dzlczh' => array(215, 6, '陵城综合'),
    'dzllxw' => array(267, 1, '乐陵新闻综合'), 'dzllcs' => array(267, 5, '乐陵城市生活'),
    'dzly1' => array(49, 3, '临邑1'), 'dznjzh' => array(193, 1, '宁津综合'),
    'dzpyzh' => array(19, 2, '平原综合'), 'dzqhzh' => array(251, 8, '齐河综合'),
    'dzqyzh' => array(5, 9, '庆云综合'), 'dzqysh' => array(5, 7, '庆云生活'),
    'dzwczh' => array(33, 4, '武城综合'), 'dzwczy' => array(33, 6, '武城综艺影视'),
    'dzxjzh' => array(223, 1, '夏津综合'), 'dzxjgg' => array(223, 2, '夏津公共'),
    'dzyczh' => array(235, 1, '禹城综合'), 'dzyczy' => array(235, 3, '禹城综艺'),
    'hzcwzh' => array(131, 1, '成武综合'), 'hzcwzy' => array(131, 2, '成武综艺'),
    'hzcxzh' => array(87, 2, '曹县综合'), 'hzdmxw' => array(111, 2, '东明新闻综合'),
    'hzdt1' => array(27, 7, '定陶新闻'), 'hzdt2' => array(27, 8, '定陶综艺'),
    'hzjczh' => array(141, 186, '鄄城综合'), 'hzjyxw' => array(139, 1, '巨野新闻'),
    'hzmdxw' => array(219, 6, '牡丹区新闻综合'), 'hzmdzy' => array(219, 17, '牡丹区综艺'),
    'hzsxzh' => array(155, 2, '单县综合'), 'hzycxw' => array(135, 3, '郓城新闻'),
    'hzyczy' => array(135, 2, '郓城综艺'),
    'jijiazh' => array(273, 1, '嘉祥综合'), 'jijiash' => array(273, 3, '嘉祥生活'),
    'jijxzh' => array(129, 2, '金乡综合'), 'jijxsh' => array(129, 4, '金乡生活'),
    'jilszh' => array(89, 1, '梁山综合'), 'jiqfxw' => array(13, 1, '曲阜新闻综合'),
    'jircxw' => array(73, 8, '任城新闻综合'), 'jircys' => array(73, 9, '任城影视娱乐'),
    'jissxw' => array(117, 5, '泗水新闻综合'), 'jisswh' => array(117, 6, '泗水文化生活'),
    'jiws1' => array(53, 4, '微山综合'), 'jiws2' => array(53, 5, '微山2套'),
    'jiwszh' => array(301, 1, '汶上综合'), 'jiytxw' => array(63, 5, '鱼台新闻'),
    'jiytsh' => array(63, 15, '鱼台生活'), 'jiyzxw' => array(231, 1, '兖州新闻'),
    'jiyzsh' => array(231, 3, '兖州生活'), 'jizczh' => array(181, 1, '邹城综合'),
    'jizcwh' => array(181, 4, '邹城文化生活'),
    'lccpzh' => array(31, 6, '茌平综合'), 'lccpsh' => array(31, 8, '茌平生活'),
    'lcdczh' => array(265, 1, '东昌综合'), 'lcdezh' => array(95, 22, '东阿综合'),
    'lcdezy' => array(95, 29, '东阿综艺'), 'lcgtzh' => array(43, 1, '高唐综合'),
    'lcgtzy' => array(43, 5, '高唐综艺'), 'lcgxzh' => array(79, 1, '冠县综合'),
    'lclqzh' => array(65, 2, '临清综合'), 'lclqjj' => array(65, 5, '临清经济信息'),
    'lcsxzh' => array(183, 1, '莘县综合'), 'lcsxsh' => array(183, 5, '莘县生活'),
    'lcygzh' => array(81, 1, '阳谷综合'), 'lcygys' => array(81, 10, '阳谷影视'),
    'lyfxzh' => array(41, 119, '费县综合'), 'lyfxsh' => array(41, 117, '费县生活'),
    'lyhdys' => array(191, 1, '河东影视'), 'lyhdzh' => array(191, 2, '河东综合'),
    'lyjnzh' => array(105, 4, '莒南综合'), 'lyjnys' => array(105, 5, '莒南影视'),
    'lyllzh' => array(113, 131, '兰陵综合'), 'lyllgg' => array(113, 133, '兰陵公共'),
    'lylszh' => array(201, 1, '兰山综合'), 'lyls1' => array(167, 3, '临沭综合'),
    'lyls2' => array(167, 4, '临沭生活'), 'lylzzh' => array(147, 1, '罗庄综合'),
    'lylzys' => array(147, 17, '罗庄影视'), 'lymy1' => array(161, 13, '蒙阴综合'),
    'lymy2' => array(161, 15, '蒙阴2套'), 'lypyzh' => array(345, 4, '平邑综合'),
    'lypysh' => array(345, 14, '平邑生活'), 'lytc1' => array(83, 1, '郯城综合'),
    'lytc2' => array(83, 2, '郯城2套'), 'lyynzh' => array(177, 6, '沂南综合'),
    'lyynys' => array(177, 7, '沂南红色影视'), 'lyys1' => array(145, 1, '沂水综合'),
    'lyys2' => array(145, 2, '沂水生活'),
    'rzjx1' => array(159, 23, '莒县综合'), 'rzjx2' => array(159, 27, '莒县2套'),
    'rzls' => array(289, 1, '岚山TV'), 'rzwlzh' => array(299, 10, '五莲综合'),
    'rzwlwh' => array(299, 12, '五莲文化旅游'),
    'tadpzh' => array(187, 9, '东平综合'), 'tadpms' => array(187, 11, '东平民生'),
    'tady' => array(293, 1, '岱岳TV'), 'tafcsh' => array(51, 6, '肥城生活'),
    'tany1' => array(123, 1, '宁阳综合'), 'tany2' => array(123, 7, '宁阳2套'),
    'tats' => array(263, 1, '泰山TV'), 'taxtzh' => array(59, 2, '新泰综合'),
    'taxtxc' => array(59, 3, '新泰乡村'),
    'whxwzh' => array(157, 1, '威海新闻综合'), 'whdssh' => array(157, 3, '威海都市生活'),
    'whhy' => array(157, 12, '威海海洋'), 'whhczh' => array(213, 5, '威海环翠综合'),
    'whrczh' => array(77, 10, '荣成综合'), 'whrcsh' => array(77, 11, '荣成生活'),
    'whrszh' => array(143, 8, '乳山综合'), 'whrssh' => array(143, 9, '乳山生活'),
    'whwd1' => array(91, 7, '文登TV1'), 'whwd2' => array(91, 8, '文登TV2')
);

function source_aiqilu($id) {
    global $AIQILU_CHANNELS;
    if (!isset($AIQILU_CHANNELS[$id])) return array('error' => '无效频道ID');
    $orgId = $AIQILU_CHANNELS[$id][0];
    $subId = $AIQILU_CHANNELS[$id][1];
    $ch = curl_init('https://app.litenews.cn/v1/app/play/tv/live?orgid=' . $orgId);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_ENCODING => 'gzip',
        CURLOPT_HTTPHEADER => array('User-Agent: Mozilla/5.0 (Linux; Android 10)')
    ));
    $apiData = curl_exec($ch);
    $curlErr = curl_errno($ch);
    curl_close($ch);
    if ($curlErr || $apiData === false || $apiData === '') return array('error' => 'API请求失败');
    $liveData = json_decode($apiData, true);
    if (!empty($liveData) && is_array($liveData) && isset($liveData['data'])) {
        foreach ($liveData['data'] as $item) {
            if (isset($item['id']) && $item['id'] == $subId && isset($item['stream'])) {
                $stream = $item['stream'];
                if (!empty($stream) && is_string($stream) && strpos($stream, 'http') === 0) {
                    return array('url' => $stream);
                }
            }
        }
    }
    return array('error' => '未找到有效播放地址');
}

// ==================== 5.4 广东台 ====================
$GDTV_CHANNELS = array(
    43 => '广东卫视', 44 => '广东珠江', 45 => '广东新闻', 46 => '大湾区卫视（海外版）',
    47 => '广东体育', 48 => '广东民生', 51 => '大湾区卫视', 53 => '广东影视',
    16 => '4K超高清', 54 => '广东少儿', 66 => '嘉佳卡通', 42 => '南方购物',
    15 => '岭南戏曲', 74 => '广东移动', 111 => '现代教育', 100 => '广东台经典剧',
    99 => 'GRTN健康频道', 75 => 'GRTN文化频道', 102 => 'GRTN生活频道',
);
$GDTV_CATS = array(
    array('name' => '广东卫视',  'ids' => array(43, 44, 45, 46, 47, 48, 51, 53)),
    array('name' => '高清频道',  'ids' => array(16, 54, 66)),
    array('name' => '特色频道',  'ids' => array(42, 15, 74, 111)),
    array('name' => 'GRTN频道', 'ids' => array(100, 99, 75, 102)),
);
$GDTV_FALLBACK = array(
    43 => array(
        'http://mg.cttv.vip/608831231',
        'http://120.238.84.45:9901/tsfile/live/1008_1.m3u8?key=txiptv&playlive=1&authid=0',
        'http://183.11.239.36:808/hls/80/index.m3u8',
    ),
    44 => array(
        'http://107.150.60.122/live/gdzj.m3u8',
        'webview://https://www.gdtv.cn/tvChannelDetail/44',
        'http://120.238.84.45:9901/tsfile/live/1009_1.m3u8?key=txiptv&playlive=1&authid=0',
    ),
    47 => array(
        'http://120.238.84.45:9901/tsfile/live/1012_1.m3u8?key=txiptv&playlive=1&authid=0',
    ),
);
$GDTV_PREFER_FALLBACK = false;
$GDTV_FALLBACK_HEADERS = array(
    'User-Agent: Mozilla/5.0 (Linux; U; Android 9)',
    'Accept: */*',
    'Connection: keep-alive',
);

function gdtv_generate_cookies() {
    $timestamp = time();
    return "__tst_status={$timestamp}_" . mt_rand(1000000, 9999999) . "_" . mt_rand(1000000, 9999999) . "#; " .
           "UM_distinctid=" . uniqid() . "_" . md5(rand()) . "_" . time() . "; " .
           "PHPSESSID=" . md5(uniqid(rand(), true)) . ";";
}

function gdtv_http_request($url, $method = 'GET', $extraHeaders = array(), $timeout = 15, $stream = false, $retry = 3) {
    $headers = array(
        'Accept: */*', 'Accept-Encoding: gzip, deflate, br',
        'Accept-Language: zh-CN,zh;q=0.9,en;q=0.8',
        'Connection: keep-alive',
        'Referer: https://www.gdtv.cn/', 'Origin: https://www.gdtv.cn',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Cookie: ' . gdtv_generate_cookies()
    );
    $allHeaders = array_merge($headers, $extraHeaders);
    $body = false; $code = 0; $type = ''; $error = '';
    for ($attempt = 0; $attempt < $retry; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => !$stream, CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $allHeaders,
            CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING => '', CURLOPT_BUFFERSIZE => 8192,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4
        ));
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body && function_exists('gzdecode') && strpos($body, "\x1f\x8b") === 0) $body = gzdecode($body);
        if ($body !== false && $code >= 200 && $code < 300) return array('body' => $body, 'code' => $code, 'type' => $type);
        if ($attempt < $retry - 1) usleep(500000 * ($attempt + 1));
    }
    throw new Exception('HTTP请求失败：' . $code . ($error ? ' ' . $error : ''));
}

function gdtv_get_wsnode($node) {
    $host = 'tcdn-ws.itouchtv.cn'; $port = 3800;
    $context = stream_context_create(array('ssl' => array(
        'verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true
    )));
    $fp = @stream_socket_client('ssl://' . $host . ':' . $port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
    if (!$fp) throw new Exception('WebSocket连接失败：' . $errstr);
    stream_set_timeout($fp, 10);
    stream_set_blocking($fp, true);
    $key = base64_encode(random_bytes(16));
    fwrite($fp, "GET /connect HTTP/1.1\r\nHost: {$host}:{$port}\r\n" .
        "Upgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: {$key}\r\n" .
        "Sec-WebSocket-Version: 13\r\n\r\n");
    $response = '';
    while (strpos($response, "\r\n\r\n") === false && !feof($fp)) {
        $response .= fread($fp, 4096);
        if (strlen($response) > 8192) break;
    }
    if (strpos($response, ' 101 ') === false && strpos($response, "\n101 ") === false) {
        fclose($fp); throw new Exception('WebSocket Upgrade失败');
    }
    $payload = json_encode(array('route' => 'getwsparam', 'message' => $node), JSON_UNESCAPED_SLASHES);
    $length = strlen($payload);
    $mask = random_bytes(4);
    if ($length < 126) $header = chr(0x81) . chr(0x80 | $length);
    elseif ($length <= 65535) $header = chr(0x81) . chr(0x80 | 126) . pack('n', $length);
    else $header = chr(0x81) . chr(0x80 | 127) . pack('J', $length);
    $masked = '';
    for ($i = 0; $i < $length; $i++) $masked .= $payload[$i] ^ $mask[$i % 4];
    fwrite($fp, $header . $mask . $masked);
    $h = fread($fp, 2);
    if (strlen($h) < 2) { fclose($fp); throw new Exception('WS 不完整'); }
    $len = ord($h[1]) & 0x7f;
    if ($len === 126) { $t = fread($fp, 2); $u = unpack('n', $t); $len = $u[1]; }
    elseif ($len === 127) { $t = fread($fp, 8); $p = unpack('N2', $t); $len = $p[1] * 4294967296 + $p[2]; }
    $data = '';
    while (strlen($data) < $len && !feof($fp)) $data .= fread($fp, $len - strlen($data));
    fclose($fp);
    $json = json_decode($data, true);
    if (!is_array($json) || empty($json['wsnode'])) throw new Exception('wsnode 缺失');
    return $json['wsnode'];
}

function gdtv_absolute_url($url, $base) {
    if (preg_match('#^https?://#i', $url)) return $url;
    if ($url[0] === '/') {
        $p = parse_url($base);
        return $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') . $url;
    }
    return rtrim(substr($base, 0, strrpos($base, '/') + 1), '/') . '/' . $url;
}

function gdtv_rewrite_m3u8($content, $base) {
    $lines = preg_split('/\r\n|\r|\n/', $content);
    $out = array();
    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '') { $out[] = $line; continue; }
        if (stripos($trim, '#EXT-X-KEY') === 0) {
            $line = preg_replace_callback('/URI=("|\')([^"\']+)\1/i', function ($m) use ($base) {
                return 'URI=' . $m[1] . gdtv_absolute_url($m[2], $base) . $m[1];
            }, $line);
            $out[] = $line; continue;
        }
        if ($trim[0] === '#') { $out[] = $line; continue; }
        $out[] = gdtv_absolute_url($trim, $base);
    }
    return implode("\n", $out) . "\n";
}

function gdtv_headers_for($url) {
    global $GDTV_FALLBACK_HEADERS;
    $host = parse_url($url, PHP_URL_HOST);
    if ($host && (stripos($host, 'gdtv') !== false || stripos($host, 'itouchtv') !== false)) {
        return array(
            'User-Agent: Mozilla/5.0 (Linux; U; Android 9)', 'Accept: */*',
            'Connection: keep-alive',
            'Referer: https://www.gdtv.cn/', 'Origin: https://www.gdtv.cn'
        );
    }
    return $GDTV_FALLBACK_HEADERS;
}

function gdtv_probe_m3u8($url, $timeout = 5) {
    if (strpos($url, 'webview://') === 0) return true;
    try { $r = gdtv_http_request($url, 'GET', gdtv_headers_for($url), $timeout, false, 1); }
    catch (Exception $e) { return false; }
    if (!is_array($r) || $r['code'] !== 200) return false;
    $text = $r['body'];
    if (strpos(substr($text, 0, 300), '#EXTM3U') === false) return false;
    foreach (explode("\n", $text) as $line) {
        $line = trim($line);
        if ($line !== '' && $line[0] !== '#') return true;
    }
    return strpos($text, '#EXTINF') !== false;
}

function gdtv_pick_fallback($urls) {
    foreach ($urls as $u) if (gdtv_probe_m3u8($u)) return $u;
    return '';
}

function gdtv_get_official_url($cid) {
    try {
        $r = gdtv_http_request('https://tcdn-api.itouchtv.cn/getParam', 'GET', array(), 10);
        $p = json_decode($r['body'], true);
        if (empty($p['node'])) return '';
        $wsnode = gdtv_get_wsnode($p['node']);
        $api = 'https://gdtv-api.gdtv.cn/api/tv/v2/tvChannel/' . rawurlencode($cid) .
            '?node=' . rawurlencode(base64_encode($wsnode));
        try { gdtv_http_request($api, 'OPTIONS', array(), 10); } catch (Exception $e) {}
        $timestamp = (string)round(microtime(true) * 1000);
        $signature = base64_encode(hash_hmac('sha256', "GET\n{$api}\n{$timestamp}\n", GDTV_SIGN_KEY, true));
        $headers = array(
            'X-Itouchtv-Ca-Key: ' . GDTV_API_KEY,
            'X-Itouchtv-Ca-Signature: ' . $signature,
            'X-Itouchtv-Ca-Timestamp: ' . $timestamp,
            'X-Itouchtv-Client: WEB_M',
            'X-Itouchtv-Device-Id: WEBM_' . md5(uniqid())
        );
        $r = gdtv_http_request($api, 'GET', $headers, 15);
        $data = json_decode($r['body'], true);
        if (empty($data['playUrl'])) return '';
        $play = is_string($data['playUrl']) ? json_decode($data['playUrl'], true) : $data['playUrl'];
        if (empty($play['hd'])) return '';
        return $play['hd'];
    } catch (Exception $e) { return ''; }
}

function gdtv_get_play_url($cid) {
    global $GDTV_FALLBACK, $GDTV_PREFER_FALLBACK;
    $fallbacks = isset($GDTV_FALLBACK[$cid]) ? $GDTV_FALLBACK[$cid] : array();
    if (!empty($fallbacks) && $GDTV_PREFER_FALLBACK) {
        $alt = gdtv_pick_fallback($fallbacks);
        if ($alt !== '') return array('url' => $alt, 'type' => 'fallback');
    }
    $official = gdtv_get_official_url($cid);
    if ($official !== '') return array('url' => $official, 'type' => 'official');
    if (!empty($fallbacks)) {
        $alt = gdtv_pick_fallback($fallbacks);
        if ($alt !== '') return array('url' => $alt, 'type' => 'fallback');
    }
    return array('url' => '', 'type' => 'none');
}

function source_gdtv($id) {
    global $GDTV_CHANNELS;
    $cid = (int)$id;
    if (!isset($GDTV_CHANNELS[$cid])) return array('error' => '无效频道ID');
    $result = gdtv_get_play_url($cid);
    $playUrl = $result['url'];
    if ($playUrl === '') return array('error' => '无法获取播放地址');
    if (strpos($playUrl, 'webview://') === 0) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'webview' => substr($playUrl, 10),
            'jscode' => '(function(){document.querySelector("video")?.play()})();',
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    try {
        $headers = gdtv_headers_for($playUrl);
        $r = gdtv_http_request($playUrl, 'GET', $headers, 15);
    } catch (Exception $e) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'parse' => 0, 'url' => $playUrl,
            'header' => array('User-Agent' => 'Mozilla/5.0 (Linux; U; Android 9)', 'Referer' => 'https://www.gdtv.cn/'),
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if (!is_array($r) || $r['code'] < 200 || $r['code'] >= 300) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'parse' => 0, 'url' => $playUrl,
            'header' => array('User-Agent' => 'Mozilla/5.0 (Linux; U; Android 9)', 'Referer' => 'https://www.gdtv.cn/'),
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    header('Content-Type: application/vnd.apple.mpegurl; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Access-Control-Allow-Origin: *');
    return gdtv_rewrite_m3u8($r['body'], $playUrl);
}

// ==================== 5.5 咪咕 ====================
function migu_get_play_url($pid, $rateType) {
    $t = (string)intval(microtime(true) * 1000);
    $v = '2600034600';
    $vid = $v . '-99000-201600010010028';
    $cid = md5((string)intval(microtime(true) * 1000));
    $h = array('AppVersion: ' . $v, 'TerminalId: android', 'X-UP-CLIENT-CHANNEL-ID: ' . $vid, 'ClientId: ' . $cid);
    if ($pid != '641886683' && $pid != '641886773') $h[] = 'appCode: miguvideo_default_android';
    $s = $t . $pid . substr($v, 0, 8);
    $m = md5($s);
    $salt = str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT) . '25';
    $sfx = '2cac4f2c6c3346a5b34e085725ef7e33migu' . substr($salt, 0, 4);
    $sign = md5($m . $sfx);
    $u = 'https://play.miguvideo.com/playurl/v1/play/playurl?sign=' . $sign . '&rateType=' . $rateType
        . '&contId=' . $pid . '&timestamp=' . $t . '&salt=' . $salt
        . '&flvEnable=true&super4k=true&h265N=true&4kvivid=true&2Kvivid=true&vivid=2';
    list($r) = http_get($u, $h);
    $j = json_decode($r, true);
    if (!isset($j['body']['urlInfo']['url'])) return null;
    $url = $j['body']['urlInfo']['url'];
    if (!preg_match('/&puData=([^&]+)/', $url, $mm)) return null;
    $dd = migu_get_ddcalcu($mm[1], $pid);
    return $url . '&ddCalcu=' . $dd . '&sv=10004&ct=android';
}

function migu_get_ddcalcu($puData, $pid) {
    $keys = 'cdabyzwxkl';
    $dd = '';
    $n = strlen($puData);
    for ($i = 0; $i < $n / 2; $i++) {
        $dd .= $puData[$n - $i - 1] . $puData[$i];
        if ($i == 1) $dd .= 'v';
        if ($i == 2) $dd .= $keys[intval(substr(date('Ymd'), 2, 1))];
        if ($i == 3) $dd .= $keys[intval(substr($pid, 6, 1))];
        if ($i == 4) $dd .= 'a';
    }
    return $dd;
}

function migu_resolve_playurl($pid, $rateType) {
    $pre = migu_get_play_url($pid, $rateType);
    if (!$pre) return null;
    $cur = $pre;
    for ($i = 0; $i < 6; $i++) {
        list($r, $info) = http_get($cur, array('User-Agent: MiguVideo/6.2.30'), 15, true, false);
        $loc = null;
        if (preg_match('/^Location: (.*)$/mi', $r, $lm)) $loc = trim($lm[1]);
        if (!$loc || $info['http_code'] != 302) return $cur;
        if (strpos($loc, 'http://bofang') === 0) return $cur;
        $cur = $loc;
    }
    return $cur;
}

function source_migu($pid) {
    $loc = migu_resolve_playurl($pid, 3);
    if (!$loc) return array('error' => '获取失败');
    header('Location: ' . $loc);
    exit;
}

function source_migu_list() {
    list($r) = http_get('https://program-sc.miguvideo.com/live/v2/tv-data/1ff892f2b5ab4a79be6e25b69d2f5d05');
    $j = json_decode($r, true);
    $liveList = isset($j['body']['liveList']) ? $j['body']['liveList'] : array();
    $filtered = array();
    foreach ($liveList as $c) if (!isset($c['name']) || $c['name'] != '热门') $filtered[] = $c;
    usort($filtered, function($a, $b) {
        $na = isset($a['name']) ? $a['name'] : '';
        $nb = isset($b['name']) ? $b['name'] : '';
        if ($na == '央视') return -1;
        if ($nb == '央视') return 1;
        return 0;
    });
    header('Content-Type: text/plain; charset=utf-8');
    echo "#EXTM3U x-tvg-url=\"https://develop202.github.io/migu_video/playback.xml\"\n";
    $self = self_url();
    foreach ($filtered as $cat) {
        $cid = isset($cat['vomsID']) ? $cat['vomsID'] : '';
        if (!$cid) continue;
        list($r2) = http_get('https://program-sc.miguvideo.com/live/v2/tv-data/' . $cid);
        $j2 = json_decode($r2, true);
        $dataList = isset($j2['body']['dataList']) ? $j2['body']['dataList'] : array();
        foreach ($dataList as $ch) {
            $name = isset($ch['name']) ? $ch['name'] : '?';
            $pid = isset($ch['pID']) ? $ch['pID'] : null;
            if (!$pid) continue;
            $logo = isset($ch['pics']['highResolutionH']) ? $ch['pics']['highResolutionH'] : '';
            $catname = isset($cat['name']) ? $cat['name'] : '';
            echo '#EXTINF:-1 tvg-id="' . $name . '" tvg-name="' . $name . '" tvg-logo="' . $logo .
                '" group-title="' . $catname . '",' . $name . "\n";
            echo $self . '?pid=' . $pid . "\n";
        }
    }
    exit;
}

// ==================== 5.6 凤凰秀 ====================
$FHX_CHANNELS = array(
    'fhzw' => array('f7f48462-9b13-485b-8101-7b54716411ec', '凤凰中文'),
    'fhzx' => array('7c96b084-60e1-40a9-89c5-682b994fb680', '凤凰资讯'),
    'fhhk' => array('15e02d92-1698-416c-af2f-3e9a872b4d78', '凤凰香港')
);

function source_fhx($id, $playseek) {
    global $FHX_CHANNELS, $FHX_PHONE;
    if (!isset($FHX_CHANNELS[$id])) return array('error' => '无效频道ID');
    $uuid = $FHX_CHANNELS[$id][0];
    $token = !empty($FHX_PHONE) ? fhx_get_token() : '';
    $url = fhx_try_quality($uuid, 'FHD', $playseek, $token);
    if (!$url) $url = fhx_try_quality($uuid, 'HD', $playseek, $token);
    if (!$url) return array('error' => '无法获取播放地址');
    return array('parse' => 0, 'url' => $url, 'header' => array(
        'User-Agent' => 'Dalvik/2.1.0 (Linux; U; Android 11; M2012K11AC Build/RKQ1.200826.002)',
        'Referer' => 'dispatch.fengshows.cn'
    ));
}

function fhx_try_quality($uuid, $quality, $playseek, $token) {
    if (empty($playseek)) {
        $api = 'https://m.fengshows.com/api/v3/hub/live/auth-url?live_id=' . $uuid . '&live_qa=' . $quality;
    } else {
        $parts = explode('-', $playseek);
        if (count($parts) != 2) return false;
        $api = 'https://m.fengshows.com/api/v3/hub/live/auth-url?live_id=' . $uuid .
            '&live_qa=' . $quality . '&play_type=replay&ps_time=' . fhx_time_to_hex($parts[0]) .
            '&pe_time=' . fhx_time_to_hex($parts[1]);
    }
    $headers = array(
        'User-Agent: Mozilla/5.0 (Linux; Android 10; SM-G960U) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.181 Mobile Safari/537.36',
        'Referer: https://m.fengshows.com/',
        'Origin: https://m.fengshows.com'
    );
    if (!empty($token)) $headers[] = 'Token: ' . $token;
    list($r) = http_get($api, $headers);
    $j = json_decode($r, true);
    if (isset($j['data']['live_url']) && strpos($j['data']['live_url'], 'http') === 0) return $j['data']['live_url'];
    return false;
}

function fhx_time_to_hex($timeStr) {
    $ts = strtotime(substr($timeStr, 0, 4) . '-' . substr($timeStr, 4, 2) . '-' . substr($timeStr, 6, 2) .
        ' ' . substr($timeStr, 8, 2) . ':' . substr($timeStr, 10, 2) . ':' . substr($timeStr, 12, 2));
    return $ts === false ? '' : dechex($ts);
}

function fhx_get_token() {
    global $FHX_PHONE, $FHX_PWD, $FHX_PREFIX;
    if (empty($FHX_PHONE) || empty($FHX_PWD)) return '';
    $cache = cache_get('fhx_token');
    if ($cache && isset($cache['token']) && isset($cache['expire']) && time() < $cache['expire']) return $cache['token'];
    $headers = array('Content-Type: application/json');
    $body = json_encode(array(
        'code' => $FHX_PREFIX,
        'keep_alive' => false,
        'password' => $FHX_PWD,
        'phone' => $FHX_PHONE
    ));
    $ch = curl_init('https://m.fengshows.com/api/v3/mp/user/login');
    curl_setopt_array($ch, array(
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER => $headers
    ));
    $r = curl_exec($ch);
    curl_close($ch);
    $j = json_decode($r, true);
    if (isset($j['message']) && $j['message'] == 'ok' && isset($j['data']['token'])) {
        $token = $j['data']['token'];
        cache_set('fhx_token', array('token' => $token, 'expire' => time() + 2592000), 2592000);
        return $token;
    }
    return '';
}

// ==================== 5.7 河南（含南阳、郑州）====================
$HENAN_CHANNELS = array(
    'hnws_hn' => 145, 'hnds' => 141, 'hnms' => 146, 'hmfz' => 147,
    'hndsj' => 148, 'hnxw' => 149, 'htgw' => 150, 'hngg' => 151,
    'hnxc' => 152, 'hnly' => 154, 'wwbk' => 155, 'wspd' => 156,
    'jczy' => 157, 'gxpd_hn' => 194,
    'zz1' => 197, 'kf1' => 198, 'pds1' => 205, 'ay1' => 206,
    'hb1' => 207, 'xx1' => 208, 'jz1' => 209, 'py1' => 219,
    'xc1' => 220, 'lh1' => 221, 'smx1' => 222, 'ny1' => 223,
    'sq1' => 224, 'xy1' => 225, 'zk1' => 226, 'zmd1' => 227,
    'jy1' => 228,
);
$NANYANG_CHANNELS = array('nyxwzh' => 158, 'nygg' => 159, 'nykj' => 160);
$ZHENGZHOU_CHANNELS = array(
    'zzxwzh' => 103, 'zzsd' => 104, 'zzwtly' => 105,
    'zzyj' => 106, 'zzfnet' => 107, 'zzdssh' => 108,
);
$HENAN_NAMES = array(
    'hnws_hn' => '河南卫视', 'hnds' => '河南都市', 'hnms' => '河南民生',
    'hmfz' => '河南法治', 'hndsj' => '河南电视剧', 'hnxw' => '河南新闻',
    'htgw' => '欢腾购物', 'hngg' => '河南公共', 'hnxc' => '河南乡村',
    'hnly' => '河南梨园', 'wwbk' => '文物宝库', 'wspd' => '武术世界',
    'jczy' => '睛彩中原', 'gxpd_hn' => '国学频道',
    'zz1' => '郑州新闻综合', 'kf1' => '开封新闻综合', 'pds1' => '平顶山新闻综合',
    'ay1' => '安阳新闻综合', 'hb1' => '鹤壁新闻综合', 'xx1' => '新乡新闻综合',
    'jz1' => '焦作新闻综合', 'py1' => '濮阳新闻综合', 'xc1' => '许昌新闻综合',
    'lh1' => '漯河新闻综合', 'smx1' => '三门峡新闻综合', 'ny1' => '南阳新闻综合',
    'sq1' => '商丘新闻综合', 'xy1' => '信阳新闻综合', 'zk1' => '周口新闻综合',
    'zmd1' => '驻马店新闻综合', 'jy1' => '济源新闻综合',
    'nyxwzh' => '南阳新闻综合', 'nygg' => '南阳公共', 'nykj' => '南阳科教',
    'zzxwzh' => '郑州新闻综合', 'zzsd' => '郑州商都频道', 'zzwtly' => '郑州文体旅游',
    'zzyj' => '郑州豫剧频道', 'zzfnet' => '郑州妇女儿童', 'zzdssh' => '郑州都市生活',
);

function hntv_http_get($url, $timeout = 15) {
    $t = time();
    $sign = hash('sha256', '6ca114a836ac7d73' . $t);
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false, CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => array(
            'timestamp:' . $t, 'sign:' . $sign,
            'User-Agent: Mozilla/5.0 (Linux; Android 10) AppleWebKit/537.36',
        ),
    ));
    $d = curl_exec($ch);
    $err = curl_errno($ch);
    curl_close($ch);
    if ($err || $d === false) return false;
    return $d;
}

function hntv_error($msg, $code = 502) {
    header('HTTP/1.1 ' . $code . ' Error');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('error' => $msg), JSON_UNESCAPED_UNICODE);
    exit;
}

function play_henan($id, $cid) {
    $d = hntv_http_get('https://pubmod.hntv.tv/program/getAuth/channel/channelIds/1/' . $cid);
    if ($d === false || $d === '') hntv_error('API请求失败');
    $j = json_decode($d);
    if ($j === null || !is_array($j)) hntv_error('API返回数据异常');
    if (count($j) === 0) hntv_error('该频道暂无可用源', 404);
    $item = $j[0];
    $playurl = '';
    if (isset($item->video_streams) && is_array($item->video_streams) && count($item->video_streams) > 0) {
        $playurl = $item->video_streams[0];
    }
    if ($playurl === '' && isset($item->streams) && is_array($item->streams) && count($item->streams) > 0) {
        $playurl = $item->streams[0];
    }
    if (empty($playurl) || !is_string($playurl) || strpos($playurl, 'http') !== 0) {
        hntv_error('未找到有效播放地址', 404);
    }
    header('Location: ' . $playurl);
    exit;
}

function play_nanyang($id, $cid) {
    $d = hntv_http_get('https://ny-pubmod.nydt.cn/program/getAuth/live/class/nanyangradio/15');
    if ($d === false || $d === '') hntv_error('API请求失败');
    $j = json_decode($d, true);
    if ($j === null || !is_array($j)) hntv_error('API返回数据异常');
    $live = '';
    foreach ($j as $v) {
        if (isset($v['cid']) && $v['cid'] == $cid) {
            if (isset($v['video_streams']) && is_array($v['video_streams']) && count($v['video_streams']) > 0) {
                $live = $v['video_streams'][0];
            }
            break;
        }
    }
    if (empty($live) || !is_string($live) || strpos($live, 'http') !== 0) hntv_error('未找到该频道的播放地址', 404);
    $m3u8Content = @file_get_contents($live);
    if ($m3u8Content === false || $m3u8Content === '') hntv_error('无法获取播放列表');
    $playurl = strstr($m3u8Content, 'http');
    if ($playurl === false || strpos($playurl, 'tvcdn') === false) {
        header('Content-Type: application/vnd.apple.mpegurl');
        echo $m3u8Content; exit;
    }
    $parts = explode('tvcdn', $playurl);
    if (!isset($parts[1])) {
        header('Content-Type: application/vnd.apple.mpegurl');
        echo $m3u8Content; exit;
    }
    $p = 'http://61.184.6.65/tvcdn' . $parts[1];
    $p = strtok($p, "\r\n");
    $stream = @file_get_contents($p);
    if ($stream === false || $stream === '') {
        header('Content-Type: application/vnd.apple.mpegurl');
        echo $m3u8Content; exit;
    }
    $burl = dirname($p) . '/';
    $out = preg_replace('/(.*?.ts)/i', $burl . '$1', $stream);
    header('Content-Type: application/vnd.apple.mpegurl');
    echo ($out === null || $out === '') ? $stream : $out;
    exit;
}

function play_zhengzhou($id, $cid) {
    $apiUrl = 'http://mapi-new.zztv.tv/api/v1/channel.php?channel_id=' . $cid;
    $ctx = stream_context_create(array('http' => array(
        'timeout' => 15,
        'user_agent' => 'Mozilla/5.0 (Linux; Android 10) AppleWebKit/537.36',
    )));
    $d = @file_get_contents($apiUrl, false, $ctx);
    if ($d === false || $d === '') hntv_error('API接口暂不可用（mapi-new.zztv.tv 当前返回404）');
    $j = json_decode($d, true);
    if ($j === null || !is_array($j) || count($j) === 0) hntv_error('API返回数据异常或为空');
    $m3u8 = isset($j[0]['m3u8']) ? $j[0]['m3u8'] : '';
    if (empty($m3u8) || !is_string($m3u8) || strpos($m3u8, 'http') !== 0) hntv_error('未找到有效的m3u8播放地址', 404);
    header('Location: ' . $m3u8);
    exit;
}

// ==================== 5.8 自动源识别 ====================
function auto_detect_source($id, $pid) {
    global $YSP_CHANNELS, $BJ_CHANNELS, $AIQILU_CHANNELS, $GDTV_CHANNELS, $FHX_CHANNELS;
    global $HENAN_CHANNELS, $NANYANG_CHANNELS, $ZHENGZHOU_CHANNELS;

    if (!empty($pid)) return 'migu';
    if (empty($id)) return null;

    if (ctype_digit((string)$id) && isset($GDTV_CHANNELS[(int)$id])) return 'gdtv';

    if (isset($HENAN_CHANNELS[$id])) return 'henan';
    if (isset($NANYANG_CHANNELS[$id])) return 'nanyang';
    if (isset($ZHENGZHOU_CHANNELS[$id])) return 'zhengzhou';

    if (strpos($id, 'fh') === 0 && isset($FHX_CHANNELS[$id])) return 'fhx';
    if ((strpos($id, 'kaku') === 0 || strpos($id, 'btv') === 0) && isset($BJ_CHANNELS[$id])) return 'beijing';
    if (($id === 'bjws4k' || $id === 'bjjs') && isset($BJ_CHANNELS[$id])) return 'beijing';
    if (isset($YSP_CHANNELS[$id])) return 'ysp';
    if (isset($AIQILU_CHANNELS[$id])) return 'aiqilu';
    if (isset($BJ_CHANNELS[$id])) return 'beijing';

    return null;
}

// ==================== 6. 主路由 ====================
function main() {
    global $YSP_CHANNELS, $BJ_CHANNELS, $AIQILU_CHANNELS, $GDTV_CHANNELS, $GDTV_CATS, $FHX_CHANNELS;
    global $HENAN_CHANNELS, $NANYANG_CHANNELS, $ZHENGZHOU_CHANNELS, $HENAN_NAMES;

    if (php_sapi_name() === 'cli' || !isset($_SERVER['HTTP_HOST'])) {
        $args = array();
        foreach ($argv as $arg) {
            if (strpos($arg, '=') !== false) {
                list($k, $v) = explode('=', $arg, 2);
                $args[$k] = $v;
            }
        }
        $_GET = array_merge($_GET, $args);
    }

    $source = isset($_GET['source']) ? $_GET['source'] : '';
    $list = isset($_GET['list']) ? $_GET['list'] : '';
    $id = isset($_GET['id']) ? $_GET['id'] : '';
    $pid = isset($_GET['pid']) ? $_GET['pid'] : '';
    $playseek = isset($_GET['playseek']) ? $_GET['playseek'] : '';

    // 聚合 TXT 列表
    if ($list === 'txt' && empty($source)) {
        header('Content-Type: text/plain; charset=utf-8');
        $self = self_url();
        echo "央视频,#genre#\n";
        foreach ($YSP_CHANNELS as $cid => $info) {
            $cn = strtoupper($cid);
            $name = (substr($cn, 0, 4) == 'CCTV' || substr($cn, 0, 4) == 'CGTN') ? $cn : $info[2];
            echo $name . ',' . $self . '?id=' . $cid . "\n";
        }
        echo "\n北京台,#genre#\n";
        foreach ($BJ_CHANNELS as $cid => $info) echo $info[1] . ',' . $self . '?id=' . $cid . "\n";
        echo "\n爱齐鲁,#genre#\n";
        foreach ($AIQILU_CHANNELS as $cid => $info) echo $info[2] . ',' . $self . '?id=' . $cid . "\n";
        foreach ($GDTV_CATS as $cat) {
            echo "\n" . $cat['name'] . ",#genre#\n";
            foreach ($cat['ids'] as $cid) {
                $name = isset($GDTV_CHANNELS[$cid]) ? $GDTV_CHANNELS[$cid] : ('频道' . $cid);
                echo $name . ',' . $self . '?id=' . $cid . "\n";
            }
        }
        echo "\n凤凰秀,#genre#\n";
        foreach ($FHX_CHANNELS as $cid => $info) echo $info[1] . ',' . $self . '?id=' . $cid . "\n";
        // 河南
        echo "\n河南省级,#genre#\n";
        $province_ids = array('hnws_hn','hnds','hnms','hmfz','hndsj','hnxw','htgw','hngg','hnxc','hnly','wwbk','wspd','jczy','gxpd_hn');
        foreach ($province_ids as $key) {
            if (isset($HENAN_CHANNELS[$key])) echo $HENAN_NAMES[$key] . ',' . $self . '?id=' . $key . "\n";
        }
        echo "\n河南地方,#genre#\n";
        foreach ($HENAN_CHANNELS as $key => $cid) {
            if (!in_array($key, $province_ids)) echo $HENAN_NAMES[$key] . ',' . $self . '?id=' . $key . "\n";
        }
        echo "\n南阳频道,#genre#\n";
        foreach ($NANYANG_CHANNELS as $key => $cid) echo $HENAN_NAMES[$key] . ',' . $self . '?id=' . $key . "\n";
        echo "\n郑州频道,#genre#\n";
        foreach ($ZHENGZHOU_CHANNELS as $key => $cid) echo $HENAN_NAMES[$key] . ',' . $self . '?id=' . $key . "\n";
        exit;
    }

    // 咪咕 M3U
    if ($source === 'migu' && ($list === '1' || $list === 'm3u')) return source_migu_list();

    // 各源播放
    $result = null;
    switch ($source) {
        case 'ysp': $result = source_ysp($id, $playseek); break;
        case 'beijing': $result = source_beijing($id); break;
        case 'aiqilu': $result = source_aiqilu($id); break;
        case 'gdtv': $result = source_gdtv($id); break;
        case 'migu': $result = source_migu($pid); break;
        case 'fhx': $result = source_fhx($id, $playseek); break;
        case 'henan': play_henan($id, $HENAN_CHANNELS[$id]); break;
        case 'nanyang': play_nanyang($id, $NANYANG_CHANNELS[$id]); break;
        case 'zhengzhou': play_zhengzhou($id, $ZHENGZHOU_CHANNELS[$id]); break;
        default:
            $auto = auto_detect_source($id, $pid);
            if ($auto === 'ysp') $result = source_ysp($id, $playseek);
            elseif ($auto === 'beijing') $result = source_beijing($id);
            elseif ($auto === 'aiqilu') $result = source_aiqilu($id);
            elseif ($auto === 'gdtv') $result = source_gdtv($id);
            elseif ($auto === 'migu') $result = source_migu($pid);
            elseif ($auto === 'fhx') $result = source_fhx($id, $playseek);
            elseif ($auto === 'henan') play_henan($id, $HENAN_CHANNELS[$id]);
            elseif ($auto === 'nanyang') play_nanyang($id, $NANYANG_CHANNELS[$id]);
            elseif ($auto === 'zhengzhou') play_zhengzhou($id, $ZHENGZHOU_CHANNELS[$id]);
            else $result = array('error' => '无法识别频道: ' . $id);
    }

    if (is_string($result)) { echo $result; exit; }
    if (is_array($result)) {
        if (isset($result['error'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('parse' => 0, 'url' => '', 'error' => $result['error']));
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

// ==================== 7. 入口执行 ====================
main();