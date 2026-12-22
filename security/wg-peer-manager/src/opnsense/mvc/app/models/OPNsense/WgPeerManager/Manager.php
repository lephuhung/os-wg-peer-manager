<?php

namespace OPNsense\WgPeerManager;

use OPNsense\Core\Backend;
use OPNsense\Core\Config;
use OPNsense\Wireguard\Client;
use OPNsense\Wireguard\General;
use OPNsense\Wireguard\Server;

class Manager
{
    private function transaction(callable $operation): array
    {
        $config = Config::getInstance()->lock();
        try {
            // Construct models AFTER the lock reloads the latest configuration.
            return $operation(new Settings(), new Client(), new Server(), $config);
        } finally {
            $config->unlock();
        }
    }

    private function server(Server $servers, string $id)
    {
        $node = $servers->getNodeByReference('servers.server.' . Policy::uuid($id));
        if ($node === null) {
            throw new \InvalidArgumentException('Instance no longer exists.');
        }
        return $node;
    }

    private function owned(array $metadata, Client $clients, string $id, array $links, ?array $issues = null): array
    {
        Policy::uuid($id);
        $meta = $metadata[$id] ?? null;
        $peer = $clients->getNodeByReference('clients.client.' . $id);
        $issues ??= Inventory::conflicts($clients, $links);
        if (isset($issues[$id]) || $meta === null || $peer === null || count($links[$id] ?? []) !== 1 ||
            !isset($links[$id][(string)$meta->server]) || !hash_equals((string)$meta->pubkey, (string)$peer->pubkey)) {
            throw new \InvalidArgumentException('Peer ownership or public key has changed.');
        }
        return [$meta, $peer];
    }

    public function snapshot(): array
    {
        $settings = new Settings();
        $clients = new Client();
        $servers = new Server();
        $live = Inventory::runtime();
        $links = Inventory::links($servers);
        $issues = Inventory::conflicts($clients, $links);
        $profiles = $settings->profilesByServer();
        $instances = [];
        foreach ($servers->servers->server->iterateItems() as $id => $server) {
            if ((string)$server->enabled !== '1') {
                continue;
            }
            $profile = $profiles[$id] ?? null;
            $instances[] = [
                'uuid' => $id,
                'name' => (string)$server->name,
                'subnet' => (string)$server->tunneladdress,
                'endpoint' => $profile !== null ? (string)$profile->endpoint : (string)$server->endpoint,
                'routes' => $profile !== null ? (string)$profile->routes : (string)$server->allowed_ips,
                'dns' => $profile !== null ? (string)$profile->dns : (string)$server->peer_dns
            ];
        }
        $rows = [];
        $metadata = $settings->peersByClient();
        foreach ($clients->clients->client->iterateItems() as $id => $peer) {
            $rows[] = Inventory::row($id, $peer, $metadata[$id] ?? null, $links[$id] ?? [], $live, $issues[$id] ?? null);
            unset($metadata[$id]);
        }
        // Only offer explicit cleanup for metadata with no native client.
        $orphans = array_keys($metadata);
        $heartbeat = @json_decode((string)@file_get_contents('/var/run/wgpeermanager.status'), true);
        return [
            'status' => 'ok', 'instances' => $instances, 'rows' => $rows, 'orphans' => $orphans, 'now' => time(),
            'scheduler_ok' => is_array($heartbeat) && time() - (int)($heartbeat['checked'] ?? 0) < 180 &&
                ($heartbeat['status'] ?? '') === 'ok'
        ];
    }

    private function reviewedPeer(Client $clients, array $links, string $id, array $input)
    {
        $peer = $clients->getNodeByReference('clients.client.' . Policy::uuid($id));
        if ($peer === null || count($links) !== 1 ||
            !hash_equals(Inventory::revision($id, $peer, $links), (string)($input['revision'] ?? ''))) {
            throw new \InvalidArgumentException('Peer changed or is not linked to exactly one instance. Refresh the list.');
        }
        return $peer;
    }

    public function adopt(string $id, array $input): array
    {
        return $this->adoptReviewed([$id => $input['revision'] ?? '']);
    }

    public function adoptBatch(array $input): array
    {
        $selection = $input['selection'] ?? null;
        if (!is_string($selection) || strlen($selection) > 32768 || ($input['confirm'] ?? '') !== 'adopt') {
            throw new \InvalidArgumentException('Confirm the selected peers.');
        }
        $items = json_decode($selection, true, 4);
        if (!is_array($items) || !$items || count($items) > 250) {
            throw new \InvalidArgumentException('Select 1 to 250 eligible peers.');
        }
        return $this->adoptReviewed($items);
    }

    private function adoptReviewed(array $items): array
    {
        $live = Inventory::runtime();
        return $this->transaction(function ($settings, $clients, $servers, $config) use ($items, $live) {
            $links = Inventory::links($servers);
            $issues = Inventory::conflicts($clients, $links);
            $known = $settings->peersByClient();
            $pending = [];
            foreach ($items as $id => $revision) {
                if (!is_string($id) || !is_string($revision) || isset($known[$id]) || isset($issues[$id])) {
                    throw new \InvalidArgumentException('Peer conflict. Refresh and review your selection.');
                }
                $refs = $links[$id] ?? [];
                $peer = $this->reviewedPeer($clients, $refs, $id, ['revision' => $revision]);
                $interface = (string)reset($refs)->interface;
                if (!isset($live[$interface]) || isset($live[$interface][(string)$peer->pubkey]) !== ((string)$peer->enabled === '1')) {
                    throw new \InvalidArgumentException('Verify native changes first');
                }
                $pending[] = [
                    'client' => $id, 'server' => array_key_first($refs),
                    'pubkey' => Policy::key((string)$peer->pubkey), 'expires' => '0'
                ];
            }
            // Validate the entire selection under the lock, then save metadata once.
            foreach ($pending as $fields) {
                $settings->peers->peer->add()->setNodes($fields);
            }
            $settings->serializeToConfig();
            $config->save();
            return ['status' => 'ok', 'adopted' => count($pending)];
        });
    }

    public function remove(string $id, array $input): array
    {
        return $this->transaction(function ($settings, $clients, $servers, $config) use ($id, $input) {
            $links = Inventory::links($servers);
            [$meta, $peer] = $this->owned($settings->peersByClient(), $clients, $id, $links);
            $this->reviewedPeer($clients, $links[$id], $id, $input);
            if (($input['confirm'] ?? null) !== $id || (string)$peer->enabled !== '0') {
                throw new \InvalidArgumentException('Disable and confirm the correct peer before deleting.');
            }
            $server = $links[$id][(string)$meta->server];
            $if = (string)$server->interface;
            $live = Inventory::runtime();
            if (!isset($live[$if]) || isset($live[$if][(string)$peer->pubkey])) {
                throw new \InvalidArgumentException('Unable to verify key removal. Peer retained.');
            }
            $attached = array_diff(Policy::csv((string)$server->peers), [$id]);
            $server->peers = implode(',', $attached);
            $servers->serializeToConfig();
            $clients->clients->client->del($id);
            $clients->serializeToConfig();
            $settings->peers->peer->del($meta->getAttribute('uuid'));
            $settings->serializeToConfig();
            $config->save();
            return ['status' => 'ok'];
        });
    }

    public function cleanup(string $id, array $input): array
    {
        return $this->transaction(function ($settings, $clients, $servers, $config) use ($id, $input) {
            $meta = $settings->peersByClient()[Policy::uuid($id)] ?? null;
            if ($meta === null || ($input['confirm'] ?? null) !== $id ||
                $clients->getNodeByReference('clients.client.' . $id) !== null) {
                throw new \InvalidArgumentException('Only data for deleted native peers can be removed.');
            }
            $live = Inventory::runtime();
            if ($live === null) {
                throw new \InvalidArgumentException('WireGuard status unavailable.');
            }
            foreach ($live as $peers) {
                if (isset($peers[(string)$meta->pubkey])) {
                    throw new \InvalidArgumentException('Key still in use. Review pending changes in WireGuard.');
                }
            }
            $settings->peers->peer->del($meta->getAttribute('uuid'));
            $settings->serializeToConfig();
            $config->save();
            return ['status' => 'ok'];
        });
    }

    public function saveProfile(string $id, array $input): array
    {
        $values = Policy::profile($input);
        return $this->transaction(function ($settings, $clients, $servers, $config) use ($id, $values) {
            $this->server($servers, $id);
            $profile = $settings->profilesByServer()[$id] ?? null;
            if ($profile === null) {
                $profile = $settings->profiles->profile->add();
                $profile->server = $id;
            }
            $profile->setNodes($values);
            $settings->serializeToConfig();
            $config->save();
            return ['status' => 'ok'];
        });
    }

    public function create(array $input): array
    {
        $requestId = Policy::uuid((string)($input['request_id'] ?? ''));
        $serverId = Policy::uuid((string)($input['server'] ?? ''));
        $name = Policy::name(trim((string)($input['name'] ?? '')));
        $expires = Policy::expiry((string)($input['expires'] ?? '0'), time());
        $result = $this->transaction(function ($settings, $clients, $servers, $config) use ($requestId, $serverId, $name, $expires, $input) {
            foreach ($settings->peersByClient() as $meta) {
                if ((string)$meta->request_id === $requestId) {
                    throw new \InvalidArgumentException('Request already saved. Review peers before creating another.');
                }
            }
            $server = $this->server($servers, $serverId);
            if ((string)$server->enabled !== '1' || (string)(new General())->enabled !== '1') {
                throw new \InvalidArgumentException('WireGuard or the instance is disabled.');
            }
            $profile = $settings->profilesByServer()[$serverId] ?? null;
            if ($profile === null) {
                throw new \InvalidArgumentException('Save the client profile first.');
            }
            $values = Policy::profile([
                'endpoint' => (string)$profile->endpoint,
                'routes' => (string)$profile->routes,
                'dns' => (string)$profile->dns
            ]);
            $reserved = [];
            foreach ($servers->servers->server->iterateItems() as $otherServer) {
                foreach (Policy::csv((string)$otherServer->tunneladdress) as $address) {
                    [$ip] = Policy::cidr($address);
                    $reserved[] = $ip . (strpos($ip, ':') === false ? '/32' : '/128');
                }
            }
            // Reserve all peers, including disabled, expired, and site-to-site prefixes.
            foreach ($clients->clients->client->iterateItems() as $other) {
                if ((string)$other->name === $name) {
                    throw new \InvalidArgumentException('Peer name already exists.');
                }
                array_push($reserved, ...Policy::csv((string)$other->tunneladdress));
            }
            $address = Policy::allocate(Policy::csv((string)$server->tunneladdress), $reserved);
            $keys = json_decode((new Backend())->configdRun('wireguard gen_keypair'), true);
            if (!is_array($keys) || ($keys['status'] ?? '') !== 'ok') {
                throw new \RuntimeException('Unable to generate WireGuard keys.');
            }
            $private = Policy::key((string)($keys['privkey'] ?? ''));
            $public = Policy::key((string)($keys['pubkey'] ?? ''));
            $export = Policy::config($values + [
                'privkey' => $private, 'pubkey' => (string)$server->pubkey,
                'address' => $address, 'mtu' => (string)$server->mtu
            ]);
            $peer = $clients->clients->client->add();
            $id = Policy::uuid((string)$peer->getAttribute('uuid'));
            $peer->setNodes(['enabled' => '1', 'name' => $name, 'pubkey' => $public, 'tunneladdress' => $address]);
            $clients->serializeToConfig();
            $attached = Policy::csv((string)$server->peers);
            $attached[] = $id;
            $server->peers = implode(',', $attached);
            // Native ClientController uses this same serialization pattern: the
            // relation field's per-request option cache predates the new UUID.
            // Only append our just-validated client; leave every other server field intact.
            $servers->serializeToConfig(false, true);
            $meta = $settings->peers->peer->add();
            $meta->setNodes($values + [
                'client' => $id, 'request_id' => $requestId,
                'server' => $serverId, 'pubkey' => $public, 'expires' => (string)$expires,
                'mtu' => (string)$server->mtu,
                'privkey' => ($input['store_key'] ?? '0') === '1' ? $private : ''
            ]);
            $settings->serializeToConfig();
            $config->save();
            return ['status' => 'ok', 'uuid' => $id, 'name' => $name, 'config' => $export];
        });
        $result['apply'] = $this->requestSync($serverId);
        return $result;
    }

    public function update(string $id, array $input): array
    {
        $expires = isset($input['expires']) ? Policy::expiry((string)$input['expires'], time()) : null;
        if (isset($input['enabled']) && !in_array($input['enabled'], ['0', '1'], true)) {
            throw new \InvalidArgumentException('Invalid enabled flag.');
        }
        $serverId = $this->transaction(function ($settings, $clients, $servers, $config) use ($id, $input, $expires) {
            [$meta, $peer] = $this->owned($settings->peersByClient(), $clients, $id, Inventory::links($servers));
            $serverId = (string)$meta->server;
            $this->server($servers, $serverId);
            if ($expires !== null) {
                $meta->expires = (string)$expires;
            }
            if (isset($input['enabled'])) {
                if ($input['enabled'] === '1' && Policy::expired((int)(string)$meta->expires, time())) {
                    throw new \InvalidArgumentException('Renew the expired peer before enabling it.');
                }
                $peer->enabled = $input['enabled'];
            }
            $clients->serializeToConfig();
            $settings->serializeToConfig();
            $config->save();
            return ['server' => $serverId];
        });
        return ['status' => 'ok', 'apply' => $this->requestSync($serverId['server'])];
    }

    public function export(string $id): array
    {
        $settings = new Settings();
        [$meta, $peer] = $this->owned($settings->peersByClient(), new Client(), $id, Inventory::links(new Server()));
        if ((string)$meta->privkey === '') {
            throw new \InvalidArgumentException('No private key stored. Use the original download.');
        }
        $server = $this->server(new Server(), (string)$meta->server);
        return ['status' => 'ok', 'name' => (string)$peer->name, 'config' => Policy::config([
            'privkey' => (string)$meta->privkey, 'pubkey' => (string)$server->pubkey,
            'psk' => (string)$peer->psk, 'address' => (string)$peer->tunneladdress,
            'endpoint' => (string)$meta->endpoint, 'routes' => (string)$meta->routes,
            'dns' => (string)$meta->dns, 'mtu' => (string)$meta->mtu
        ])];
    }

    /** Persistent enable flag is the authority. Every expired peer is rechecked each run. */
    public function expire(): array
    {
        return $this->transaction(function ($settings, $clients, $servers, $config) {
            $changed = [];
            $instances = [];
            $migrated = $settings->migrateLegacyReferences();
            $metadata = $settings->peersByClient();
            $links = Inventory::links($servers);
            $issues = Inventory::conflicts($clients, $links);
            foreach ($metadata as $id => $meta) {
                try {
                    [, $peer] = $this->owned($metadata, $clients, $id, $links, $issues);
                    $this->server($servers, (string)$meta->server);
                } catch (\InvalidArgumentException $e) {
                    continue;
                }
                $instances[] = (string)$meta->server;
                if (Policy::expired((int)(string)$meta->expires, time()) && (string)$peer->enabled === '1') {
                    $peer->enabled = '0';
                    $changed[] = $id;
                }
            }
            if ($migrated) {
                $settings->profilesByServer(); // Reject ambiguous mappings before saving.
                $settings->serializeToConfig();
            }
            if ($changed) {
                $clients->serializeToConfig();
            }
            if ($migrated || $changed) {
                $config->save();
            }
            return ['changed' => $changed, 'servers' => array_values(array_unique($instances))];
        });
    }

    private function requestSync(string $server): array
    {
        try {
            $reply = json_decode((new Backend())->configdpRun('wgpeermanager sync', [Policy::uuid($server)]), true);
            if (is_array($reply) && ($reply['status'] ?? '') === 'ok') {
                return $reply;
            }
        } catch (\Throwable $e) {
            // Do not log request bodies or key material.
        }
        return ['status' => 'pending', 'message' => 'Saved but not yet verified. The scheduler will retry every minute.'];
    }
}
