<?php
declare(strict_types=1);
const TRACKER_VERSION = '2.0.0';
function valid_target(string $input): bool {
    return filter_var($input, FILTER_VALIDATE_IP) !== false;
}
function color(string $s, string $c): string {
    $codes = ['red'=>'31','green'=>'32','yellow'=>'33','cyan'=>'36','dim'=>'90','bold'=>'1'];
    return (getenv('NO_COLOR') !== false || !function_exists('stream_isatty') || !stream_isatty(STDOUT)) ? $s : "\033[{$codes[$c]}m{$s}\033[0m";
}
function banner(): void {
    echo color("\n  ╔══════════════════════════════════════════════════╗\n  ║  ◆ MRAPRGUILD  /  IP TRACKER PRO              ║\n  ║  ◈ Network Intelligence Terminal        v".TRACKER_VERSION." ║\n  ╚══════════════════════════════════════════════════╝\n\n",'cyan');
}
function help_text(): void {
    banner();
    echo "  Usage: ip-tracer [options]\n\n";
    echo "  -t, --target IP      Lookup a public IPv4 or IPv6 address\n";
    echo "  -m, --my-ip          Lookup this device's public IP\n";
    echo "  -j, --json           Machine-readable JSON output\n";
    echo "  -h, --help           Show help\n";
    echo "  -v, --version        Show version\n";
    echo "  start                Interactive terminal menu\n";
    echo "  update               Update from official GitHub repository\n";
    echo "  Note: Geolocation is approximate, not a device's GPS location.\n";
}
function lookup(?string $ip): array {
    if ($ip !== null && !valid_target($ip)) throw new RuntimeException('Invalid IPv4 or IPv6 address.');
    $url = 'https://ipwho.is/'.($ip === null ? '' : rawurlencode($ip));
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is required (pkg install php or apt install php-curl).');
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>12, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_USERAGENT=>'MRAPRGUILD-IP-Tracker/2.0', CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status !== 200) throw new RuntimeException('Lookup request failed'.($error ? ': '.$error : ' (HTTP '.$status.')'));
    $data = json_decode($body, true);
    if (!is_array($data)) throw new RuntimeException('Invalid JSON from lookup provider.');
    if (($data['success'] ?? true) === false) throw new RuntimeException((string)($data['message'] ?? 'Lookup not available.'));
    return $data;
}
function render(array $data): void {
    banner();
    $connection = is_array($data['connection'] ?? null) ? $data['connection'] : [];
    $fields = [
        'IP Address'=>$data['ip'] ?? null,
        'IP Type'=>$data['type'] ?? null,
        'Country'=>$data['country'] ?? null,
        'Country code'=>$data['country_code'] ?? null,
        'Region'=>$data['region'] ?? null,
        'City'=>$data['city'] ?? null,
        'Postal code'=>$data['postal'] ?? null,
        'Timezone'=>$data['timezone']['id'] ?? null,
        'ISP'=>$connection['isp'] ?? null,
        'Organization'=>$connection['org'] ?? null,
        'ASN'=>$connection['asn'] ?? null,
        'Latitude'=>$data['latitude'] ?? null,
        'Longitude'=>$data['longitude'] ?? null,
    ];
    foreach ($fields as $label=>$value) {
        if ($value !== null && $value !== '') printf("  %s  %s\n", color(str_pad($label, 18),'yellow'), is_scalar($value) ? (string)$value : 'N/A');
    }
    if (is_numeric($data['latitude'] ?? null) && is_numeric($data['longitude'] ?? null)) {
        echo "\n  Map: https://www.openstreetmap.org/?mlat=".rawurlencode((string)$data['latitude']).'&mlon='.rawurlencode((string)$data['longitude'])."\n";
    }
    echo color("\n  Approximate IP geolocation. Not a precise location.\n\n", 'dim');
}
function run_lookup(?string $ip, bool $json): int {
    try {
        $data=lookup($ip);
        if ($json) echo json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE)."\n";
        else render($data);
        return 0;
    } catch (Throwable $e) {
        if ($json) echo json_encode(['success'=>false,'error'=>$e->getMessage()], JSON_PRETTY_PRINT)."\n";
        else fwrite(STDERR, color('Error: '.$e->getMessage()."\n", 'red'));
        return 1;
    }
}
function interactive(): int {
    while (true) {
        banner();
        echo "  [1]  Track IP address\n  [2]  Detect my public IP\n  [3]  Help & commands\n  [4]  About\n  [0]  Exit\n\n";
        $choice=trim((string)readline('  MRAPRGUILD > '));
        if ($choice==='0' || strtolower($choice)==='exit') return 0;
        if ($choice==='1') { $ip=trim((string)readline('  Target IP > ')); run_lookup($ip,false); }
        elseif ($choice==='2') run_lookup(null,false);
        elseif ($choice==='3') help_text();
        elseif ($choice==='4') echo "  MRAPRGUILD IP Tracker Pro v".TRACKER_VERSION."\n  HTTPS IP geolocation for authorized diagnostics.\n";
        else echo color("  Invalid selection.\n",'red');
        readline('  Press Enter to continue...');
    }
}
function main(array $args): int {
    array_shift($args);
    $json = in_array('-j',$args,true) || in_array('--json',$args,true);
    $args=array_values(array_filter($args, fn($a)=>!in_array($a,['-j','--json'],true)));
    $cmd=$args[0] ?? 'start';
    if (in_array($cmd,['-v','--version'],true)) {echo TRACKER_VERSION."\n";return 0;}
    if (in_array($cmd,['-h','--help','help'],true)) {help_text();return 0;}
    if (in_array($cmd,['-m','--my-ip'],true)) return run_lookup(null,$json);
    if (in_array($cmd,['-t','--target'],true)) {
        if (count($args)!==2) {fwrite(STDERR,"Usage: ip-tracer -t <IP>\n");return 2;}
        return run_lookup($args[1],$json);
    }
    if ($cmd==='update') {
        $script=__DIR__.'/update.sh';
        if (!is_file($script)) {fwrite(STDERR,"Updater is unavailable.\n");return 1;}
        passthru('sh '.escapeshellarg($script),$code);
        return $code;
    }
    if ($cmd==='start' && count($args)===1) return interactive();
    fwrite(STDERR,"Unknown option. Use --help.\n");
    return 2;
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) exit(main($argv));
