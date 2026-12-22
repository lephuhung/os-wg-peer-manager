<?php

require __DIR__ . '/../security/wg-peer-manager/src/opnsense/mvc/app/models/OPNsense/WgPeerManager/Policy.php';

use OPNsense\WgPeerManager\Policy;

$checks = 0;
function check($actual, $expected, string $label): void
{
    global $checks;
    $checks++;
    if ($actual !== $expected) {
        throw new RuntimeException('Failed: ' . $label);
    }
}
function rejects(callable $callback, string $label): void
{
    try {
        $callback();
    } catch (InvalidArgumentException $e) {
        check(true, true, $label);
        return;
    }
    throw new RuntimeException('Should reject: ' . $label);
}

check(Policy::allocate(['192.0.2.1/24'], ['192.0.2.1/32', '192.0.2.2/32']), '192.0.2.3/32', 'reserve instance and existing peers');
check(Policy::allocate(['192.0.2.1/24'], ['192.0.2.0/25']), '192.0.2.128/32', 'site-to-site subnet must reserve every covered IP');
check(Policy::allocate(['192.168.200.1/30'], ['192.168.200.1/32']), '192.168.200.2/32', 'unsigned IPv4 handling');
rejects(fn () => Policy::allocate(['192.0.2.1/30'], ['192.0.2.1/32', '192.0.2.2/32']), 'never allocate network or broadcast');
rejects(fn () => Policy::allocate(['192.0.2.1/24'], ['0.0.0.0/0']), 'never overlap broad existing peer route');
rejects(fn () => Policy::allocate(['192.0.2.1/8'], []), 'bound allocation cost');
check(Policy::contains('2001:db8::/64', '2001:db8::5'), true, 'IPv6 CIDR check');
check(Policy::contains('2001:db8::/64', '192.0.2.2'), false, 'address family mismatch');
check(Policy::contains('192.0.2.128/25', '192.0.2.127'), false, 'CIDR partial-byte boundary');
check(Policy::contains('192.0.2.128/25', '192.0.2.128'), true, 'CIDR partial-byte start');
check(Policy::expired(100, 100), true, 'expire exactly at deadline');
check(Policy::expired(101, 100), false, 'not early');
check(Policy::expired(0, 100), false, 'no expiry');
check(Policy::expiry('0', 100), 0, 'clear expiry');
rejects(fn () => Policy::expiry('100', 100), 'reject expired renewal');
rejects(fn () => Policy::expiry('1e10', 100), 'reject coercion');
rejects(fn () => Policy::name('../peer'), 'reject path as filename');
rejects(fn () => Policy::name("peer\n[Peer]"), 'reject multiline name');
$profile = ['endpoint' => 'vpn.example.com:51820', 'routes' => '198.51.100.0/24,192.0.2.0/24', 'dns' => '198.51.100.1'];
check(Policy::profile($profile)['routes'], '198.51.100.0/24, 192.0.2.0/24', 'normalize routes');
check(Policy::profile(['endpoint' => '[2001:db8::1]:51820'] + $profile)['endpoint'], '[2001:db8::1]:51820', 'IPv6 endpoint');
rejects(fn () => Policy::profile(['endpoint' => "vpn.example.com:51820\nPostUp=touch /tmp/pwned"] + $profile), 'config injection in endpoint');
rejects(fn () => Policy::profile(['endpoint' => 'vpn.example.com:65536'] + $profile), 'invalid port');
rejects(fn () => Policy::profile(['routes' => "10.0.0.0/8\nPostUp=evil"] + $profile), 'config injection in routes');
rejects(fn () => Policy::profile(['dns' => "1.1.1.1\nPostUp=evil"] + $profile), 'config injection in DNS');
rejects(fn () => Policy::profile(['routes' => '198.51.100.0/33'] + $profile), 'invalid prefix');
$config = Policy::config($profile + ['address' => '192.0.2.3/32', 'privkey' => base64_encode(str_repeat('a', 32)), 'pubkey' => base64_encode(str_repeat('b', 32)), 'mtu' => '1412']);
check(str_contains($config, 'MTU = 1412'), true, 'inherit PPPoE MTU');
check(str_contains($config, 'AllowedIPs = 198.51.100.0/24, 192.0.2.0/24'), true, 'preserve split tunnel');
check(substr_count($config, '[Peer]'), 1, 'exactly one server peer');
rejects(fn () => Policy::config($profile + ['address' => '192.0.2.3/32', 'privkey' => 'not-a-key', 'pubkey' => base64_encode(str_repeat('b', 32))]), 'reject malformed private key');
echo "Policy: $checks checks passed.\n";
