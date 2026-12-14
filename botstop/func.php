<?php
function getUsferIP(){
    if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) {
        $_SERVER['REMOTE_ADDR'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
        $_SERVER['HTTP_CLIENT_IP'] = $_SERVER["HTTP_CF_CONNECTING_IP"];
    }
    
    $client  = @$_SERVER['HTTP_CLIENT_IP'];
    $forward = @$_SERVER['HTTP_X_FORWARDED_FOR'];
    $remote  = $_SERVER['REMOTE_ADDR'];

    if(filter_var($client, FILTER_VALIDATE_IP)){
        $ip = $client;
    } elseif(filter_var($forward, FILTER_VALIDATE_IP)) {
        $ip = $forward;
    } else {
        $ip = $remote;
    }

    return $ip;
}

$ip = getUsferIP();

function isBot() {
    $blockedUserAgents = 'googlebot|bot|Googlebot-Mobile|Googlebot-Image|Google favicon|Mediapartners-Google|bingbot|slurp|java|wget|curl|Commons-HttpClient|Python-urllib|libwww|httpunit|nutch|phpcrawl|msnbot|jyxobot|FAST-WebCrawler|FAST Enterprise Crawler|biglotron|teoma|convera|seekbot|gigablast|exabot|ngbot|ia_archiver|GingerCrawler|webmon |httrack|webcrawler|grub.org|UsineNouvelleCrawler|antibot|netresearchserver|speedy|fluffy|bibnum.bnf|findlink|msrbot|panscient|yacybot|AISearchBot|IOI|ips-agent|tagoobot|MJ12bot|dotbot|woriobot|yanga|buzzbot|mlbot|yandexbot|purebot|Linguee Bot|Voyager|CyberPatrol|voilabot|baiduspider|citeseerxbot|spbot|twengabot|postrank|turnitinbot|scribdbot|page2rss|sitebot|linkdex|Adidxbot|blekkobot|ezooms|dotbot|Mail.RU_Bot|discobot|heritrix|findthatfile|europarchive.org|NerdByNature.Bot|sistrix crawler|ahrefsbot|Aboundex|domaincrawler|wbsearchbot|summify|ccbot|edisterbot|seznambot|ec2linkfinder|gslfbot|aihitbot|intelium_bot|yeti|RetrevoPageAnalyzer|lb-spider|sogou|lssbot|careerbot|wotbox|wocbot|ichiro|DuckDuckBot|lssrocketcrawler|drupact|webcompanycrawler|acoonbot|openindexspider|gnam gnam spider|web-archive-net.com.bot|backlinkcrawler|coccoc|integromedb|content crawler spider|toplistbot|seokicks-robot|it2media-domain-crawler|ip-web-crawler.com|siteexplorer.info|elisabot|proximic|changedetection|blexbot|arabot|WeSEE:Search|niki-bot|CrystalSemanticsBot|rogerbot|360Spider|psbot|InterfaxScanBot|Lipperhey SEO Service|CC Metadata Scaper|g00g1e.net|GrapeshotCrawler|urlappendbot|brainobot|fr-crawler|binlar|SimpleCrawler|Livelapbot|Twitterbot|cXensebot|smtbot|bnf.fr_bot|A6-Indexer|ADmantX|Facebot|Twitterbot|OrangeBot|memorybot|AdvBot|MegaIndex|SemanticScholarBot|ltx71|nerdybot|xovibot|BUbiNG|Qwantify|archive.org_bot|Applebot|TweetmemeBot|crawler4j|findxbot|SemrushBot|yoozBot|lipperhey|y!j-asr|Domain Re-Animator Bot';

    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    return preg_match('/(' . preg_quote($blockedUserAgents, '/') . ')/i', $userAgent);
}

function isExcessiveRequests($maxRequests = 10, $timeWindow = 3) {
    $timestamp = time();
    $requests = 0;
    $ip = getUsferIP();

    if (isset($_SESSION['gasx_bot_blocker'][$ip])) {
        list($lastRequest, $requestCount) = $_SESSION['gasx_bot_blocker'][$ip];

        if ($timestamp - $lastRequest < $timeWindow) {
            $requests = $requestCount;
        }
    }

    $requests++;

    $_SESSION['gasx_bot_blocker'][$ip] = [$timestamp, $requests];

    return $requests > $maxRequests;
}

// Dosyaları indirme ve işleme
function downloadAndSaveJson($url, $savePath) {
    if (!file_exists($savePath)) { // Dosya varsa, indirilmiyor
        $jsonData = file_get_contents($url);
        if ($jsonData) {
            file_put_contents($savePath, $jsonData);
        }
    }
    return json_decode(file_get_contents($savePath), true);
}

function downloadAndProcessTextFile($url, $savePath) {
    if (!file_exists($savePath)) { // Dosya varsa, indirilmiyor
        $fileData = file_get_contents($url);
        if ($fileData) {
            file_put_contents($savePath, $fileData);
        }
    }
    return explode("\n", trim(file_get_contents($savePath)));
}

function addBlockedRanges(&$blockedRanges, $ranges, $isJson = true) {
    if ($isJson) {
        foreach ($ranges as $range) {
            if (isset($range['ipv4Prefix'])) {
                $blockedRanges[] = $range['ipv4Prefix'];
            }
            if (isset($range['ipv6Prefix'])) {
                $blockedRanges[] = $range['ipv6Prefix'];
            }
        }
    } else {
        foreach ($ranges as $range) {
            if (!empty($range)) {
                $blockedRanges[] = $range;
            }
        }
    }
}

$blockedRanges = array();
$jsonsFolder = __DIR__ . '/jsons';
if (!file_exists($jsonsFolder)) {
    mkdir($jsonsFolder, 0755, true);
}


// Dosyaları indirme ve işleme
$googlebot = downloadAndSaveJson('https://developers.google.com/search/apis/ipranges/googlebot.json', $jsonsFolder . '/googlebot.json');
$triggeredgoogle = downloadAndSaveJson('https://developers.google.com/search/apis/ipranges/user-triggered-fetchers.json', $jsonsFolder . '/user-triggered-fetchers.json');
$crawlersgoogle = downloadAndSaveJson('https://developers.google.com/search/apis/ipranges/special-crawlers.json', $jsonsFolder . '/special-crawlers.json');
$ipv4gb = downloadAndProcessTextFile('https://raw.githubusercontent.com/lord-alfred/ipranges/main/googlebot/ipv4.txt', $jsonsFolder . '/ipv4.txt');
$ipv6gb = downloadAndProcessTextFile('https://raw.githubusercontent.com/lord-alfred/ipranges/main/googlebot/ipv6.txt', $jsonsFolder . '/ipv6.txt');
$ipv4gb1 = downloadAndProcessTextFile('https://raw.githubusercontent.com/lord-alfred/ipranges/main/google/ipv4.txt', $jsonsFolder . '/ipv4gb1.txt');
$ipv6gb1 = downloadAndProcessTextFile('https://raw.githubusercontent.com/lord-alfred/ipranges/main/google/ipv6.txt', $jsonsFolder . '/ipv6gb1.txt');

// IP aralıklarını engelleme listesine ekleme
addBlockedRanges($blockedRanges, $ipv4gb, false);
addBlockedRanges($blockedRanges, $ipv6gb, false);
addBlockedRanges($blockedRanges, $ipv4gb1, false);
addBlockedRanges($blockedRanges, $ipv6gb1, false);
addBlockedRanges($blockedRanges, $googlebot);
addBlockedRanges($blockedRanges, $triggeredgoogle);
addBlockedRanges($blockedRanges, $crawlersgoogle);

// IP aralıklarını bir .txt dosyasından alacak fonksiyon
function loadRangesFromFile($filePath) {
    $ranges = [];
    
    if (file_exists($filePath)) {
        $data = file_get_contents($filePath);
        $lines = explode("\n", $data);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $ranges[] = $line;
            }
        }
    }
    
    return $ranges;
}

// IP aralıklarını .txt dosyasından yükle
$allowedRanges = loadRangesFromFile(__DIR__ . '/allowed_ranges.txt');
$blockedIpsFile = (__DIR__ . '/blocked_ips.txt');

// IP'nin verilen aralıkta olup olmadığını kontrol etme fonksiyonu
function ipInRange($ip, $range) {
    if (strpos($range, '/') === false) {
        $range .= strpos($range, ':') !== false ? '/128' : '/32';
    }

    list($subnet, $bits) = explode('/', $range);
    $ipBin = inet_pton($ip);
    $subnetBin = inet_pton($subnet);

    if ($ipBin === false || $subnetBin === false) return false;

    $binIp = unpack('A*', $ipBin)[1];
    $binNet = unpack('A*', $subnetBin)[1];

    $bits = (int)$bits;
    $bytes = floor($bits / 8);
    $bitsRemain = $bits % 8;

    if (strncmp($binIp, $binNet, $bytes) !== 0) return false;

    if ($bitsRemain > 0) {
        $ipByte = ord($ipBin[$bytes]);
        $netByte = ord($subnetBin[$bytes]);

        $mask = 0xFF << (8 - $bitsRemain) & 0xFF;
        return ($ipByte & $mask) === ($netByte & $mask);
    }

    return true;
}
$ipAllowed = false;

foreach ($allowedRanges as $range) {
    if (ipInRange($ip, $range)) {
        $ipAllowed = true;
        break;
    }
}
// (Ulusal Siber Olaylara Mudahale Merkezi, Turkish government, Fbi, Googlebots ranges)
$blockedRanges = file_exists('block_ips.txt') ? file('block_ips.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

foreach ($blockedRanges as $range) {
    if (ipInRange($ip, $range)) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Erişim Engellendi (You are a bot!)';
        exit();
    }
}

// Eğer IP 'allowedRanges' içinde değilse erişim engellenir
if (!$ipAllowed) {
    file_put_contents($blockedIpsFile, $ip . PHP_EOL, FILE_APPEND | LOCK_EX);
    header('HTTP/1.1 403 Forbidden');
    echo 'Erişim Engellendi';
    exit();
}

if (isBot()) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Erişim Engellendi';
    exit();
}

if (isExcessiveRequests()) {
    header("HTTP/1.1 403 Forbidden");
    echo '<b><main> Site Yoğunluğu Çok Fazla! Lütfen 3 saniye bekleyiniz. </main></b>';
    echo '
    <script>
        setTimeout(function(){
            location.reload(); 
        }, 3200);
    </script>
    ';
    exit();
}

?>
