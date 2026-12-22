<?php

namespace OPNsense\WgPeerManager;

use OPNsense\Core\Backend;
use OPNsense\Core\Config;
use OPNsense\Wireguard\Client;
use OPNsense\Wireguard\General;
use OPNsense\Wireguard\Server;

/** Runs as root through configd only. No shell strings or private key dumps. */
class Runtime
{
    private function command(array $arguments): string
    {
        $process = proc_open($arguments, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'a']], $pipes);
        if (!is_resource($process)) {
            throw new \RuntimeException('Cannot execute WireGuard');
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if (proc_close($process) !== 0) {
            throw new \RuntimeException('WireGuard command failed');
        }
        return trim($output);
    }

    private function state(string $serverId): array
    {
        Config::getInstance()->forceReload();
        $server = (new Server())->getNodeByReference('servers.server.' . Policy::uuid($serverId));
        if ($server === null) {
            throw new \RuntimeException('Instance no longer exists');
        }
        if ((string)$server->enabled !== '1' || (string)(new General())->enabled !== '1') {
            throw new \RuntimeException('Instance or WireGuard is disabled');
        }
        $interface = (string)$server->interface;
        $filename = (string)$server->cnfFilename;
        if (!preg_match('/^wg[0-9]+$/D', $interface) || $filename !== '/usr/local/etc/wireguard/' . $interface . '.conf') {
            throw new \RuntimeException('Unsupported native WireGuard model');
        }
        $attached = Policy::csv((string)$server->peers);
        $clients = new Client();
        $links = Inventory::links(new Server());
        $issues = Inventory::conflicts($clients, $links);
        $metadata = (new Settings())->peersByClient();
        $expected = [];
        $owned = [];
        $blocked = false;
        foreach ($clients->clients->client->iterateItems() as $id => $peer) {
            if (!in_array($id, $attached, true)) {
                continue;
            }
            if (($issues[$id] ?? '') === 'self') {
                // WireGuard never installs the local interface key as its own peer.
                continue;
            }
            if (isset($issues[$id])) {
                $blocked = true;
                continue;
            }
            $key = Policy::key((string)$peer->pubkey);
            $meta = $metadata[$id] ?? null;
            if ($meta !== null && count($links[$id] ?? []) === 1 && (string)$meta->server === $serverId
                && hash_equals((string)$meta->pubkey, $key)) {
                $owned[] = $key;
            }
            if ((string)$peer->enabled === '1') {
                $expected[] = $key;
            }
        }
        sort($expected);
        return ['interface' => $interface, 'filename' => $filename, 'expected' => $expected, 'owned' => $owned, 'blocked' => $blocked];
    }

    public function sync(string $serverId): array
    {
        $state = $this->state($serverId);
        $actual = preg_split('/\s+/', $this->command(['/usr/bin/wg', 'show', $state['interface'], 'peers']), -1, PREG_SPLIT_NO_EMPTY);
        sort($actual);
        if ($actual !== $state['expected'] || $state['blocked']) {
            $delta = array_merge(array_diff($actual, $state['expected']), array_diff($state['expected'], $actual));
            if ($state['blocked'] || array_diff($delta, $state['owned'])) {
                // Never let an unrelated pending change prevent revocation of known, disabled keys.
                // Avoid a full sync here. Activation waits for the operator to resolve the conflict.
                $disabled = array_diff(array_intersect($actual, $state['owned']), $state['expected']);
                foreach ($disabled as $key) {
                    $this->command(['/usr/bin/wg', 'set', $state['interface'], 'peer', $key, 'remove']);
                }
                throw new \RuntimeException('Review invalid peers or pending native changes in WireGuard.');
            }
            (new Backend())->configdRun('template reload OPNsense/Wireguard');
            if (!is_file($state['filename'])) {
                throw new \RuntimeException('WireGuard template was not generated');
            }
            // Only reconcile the already-running interface. No stop/start, route or firewall edits.
            $this->command(['/usr/bin/wg', 'syncconf', $state['interface'], $state['filename']]);
            $actual = preg_split('/\s+/', $this->command(['/usr/bin/wg', 'show', $state['interface'], 'peers']), -1, PREG_SPLIT_NO_EMPTY);
            sort($actual);
        }
        $latest = $this->state($serverId);
        if ($actual !== $latest['expected']) {
            throw new \RuntimeException('Runtime read-back differs from saved peer state');
        }
        return ['status' => 'ok'];
    }
}
