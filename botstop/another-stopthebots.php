<?php
$ip = $_SERVER['REMOTE_ADDR'];

/*$ctc2 = file_get_contents("https://ipapi.co/{$ip}/country/");
if ($ctc2 !== 'TR') { //country code
    header("HTTP/1.1 403 Forbidden");
    exit;
}*/
function isBot() {
    $blockedUserAgents = 'googlebot|bot|Googlebot-Mobile|Googlebot-Image|Google favicon|Mediapartners-Google|bingbot|slurp|java|wget|curl|Commons-HttpClient|Python-urllib|libwww|httpunit|nutch|phpcrawl|msnbot|jyxobot|FAST-WebCrawler|FAST Enterprise Crawler|biglotron|teoma|convera|seekbot|gigablast|exabot|ngbot|ia_archiver|GingerCrawler|webmon |httrack|webcrawler|grub.org|UsineNouvelleCrawler|antibot|netresearchserver|speedy|fluffy|bibnum.bnf|findlink|msrbot|panscient|yacybot|AISearchBot|IOI|ips-agent|tagoobot|MJ12bot|dotbot|woriobot|yanga|buzzbot|mlbot|yandexbot|purebot|Linguee Bot|Voyager|CyberPatrol|voilabot|baiduspider|citeseerxbot|spbot|twengabot|postrank|turnitinbot|scribdbot|page2rss|sitebot|linkdex|Adidxbot|blekkobot|ezooms|dotbot|Mail.RU_Bot|discobot|heritrix|findthatfile|europarchive.org|NerdByNature.Bot|sistrix crawler|ahrefsbot|Aboundex|domaincrawler|wbsearchbot|summify|ccbot|edisterbot|seznambot|ec2linkfinder|gslfbot|aihitbot|intelium_bot|yeti|RetrevoPageAnalyzer|lb-spider|sogou|lssbot|careerbot|wotbox|wocbot|ichiro|DuckDuckBot|lssrocketcrawler|drupact|webcompanycrawler|acoonbot|openindexspider|gnam gnam spider|web-archive-net.com.bot|backlinkcrawler|coccoc|integromedb|content crawler spider|toplistbot|seokicks-robot|it2media-domain-crawler|ip-web-crawler.com|siteexplorer.info|elisabot|proximic|changedetection|blexbot|arabot|WeSEE:Search|niki-bot|CrystalSemanticsBot|rogerbot|360Spider|psbot|InterfaxScanBot|Lipperhey SEO Service|CC Metadata Scaper|g00g1e.net|GrapeshotCrawler|urlappendbot|brainobot|fr-crawler|binlar|SimpleCrawler|Livelapbot|Twitterbot|cXensebot|smtbot|bnf.fr_bot|A6-Indexer|ADmantX|Facebot|Twitterbot|OrangeBot|memorybot|AdvBot|MegaIndex|SemanticScholarBot|ltx71|nerdybot|xovibot|BUbiNG|Qwantify|archive.org_bot|Applebot|TweetmemeBot|crawler4j|findxbot|SemrushBot|yoozBot|lipperhey|y!j-asr|Domain Re-Animator Bot';

    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    return preg_match('/(' . preg_quote($blockedUserAgents, '/') . ')/i', $userAgent);
}

function isExcessiveRequests($maxRequests = 10, $timeWindow = 3) {
    $timestamp = time();
    $requests = 0;
    $ip = $_SERVER['REMOTE_ADDR'];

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

// (Ulusal Siber Olaylara Müdahale Merkezi, Turkish government, Fbi, Googlebots ranges)
$blockedRangesFromFile = file(__DIR__ . '\blocked_ranges.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$blockedRanges = [];
foreach ($blockedRangesFromFile as $range) {
    $blockedRanges[] = trim($range);
}

/*
$googlebot = file_get_contents('https://developers.google.com/search/apis/ipranges/googlebot.json');
$triggeredgoogle = file_get_contents('https://developers.google.com/search/apis/ipranges/user-triggered-fetchers.json');
$crawlersgoogle = file_get_contents('https://developers.google.com/search/apis/ipranges/special-crawlers.json');

$datax1 = json_decode($googlebot, true);
$datax2 = json_decode($triggeredgoogle, true);
$datax3 = json_decode($crawlersgoogle, true);

function addBlockedRanges(&$blockedRanges, $data) {
    foreach ($data['prefixes'] as $prefix) {
        if (isset($prefix['ipv4Prefix'])) {
            $blockedRanges[] = $prefix['ipv4Prefix'];
        }
        if (isset($prefix['ipv6Prefix'])) {
            $blockedRanges[] = $prefix['ipv6Prefix'];
        }
    }
}*/

function ipInRange($ip, $range) {
    if (strpos($range, ':') === false) {
        // IPv4
        list($subnet, $bits) = explode('/', $range);
        $ip = ip2long($ip);
        $subnet = ip2long($subnet);
        $mask = -1 << (32 - $bits);
        $subnet &= $mask;
        
        return ($ip & $mask) == $subnet;
    } else {
        // IPv6
        list($subnet, $bits) = explode('/', $range);
        $subnet = inet_pton($subnet);
        $ip = inet_pton($ip);
        $binMask = str_repeat("1", $bits) . str_repeat("0", 128 - $bits);
        $mask = pack("H*", str_pad(base_convert($binMask, 2, 16), 32, "0", STR_PAD_LEFT));
        
        return (strncmp($subnet, $ip, strlen($mask)) === 0);
    }
}

/*
addBlockedRanges($blockedRanges, $datax1);
addBlockedRanges($blockedRanges, $datax2);
addBlockedRanges($blockedRanges, $datax3);
*/

foreach ($blockedRanges as $range) {
    if (ipInRange($ip, $range)) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Access Denied';
        exit();
    }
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