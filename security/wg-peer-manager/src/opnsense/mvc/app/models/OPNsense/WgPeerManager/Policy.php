<?php

namespace OPNsense\WgPeerManager;

/** Pure input validation and allocation, shared with the expiry worker. */
class Policy
{
    public static function uuid(string $value): string
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $value)) {
            throw new \InvalidArgumentException('Invalid UUID.');
        }
        return $value;
    }

    public static function name(string $value): string
    {
        if (!preg_match('/^[a-zA-Z0-9_.-]{1,32}$/D', $value)) {
            throw new \InvalidArgumentException('Use 1–32 ASCII letters, digits, periods, hyphens or underscores.');
        }
        return $value;
    }

    public static function key(string $value): string
    {
        $raw = base64_decode($value, true);
        if ($raw === false || strlen($raw) !== 32 || base64_encode($raw) !== $value) {
            throw new \InvalidArgumentException('Invalid WireGuard key.');
        }
        return $value;
    }

    public static function expiry(string $value, int $now): int
    {
        if (!preg_match('/^(0|[1-9][0-9]{0,10})$/D', $value)) {
            throw new \InvalidArgumentException('Invalid expiry.');
        }
        $expires = (int)$value;
        if ($expires !== 0 && ($expires <= $now || $expires > $now + 10 * 366 * 86400)) {
            throw new \InvalidArgumentException('Choose a time in the next ten years.');
        }
        return $expires;
    }

    public static function expired(int $expires, int $now): bool
    {
        return $expires > 0 && $expires <= $now;
    }

    public static function cidr(string $value): array
    {
        $parts = explode('/', $value);
        if (count($parts) !== 2 || !ctype_digit($parts[1]) || !filter_var($parts[0], FILTER_VALIDATE_IP)) {
            throw new \InvalidArgumentException('Use CIDR notation such as 198.51.100.0/24.');
        }
        $bits = strpos($parts[0], ':') === false ? 32 : 128;
        if ((int)$parts[1] > $bits) {
            throw new \InvalidArgumentException('Invalid netmask.');
        }
        return [$parts[0], (int)$parts[1]];
    }

    public static function profile(array $input): array
    {
        $endpoint = trim((string)($input['endpoint'] ?? ''));
        if (!preg_match('/^(\[[0-9a-fA-F:]+\]|[a-zA-Z0-9][a-zA-Z0-9.-]*):([0-9]{1,5})$/D', $endpoint, $m)) {
            throw new \InvalidArgumentException('Include the endpoint port, for example vpn.example.com:51820.');
        }
        if ((int)$m[2] < 1 || (int)$m[2] > 65535) {
            throw new \InvalidArgumentException('Invalid endpoint port.');
        }
        if ($m[1][0] === '[' && !filter_var(trim($m[1], '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            throw new \InvalidArgumentException('Invalid IPv6 endpoint.');
        }
        $routes = self::csv((string)($input['routes'] ?? ''));
        if (!$routes || count($routes) > 64) {
            throw new \InvalidArgumentException('Specify 1 to 64 client routes (AllowedIPs).');
        }
        foreach ($routes as $route) {
            self::cidr($route);
        }
        $dns = self::csv((string)($input['dns'] ?? ''));
        if (count($dns) > 4) {
            throw new \InvalidArgumentException('Specify at most four DNS addresses.');
        }
        foreach ($dns as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                throw new \InvalidArgumentException('Enter IP addresses for DNS.');
            }
        }
        return ['endpoint' => $endpoint, 'routes' => implode(', ', $routes), 'dns' => implode(', ', $dns)];
    }

    public static function csv(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'));
    }

    public static function contains(string $cidr, string $address): bool
    {
        [$ip, $prefix] = self::cidr($cidr);
        $network = inet_pton($ip);
        $candidate = inet_pton($address);
        if ($candidate === false || strlen($network) !== strlen($candidate)) {
            return false;
        }
        $bytes = intdiv($prefix, 8);
        if (substr($network, 0, $bytes) !== substr($candidate, 0, $bytes)) {
            return false;
        }
        $remaining = $prefix % 8;
        return $remaining === 0 ||
            ((ord($network[$bytes]) ^ ord($candidate[$bytes])) & (255 << (8 - $remaining))) === 0;
    }

    /** Never reuse disabled peers' addresses or addresses covered by site-to-site routes. */
    public static function allocate(array $subnets, array $reserved): string
    {
        foreach ($subnets as $cidr) {
            [$ip, $prefix] = self::cidr($cidr);
            if (strpos($ip, ':') !== false || $prefix < 16 || $prefix > 30) {
                continue;
            }
            $mask = (0xffffffff << (32 - $prefix)) & 0xffffffff;
            $network = ip2long($ip) & $mask;
            $broadcast = $network | (~$mask & 0xffffffff);
            for ($candidate = $network + 1; $candidate < $broadcast; $candidate++) {
                $address = long2ip($candidate);
                $used = false;
                foreach ($reserved as $range) {
                    if (self::contains($range, $address)) {
                        $used = true;
                        break;
                    }
                }
                if (!$used) {
                    return $address . '/32';
                }
            }
        }
        throw new \InvalidArgumentException('No free IPv4 address in an instance subnet from /16 to /30.');
    }

    public static function config(array $data): string
    {
        $profile = self::profile($data);
        self::cidr($data['address']);
        $lines = ['[Interface]', 'PrivateKey = ' . self::key($data['privkey']), 'Address = ' . $data['address']];
        if ($profile['dns'] !== '') {
            $lines[] = 'DNS = ' . $profile['dns'];
        }
        if (!empty($data['mtu'])) {
            if (!ctype_digit((string)$data['mtu']) || (int)$data['mtu'] < 576 || (int)$data['mtu'] > 9300) {
                throw new \InvalidArgumentException('Invalid MTU for client export.');
            }
            $lines[] = 'MTU = ' . $data['mtu'];
        }
        array_push($lines, '', '[Peer]', 'PublicKey = ' . self::key($data['pubkey']));
        if (!empty($data['psk'])) {
            $lines[] = 'PresharedKey = ' . self::key($data['psk']);
        }
        array_push($lines, 'Endpoint = ' . $profile['endpoint'], 'AllowedIPs = ' . $profile['routes'], 'PersistentKeepalive = 25', '');
        return implode("\n", $lines);
    }
}
