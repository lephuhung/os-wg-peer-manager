<?php

namespace OPNsense\WgPeerManager;

use OPNsense\Core\Backend;
use OPNsense\Wireguard\Client;
use OPNsense\Wireguard\Server;

/** Match each peer by interface and public key, never by its display name or IP. */
final class Inventory
{
    public static function links(Server $servers): array
    {
        $links = [];
        foreach ($servers->servers->server->iterateItems() as $id => $server) {
            foreach (Policy::csv((string)$server->peers) as $peerId) {
                $links[$peerId][$id] = $server;
            }
        }
        return $links;
    }

    /** Do not claim peers that the kernel cannot distinguish on this instance. */
    public static function conflicts(Client $clients, array $links): array
    {
        $issues = [];
        $seen = [];
        foreach ($clients->clients->client->iterateItems() as $id => $peer) {
            $key = (string)$peer->pubkey;
            try {
                Policy::key($key);
                $ranges = Policy::csv((string)$peer->tunneladdress);
                if (!$ranges || $key === base64_encode(str_repeat("\0", 32))) {
                    $issues[$id] = 'invalid';
                }
                foreach ($ranges as $range) {
                    Policy::cidr($range);
                }
            } catch (\InvalidArgumentException $e) {
                $issues[$id] = 'invalid';
            }
            foreach ($links[$id] ?? [] as $serverId => $server) {
                if (hash_equals((string)$server->pubkey, $key)) {
                    $issues[$id] = 'self';
                } elseif (isset($seen[$serverId][$key])) {
                    $issues[$seen[$serverId][$key]] = $issues[$id] = 'duplicate';
                }
                $seen[$serverId][$key] = $id;
            }
        }
        return $issues;
    }

    public static function runtime(): ?array
    {
        $result = json_decode((new Backend())->configdRun('wireguard show'), true);
        if (($result['status'] ?? '') !== 'ok' || !is_array($result['records'] ?? null)) {
            return null;
        }
        $live = [];
        foreach ($result['records'] as $record) {
            if (empty($record['if']) || empty($record['type'])) {
                return null;
            }
            $if = $record['if'];
            $live[$if] ??= [];
            if ($record['type'] === 'peer') {
                if (empty($record['public-key'])) {
                    return null;
                }
                $live[$if][$record['public-key']] = [
                    'handshake' => (int)$record['latest-handshake'],
                    'rx' => (int)$record['transfer-rx'],
                    'tx' => (int)$record['transfer-tx']
                ];
            }
        }
        return $live;
    }

    public static function revision(string $id, $peer, array $links): string
    {
        return hash('sha256', json_encode([$id, (string)$peer->pubkey, (string)$peer->name,
            (string)$peer->tunneladdress, (string)$peer->enabled, array_keys($links), array_map(fn ($s) => (string)$s->pubkey, $links)], JSON_THROW_ON_ERROR));
    }

    public static function row(string $id, $peer, $meta, array $links, ?array $live, ?string $issue = null): array
    {
        $key = (string)$peer->pubkey;
        $enabled = (string)$peer->enabled === '1';
        $managed = $issue === null && $meta !== null && count($links) === 1 && isset($links[(string)$meta->server])
            && hash_equals((string)$meta->pubkey, $key);
        $expires = $managed ? (int)(string)$meta->expires : 0;
        $connections = [];
        $names = [];
        foreach ($links as $server) {
            $if = (string)$server->interface;
            $names[] = (string)$server->name;
            $stats = $live[$if][$key] ?? null;
            $connections[] = [
                'interface' => $if,
                'loaded' => isset($live[$if]) ? $stats !== null : null,
                'handshake' => $stats['handshake'] ?? null,
                'rx' => $stats['rx'] ?? null, 'tx' => $stats['tx'] ?? null
            ];
        }
        $loaded = count($connections) === 1 ? $connections[0]['loaded'] : null;
        return [
            'uuid' => $id, 'name' => (string)$peer->name, 'address' => (string)$peer->tunneladdress,
            'server' => implode(', ', $names), 'connections' => $connections,
            'enabled' => $enabled, 'applied' => $loaded === null ? null : $enabled === $loaded,
            'issue' => $issue, 'managed' => $managed, 'adoptable' => $issue === null && $meta === null && count($links) === 1,
            'origin' => $meta === null ? 'native' : (!$managed ? 'conflict' :
                ((string)$meta->request_id === '' ? 'adopted' : 'created')),
            'revision' => self::revision($id, $peer, $links),
            'expires' => $expires, 'expired' => Policy::expired($expires, time()),
            'can_export' => $managed && (string)$meta->privkey !== ''
        ];
    }
}
