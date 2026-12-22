#!/usr/local/bin/php
<?php

require_once '/usr/local/opnsense/mvc/script/load_phalcon.php';

use OPNsense\WgPeerManager\Manager;
use OPNsense\WgPeerManager\Policy;
use OPNsense\WgPeerManager\Runtime;

// Serialize configd workers, including retries, without holding the config lock during IPC.
$handle = fopen('/var/run/wgpeermanager.lock', 'c');
if ($handle === false || !flock($handle, LOCK_EX)) {
    exit(1);
}
try {
    $action = $argv[1] ?? '';
    if ($action === 'sync' && count($argv) === 3) {
        // Enforce expiry before every sync, including a concurrent manual enable.
        (new Manager())->expire();
        $result = (new Runtime())->sync(Policy::uuid($argv[2]));
    } elseif ($action === 'expire' && count($argv) === 2) {
        $expired = (new Manager())->expire();
        $failed = 0;
        foreach ($expired['servers'] as $server) {
            try {
                (new Runtime())->sync($server);
            } catch (\Throwable $e) {
                $failed++;
            }
        }
        $result = ['status' => $failed ? 'pending' : 'ok', 'disabled' => count($expired['changed']), 'failed_instances' => $failed];
        $heartbeat = json_encode(['checked' => time(), 'status' => $result['status']]);
        file_put_contents('/var/run/wgpeermanager.status.tmp', $heartbeat, LOCK_EX);
        chmod('/var/run/wgpeermanager.status.tmp', 0644);
        rename('/var/run/wgpeermanager.status.tmp', '/var/run/wgpeermanager.status');
        if ($expired['changed']) {
            syslog(LOG_NOTICE, 'wgpeermanager: expired peers disabled: ' . count($expired['changed']));
        }
        if ($failed) {
            syslog(LOG_ERR, 'wgpeermanager: runtime reconciliation pending for ' . $failed . ' instance(s); retry next minute');
        }
    } else {
        throw new \InvalidArgumentException('Unsupported action');
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE) . "\n";
} catch (\Throwable $e) {
    syslog(LOG_ERR, 'wgpeermanager: worker failed; check configd, WireGuard and saved configuration');
    echo json_encode(['status' => 'pending', 'message' => 'Runtime verification failed; retry next minute']) . "\n";
    exit(1);
} finally {
    flock($handle, LOCK_UN);
    fclose($handle);
}
