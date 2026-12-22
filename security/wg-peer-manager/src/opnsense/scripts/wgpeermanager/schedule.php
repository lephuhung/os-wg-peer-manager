#!/usr/local/bin/php
<?php

require_once '/usr/local/opnsense/mvc/script/load_phalcon.php';

use OPNsense\Core\Backend;
use OPNsense\Core\Config;
use OPNsense\Cron\Cron;

$remove = ($argv[1] ?? '') === 'remove';
$config = Config::getInstance()->lock();
try {
    $cron = new Cron();
    $found = null;
    $changed = false;
    foreach ($cron->jobs->job->iterateItems() as $id => $job) {
        if ((string)$job->origin === 'wgpeermanager' && (string)$job->command === 'wgpeermanager expire') {
            if ($remove || $found !== null) {
                $cron->jobs->job->del($id);
                $changed = true;
            } else {
                $found = $job;
            }
        }
    }
    if (!$remove) {
        $values = [
            'origin' => 'wgpeermanager', 'enabled' => '1', 'minutes' => '*', 'hours' => '*',
            'days' => '*', 'months' => '*', 'weekdays' => '*', 'who' => 'root',
            'command' => 'wgpeermanager expire', 'parameters' => '',
            'description' => 'WireGuard Peer Manager: enforce expiry every minute'
        ];
        if ($found === null) {
            $found = $cron->jobs->job->add();
            $changed = true;
        }
        foreach ($values as $key => $value) {
            if ((string)$found->$key !== $value) {
                $found->$key = $value;
                $changed = true;
            }
        }
    }
    if ($changed) {
        $cron->serializeToConfig();
        $config->save();
    }
} finally {
    $config->unlock();
}
(new Backend())->configdRun('cron restart');
echo "WireGuard Peer Manager scheduler updated.\n";
