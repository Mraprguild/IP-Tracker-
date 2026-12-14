<?php
declare(strict_types=1);
const TRACKER_VERSION = '3.0.0';
function valid_target(string $input): bool {
    return filter_var($input, FILTER_VALIDATE_IP) !== false;
}
function color(string $s, string $c): string {
    $codes = ['red'=>'31','green'=>'32','yellow'=>'33','cyan'=>'36','dim'=>'90','bold'=>'1'];
    $codes += ['blue'=>'34','magenta'=>'35','white'=>'37','brightcyan'=>'96','brightgreen'=>'92','brightmagenta'=>'95'];
    if ($c==='cyan') $c=settings()['theme']??'cyan';
    if (!isset($codes[$c])) $c='cyan';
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
        if ($value !== null && $value !== '') printf("  %s  %s\n", color(str_pad($label, 18),'yellow'), is_scalar($value) ? clean_value((string)$value) : 'N/A');
    }
    if (is_numeric($data['latitude'] ?? null) && is_numeric($data['longitude'] ?? null)) {
        echo "\n  Map: https://www.openstreetmap.org/?mlat=".rawurlencode((string)$data['latitude']).'&mlon='.rawurlencode((string)$data['longitude'])."\n";
    }
    echo color("\n  Approximate IP geolocation. Not a precise location.\n\n", 'dim');
}
function run_lookup(?string $ip, bool $json): int {
    try {
        $data=lookup_v3($ip);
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
    if ($cmd==='dns' && count($args)===2) {try {echo json_encode(domain_records($args[1]),JSON_PRETTY_PRINT)."\n";return 0;}catch(Throwable $e){fwrite(STDERR,clean_value($e->getMessage())."\n");return 1;}}
    if (in_array($cmd,['update','-u'],true)) {
        $script=__DIR__.'/update.sh';
        if (!is_file($script)) {fwrite(STDERR,"Updater is unavailable.\n");return 1;}
        passthru('sh '.escapeshellarg($script),$code);
        return $code;
    }
    if ($cmd==='start' && count($args)<=1) return interactive_v3();
    fwrite(STDERR,"Unknown option. Use --help.\n");
    return 2;
}

function settings_path(): string {return (getenv('HOME') ?: sys_get_temp_dir()).'/.mraprguild-ip-tracker.json';}
function themes(): array {return ['cyan','green','red','yellow','blue','magenta','white','brightcyan','brightgreen','brightmagenta'];}
function settings(): array {
    $p=settings_path(); $d=is_file($p)?json_decode((string)file_get_contents($p),true):[];
    return is_array($d)?$d:[];
}
function save_settings(array $d): void {
    $p=settings_path(); if(is_link($p)) throw new RuntimeException('Unsafe settings path');
    $tmp=tempnam(dirname($p),'.tracker-'); if($tmp===false) throw new RuntimeException('Cannot save settings');
    chmod($tmp,0600); if(file_put_contents($tmp,json_encode($d))===false || !rename($tmp,$p)){@unlink($tmp);throw new RuntimeException('Cannot save settings');}
}
function tr(string $en,string $ta): string {return (settings()['lang']??'en')==='ta'?$ta:$en;}
function domain_records(string $host): array {
    if(!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME) || !str_contains($host,'.')) throw new RuntimeException('Invalid domain');
    $records=@dns_get_record($host,DNS_A|DNS_AAAA|DNS_MX|DNS_NS|DNS_TXT);
    if($records===false) throw new RuntimeException('DNS lookup failed');
    return $records;
}
function request_json(string $url): array {
    if(!function_exists('curl_init')) throw new RuntimeException('PHP cURL required');
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'MRAPRGUILD-IP-Tracker/3.0']);
    $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
    if($body===false || $status!==200) throw new RuntimeException('Provider unavailable (HTTP '.$status.')');
    $d=json_decode($body,true);
    if(!is_array($d)) throw new RuntimeException('Invalid provider JSON');
    return $d;
}
function lookup_v3(?string $ip): array {
    if($ip!==null && (!valid_target($ip)||!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))) throw new RuntimeException('Enter a public IPv4 or IPv6 address');
    try {
        $d=request_json('https://ipwho.is/'.($ip===null?'':rawurlencode($ip)));
        if(($d['success']??false)!==true || !valid_target((string)($d['ip']??''))) throw new RuntimeException('Lookup failed');
        $d['provider']='ipwho.is';return $d;
    } catch(Throwable $e) {
        $d=request_json('https://ipapi.co/'.($ip===null?'':rawurlencode($ip).'/').'json/');
        if(!empty($d['error']) || !valid_target((string)($d['ip']??''))) throw new RuntimeException('Both providers unavailable');
        return ['success'=>true,'provider'=>'ipapi.co','ip'=>$d['ip'],'type'=>$d['version']??null,'country'=>$d['country_name']??null,'country_code'=>$d['country_code']??null,'region'=>$d['region']??null,'city'=>$d['city']??null,'postal'=>$d['postal']??null,'latitude'=>$d['latitude']??null,'longitude'=>$d['longitude']??null,'timezone'=>['id'=>$d['timezone']??null],'connection'=>['asn'=>$d['asn']??null,'org'=>$d['org']??null]];
    }
}
function clean_value(string $s): string {return preg_replace('/[\x00-\x1F\x7F]/','',$s)??'';}
function export_report(array $d,string $format): string {
    if(!in_array($format,['json','txt'],true)) throw new RuntimeException('Invalid format');
    $p=getcwd().'/ip-report-'.bin2hex(random_bytes(6)).'.'.$format;
    $f=fopen($p,'x');if(!$f) throw new RuntimeException('Cannot create report');
    chmod($p,0600);
    fwrite($f,$format==='json'?json_encode($d,JSON_PRETTY_PRINT|JSON_INVALID_UTF8_SUBSTITUTE):print_r($d,true));fclose($f);return $p;
}
function prompt_v3(string $s): ?string {echo $s;$v=fgets(STDIN);return $v===false?null:trim($v);}
function interactive_v3(): int {
    $last=null;
    if(function_exists('stream_isatty')&&stream_isatty(STDOUT)&&getenv('NO_COLOR')===false){foreach(['.','..','...'] as $s){echo "\rStarting ".$s;usleep(90000);}echo "\n";}
    while(true){
        banner();
        $items=[['Public IP lookup','பொது IP தேடல்'],['My IP','எனது IP'],['Domain & DNS','டொமைன் மற்றும் DNS'],['Network diagnostics','இணைப்பு சோதனை'],['ASN & ISP','ASN மற்றும் ISP'],['Export report','அறிக்கை சேமி'],['API status','API நிலை'],['Themes','வண்ணங்கள்'],['Check version','பதிப்பு சோதனை'],['System information','கணினி தகவல்'],['Language','மொழி']];
        foreach($items as $i=>$item) echo sprintf("  [%02d] %s\n",$i+1,tr(...$item));
        echo "  [00] ".tr('Exit','வெளியேறு')."\n";
        $c=prompt_v3('MRAPRGUILD > ');if($c===null||in_array($c,['0','00','exit'],true))return 0;
        try{
            switch((int)$c){
            case 1: case 5: $ip=prompt_v3('IP > ');if($ip===null)return 0;$last=lookup_v3($ip);render($last);break;
            case 2: $last=lookup_v3(null);render($last);break;
            case 3: $h=prompt_v3('Domain > ');if($h===null)return 0;echo json_encode(domain_records($h),JSON_PRETTY_PRINT|JSON_INVALID_UTF8_SUBSTITUTE)."\n";break;
            case 4: case 7: $t=microtime(true);$d=lookup_v3(null);echo 'HTTPS OK / '.$d['provider'].' / '.round((microtime(true)-$t)*1000)." ms\n";break;
            case 6: if($last===null)throw new RuntimeException('Run a lookup first');$f=prompt_v3('json or txt > ');if($f===null)return 0;echo export_report($last,$f)."\n";break;
            case 8: foreach(themes() as $i=>$theme)echo ($i+1)." $theme\n";$v=(int)prompt_v3('Theme > ');if(!isset(themes()[$v-1]))throw new RuntimeException('Invalid theme');save_settings(array_merge(settings(),['theme'=>themes()[$v-1]]));break;
            case 9: $d=request_json('https://api.github.com/repos/Mraprguild/IP-Tracker-/releases/latest');echo 'Installed: '.TRACKER_VERSION.' / Latest: '.clean_value((string)($d['tag_name']??'unknown'))."\nRun ip-tracer update to upgrade.\n";break;
            case 10: echo PHP_OS_FAMILY.' / PHP '.PHP_VERSION."\n";break;
            case 11: $l=prompt_v3('en / ta > ');if(!in_array($l,['en','ta'],true))throw new RuntimeException('Invalid language');save_settings(array_merge(settings(),['lang'=>$l]));break;
            default: echo tr('Invalid selection','தவறான தேர்வு')."\n";
            }
        }catch(Throwable $e){echo clean_value($e->getMessage())."\n";}
        if(prompt_v3(tr('Press Enter...','Enter அழுத்தவும்...'))===null)return 0;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) exit(main($argv));
