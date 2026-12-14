<?php
require dirname(__DIR__).'/tracker.php';
function test(bool $condition, string $message): void {if (!$condition) {fwrite(STDERR,"FAIL: $message\n");exit(1);}echo "PASS: $message\n";}
test(valid_target('8.8.8.8'), 'valid IPv4');
test(valid_target('2001:4860:4860::8888'), 'valid IPv6');
test(!valid_target('example.com'), 'reject hostname');
test(!valid_target('1.1.1.1/24'), 'reject CIDR');
test(!valid_target('1.1.1.1;whoami'), 'reject shell injection');
test(main(['tracker.php','--version'])===0, 'version');
test(main(['tracker.php','--target'])===2, 'missing target');
test(main(['tracker.php','--bogus'])===2, 'invalid command');

test(count(themes())===10,'ten themes');
test(clean_value("a\033b")==='ab','control stripping');
try {domain_records('bad domain');test(false,'invalid domain');}catch(RuntimeException $e){test(true,'invalid domain');}
