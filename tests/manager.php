<?php

// A small native-model substitute checks transaction boundaries and expiry ownership.
namespace Test {
    class Field
    {
        public function __construct(public string $value = '') {}
        public function __toString(): string { return $this->value; }
    }
    class Node
    {
        public array $fields = [];
        public string $uuid = '';
        public function getAttribute($key): string { return $this->uuid; }
        public function __construct(array $fields = []) { $this->setNodes($fields); }
        public function __get($key) { return $this->fields[$key] ??= new Field(); }
        public function __set($key, $value): void { $this->fields[$key] = $value instanceof Field ? $value : new Field((string)$value); }
        public function setNodes(array $values): void { foreach ($values as $key => $value) $this->__set($key, $value); }
    }
    class Collection
    {
        public array $nodes = [];
        public function iterateItems(): array { return $this->nodes; }
        public function add($id = null): Node {
            static $sequence = 0;
            $id ??= sprintf('99999999-9999-4999-8999-%012d', ++$sequence);
            $node = new Node();
            $node->uuid = $id;
            return $this->nodes[$id] = $node;
        }
        public function del($id): void { unset($this->nodes[$id]); }
    }
    function deep($value) { return unserialize(serialize($value)); }
    function check(bool $condition, string $label): void { if (!$condition) throw new \RuntimeException($label); }
    function rejects(callable $callback, string $label): void {
        try { $callback(); } catch (\InvalidArgumentException $e) { return; }
        throw new \RuntimeException('Should reject: ' . $label);
    }
}
namespace OPNsense\Core {
    class Config
    {
        public static array $data = [];
        public array $working = [];
        public static bool $locked = false;
        public static int $saves = 0;
        public static function getInstance(): self { static $instance; return $instance ??= new self(); }
        public function lock(): self { self::$locked = true; $this->working = \Test\deep(self::$data); return $this; }
        public function unlock(): void { self::$locked = false; }
        public function save(): void { self::$data = \Test\deep($this->working); self::$saves++; }
    }
    class Backend
    {
        public static bool $failSync = false;
        public static ?array $records = [['type' => 'interface', 'if' => 'wg0']];
        public function configdRun($action): string {
            if ($action === 'wireguard gen_keypair') {
                return json_encode(['status' => 'ok', 'privkey' => base64_encode(random_bytes(32)), 'pubkey' => base64_encode(random_bytes(32))]);
            }
            return self::$records === null ? '' : json_encode(['status' => 'ok', 'records' => self::$records]);
        }
        public function configdpRun($action, $args): string {
            return self::$failSync ? '' : json_encode(['status' => 'ok']);
        }
    }
}
namespace OPNsense\Base {
    class BaseModel
    {
        public array $roots;
        public string $kind;
        public function __construct() {
            $this->kind = (new \ReflectionClass($this))->getShortName();
            $config = \OPNsense\Core\Config::getInstance();
            $this->roots = \Test\deep((\OPNsense\Core\Config::$locked ? $config->working : \OPNsense\Core\Config::$data)[$this->kind] ?? []);
        }
        public function __get($key) { return $this->roots[$key] ?? new \Test\Field('1'); }
        public function getNodeByReference($reference) {
            [$root, $collection, $id] = explode('.', $reference);
            return $this->roots[$root]->$collection->nodes[$id] ?? null;
        }
        public function serializeToConfig(): void {
            \Test\check(\OPNsense\Core\Config::$locked, 'writes must hold config lock');
            \OPNsense\Core\Config::getInstance()->working[$this->kind] = \Test\deep($this->roots);
        }
    }
}
namespace OPNsense\Wireguard {
    class Client extends \OPNsense\Base\BaseModel {}
    class Server extends \OPNsense\Base\BaseModel {}
    class General extends \OPNsense\Base\BaseModel {}
}
namespace {
    use OPNsense\Core\Config;
    use OPNsense\Core\Backend;
    use OPNsense\WgPeerManager\Manager;
    use Test\Node;
    use Test\Collection;
    use function Test\check;
    use function Test\rejects;

    $root = __DIR__ . '/../security/wg-peer-manager/src/opnsense/mvc/app/models/OPNsense/WgPeerManager/';
    foreach (['Settings', 'Policy', 'Inventory', 'Manager'] as $file) require $root . $file . '.php';
    $serverId = '11111111-1111-4111-8111-111111111111';
    $id1 = '22222222-2222-4222-8222-222222222222';
    $id2 = '33333333-3333-4333-8333-333333333333';
    $existingId = '44444444-4444-4444-8444-444444444444';
    $server = new Node(['enabled' => '1', 'name' => 'existing', 'pubkey' => base64_encode(str_repeat('s', 32)),
        'tunneladdress' => '192.0.2.1/24', 'peers' => $existingId, 'interface' => 'wg0', 'mtu' => '1412']);
    $serverCollection = new Collection(); $serverCollection->nodes[$serverId] = $server;
    $existingClients = new Collection();
    $existingClients->nodes[$existingId] = new Node(['name' => 'legacy-peer', 'enabled' => '1',
        'pubkey' => base64_encode(str_repeat('l', 32)), 'tunneladdress' => '192.0.2.2/32']);
    $nativeBefore = serialize($existingClients->nodes[$existingId]);
    Config::$data = [
        'Settings' => ['profiles' => (object)['profile' => new Collection()], 'peers' => (object)['peer' => new Collection()]],
        'Server' => ['servers' => (object)['server' => $serverCollection]],
        'Client' => ['clients' => (object)['client' => $existingClients]]
    ];
    $manager = new Manager();
    check($manager->expire() === ['changed' => [], 'servers' => []], 'install leaves native-only peers unmanaged');
    $manual = $manager->snapshot()['rows'][0];
    check($manual['origin'] === 'native' && !$manual['managed'] && $manual['adoptable'], 'native peer initially read only');
    rejects(fn () => $manager->update($existingId, ['enabled' => '0']), 'cannot revoke native-only peer');
    rejects(fn () => $manager->update($existingId, ['expires' => (string)(time() + 600)]), 'cannot expire native-only peer');
    rejects(fn () => $manager->export($existingId), 'cannot export native-only peer');
    check(Config::$saves === 0, 'no writes when inspecting or rejecting native-only peers');
    $manager->saveProfile($serverId, ['endpoint' => 'vpn.example.com:51820', 'routes' => '198.51.100.0/24', 'dns' => '']);
    check(!isset(Config::$data['Settings']['profiles']->profile->nodes[$serverId]), 'profile must not shadow WireGuard server UUID');
    $request1 = $id1;
    $first = $manager->create(['request_id' => $id1, 'server' => $serverId, 'name' => 'phone', 'expires' => (string)(time() + 3600)]);
    $id1 = $first['uuid'];
    check($request1 !== $id1, 'request ID must not control native UUID');
    check(!isset(Config::$data['Settings']['peers']->peer->nodes[$id1]), 'metadata must not shadow client UUID');
    function metadata(string $id) {
        foreach (Config::$data['Settings']['peers']->peer->nodes as $meta) {
            if ((string)$meta->client === $id) return $meta;
        }
        throw new \RuntimeException('Missing peer metadata');
    }
    check(str_contains($first['config'], 'Address = 192.0.2.3/32'), 'skip native-only address');
    check((string)metadata($id1)->privkey === '', 'private key not stored by default');
    $saves = Config::$saves;
    rejects(fn () => $manager->create(['request_id' => $request1, 'server' => $serverId, 'name' => 'different', 'expires' => '0']), 'idempotent create');
    check(Config::$saves === $saves, 'duplicate must not save');
    $manager->update($id1, ['enabled' => '0']);
    $second = $manager->create(['request_id' => $id2, 'server' => $serverId, 'name' => 'laptop', 'store_key' => '1']);
    $id2 = $second['uuid'];
    check(str_contains($second['config'], 'Address = 192.0.2.4/32'), 'disabled peer address stays reserved');
    check($manager->export($id2)['config'] === $second['config'], 'saved-key re-export matches creation');
    rejects(fn () => $manager->export($id1), 'one-time private key cannot be reconstructed');
    // Reproduce 0.1.0 XML where the last node wins OPNsense's global UUID lookup.
    $profiles = Config::$data['Settings']['profiles']->profile;
    $profile = reset($profiles->nodes);
    unset($profile->fields['server']);
    $profiles->nodes = [$serverId => $profile];
    $old = metadata($id2);
    unset($old->fields['client'], $old->fields['request_id']);
    $peers = Config::$data['Settings']['peers']->peer;
    unset($peers->nodes[$old->uuid]);
    $peers->nodes[$id2] = $old;
    $native = serialize(Config::$data['Client']);
    $manager->expire();
    check(!isset(Config::$data['Settings']['profiles']->profile->nodes[$serverId]), 'legacy profile rekeyed');
    check(!isset(Config::$data['Settings']['peers']->peer->nodes[$id2]), 'legacy metadata rekeyed');
    check($manager->export($id2)['config'] === $second['config'], 'migration preserves private key and export');
    check(serialize(Config::$data['Client']) === $native, 'migration preserves native clients');
    check((string)metadata($id2)->request_id === $id2, 'old request remains reserved');
    check($manager->snapshot()['instances'][0]['endpoint'] === 'vpn.example.com:51820', 'profile kept');
    $saves = Config::$saves;
    $manager->expire();
    check(Config::$saves === $saves, 'migration only runs once');
    metadata($id2)->expires = (string)(time() - 1);
    $expiration = $manager->expire();
    check($expiration['changed'] === [$id2], 'only expired enabled peer disabled');
    check((string)Config::$data['Client']['clients']->client->nodes[$id2]->enabled === '0', 'expiry persisted');
    check((string)Config::$data['Client']['clients']->client->nodes[$id1]->enabled === '0', 'manual disable preserved');
    rejects(fn () => $manager->update($id2, ['enabled' => '1']), 'cannot enable expired peer');
    $manager->update($id2, ['expires' => (string)(time() + 3600)]);
    check((string)Config::$data['Client']['clients']->client->nodes[$id2]->enabled === '0', 'renewal does not enable');
    $manager->update($id2, ['enabled' => '1']);
    Config::$data['Client']['clients']->client->nodes[$id2]->pubkey = base64_encode(str_repeat('x', 32));
    metadata($id2)->expires = (string)(time() - 1);
    check($manager->expire()['changed'] === [], 'expiry cannot touch a peer with a replaced key');
    rejects(fn () => $manager->update($id2, ['enabled' => '0']), 'ownership mismatch');
    Backend::$failSync = true;
    check($manager->update($id1, ['enabled' => '1'])['apply']['status'] === 'pending', 'failure must not claim applied');
    check(count(Config::$data['Client']['clients']->client->nodes) === 3, 'no unexpected peers');
    check((string)Config::$data['Client']['clients']->client->nodes[$existingId]->enabled === '1', 'legacy peer left enabled');
    check(in_array($existingId, explode(',', (string)Config::$data['Server']['servers']->server->nodes[$serverId]->peers), true), 'legacy peer stays attached');
    $manager->expire();
    check(metadata($id1) !== null, 'retry keeps metadata after configured disable');
    check(serialize(Config::$data['Client']['clients']->client->nodes[$existingId]) === $nativeBefore, 'native-only peer unchanged');
    Config::$data['Client']['clients']->client->del($id1);
    check(!in_array($id1, array_column($manager->snapshot()['rows'], 'uuid'), true), 'native deletion hides managed peer');
    rejects(fn () => $manager->update($id1, ['enabled' => '1']), 'cannot restore a deleted peer from metadata');
    check($manager->expire()['changed'] === [], 'cron skips deleted peer');
    check(!isset(Config::$data['Client']['clients']->client->nodes[$id1]), 'cron never recreates a deleted peer');
    check($manager->snapshot()['orphans'] === [$id1], 'detect orphan');
    rejects(fn () => $manager->cleanup($id2, ['confirm' => $id2]), 'refuse cleanup for existing client');
    $manager->cleanup($id1, ['confirm' => $id1]);
    check($manager->snapshot()['orphans'] === [], 'purge orphan only');

    Backend::$failSync = false;
    $view = fn () => array_column($manager->snapshot()['rows'], null, 'uuid')[$existingId];
    $oldKey = (string)Config::$data['Client']['clients']->client->nodes[$existingId]->pubkey;
    $iface = ['if' => 'wg0', 'type' => 'interface'];
    $record = ['if' => 'wg0', 'type' => 'peer', 'public-key' => $oldKey, 'latest-handshake' => '123',
        'transfer-rx' => '456', 'transfer-tx' => '789'];
    Backend::$records = [$iface, $record];
    check($view()['connections'][0] === ['interface' => 'wg0', 'loaded' => true, 'handshake' => 123,
        'rx' => 456, 'tx' => 789], 'runtime counters');
    check(!str_contains(json_encode($view()), $oldKey), 'no raw key in list');
    $review = ['revision' => $view()['revision']];
    rejects(fn () => $manager->adopt($existingId, []), 'stale adoption');
    $more = Config::$data['Server']['servers']->server;
    $more->nodes['55555555-5555-4555-8555-555555555555'] = new Node(['name' => 'other', 'peers' => $existingId, 'interface' => 'wg2']);
    check(!$view()['adoptable'], 'multiple instances are read only');
    rejects(fn () => $manager->adopt($existingId, $review), 'no multi-instance adoption');
    unset($more->nodes['55555555-5555-4555-8555-555555555555']);
    $snapshot = \Test\deep(Config::$data);
    $self = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    $good = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    $nodes = Config::$data['Client']['clients']->client;
    $server = Config::$data['Server']['servers']->server->nodes[$serverId];
    $server->peers = (string)$server->peers . ',' . $self . ',' . $good;
    $nodes->nodes[$self] = new Node(['pubkey' => (string)$server->pubkey, 'tunneladdress' => '192.0.2.7/32', 'enabled' => '1']);
    $nodes->nodes[$good] = new Node(['pubkey' => base64_encode(str_repeat('b',32)), 'tunneladdress' => '192.0.2.6/32', 'enabled' => '0']);
    $rows = fn () => array_column($manager->snapshot()['rows'], null, 'uuid');
    check(!$rows()[$self]['adoptable'] && $rows()[$self]['issue']==='self', 'server key blocked');
    rejects(fn () => $manager->adopt($self, $rows()[$self]), 'server key rejected by API');
    $batch = fn ($map) => $manager->adoptBatch(['selection' => json_encode($map), 'confirm' => 'adopt']);
    $picks = [$existingId => $view()['revision'], $good => $rows()[$good]['revision']];
    $before = Config::$saves;
    rejects(fn () => $batch($picks + [$self => $rows()[$self]['revision']]), 'unsafe selection');
    rejects(fn () => $batch([]), 'empty selection');
    rejects(fn () => $manager->adoptBatch(['selection' => json_encode($picks)]), 'no confirmation');
    $nodes->nodes[$good]->name = 'changed';
    rejects(fn () => $batch($picks), 'stale selection');
    $nodes->nodes[$good]->name = '';
    $goodKey = (string)$nodes->nodes[$good]->pubkey;
    $nodes->nodes[$good]->pubkey = $oldKey;
    check($view()['issue']==='duplicate' && !$rows()[$good]['adoptable'], 'duplicate key blocked for both');
    rejects(fn () => $batch($picks), 'duplicate key');
    $nodes->nodes[$good]->pubkey = $goodKey;
    check(Config::$saves === $before, 'no partial writes on conflict');
    $unchanged = serialize([Config::$data['Client'], Config::$data['Server']]);
    check($batch($picks)['adopted'] === 2 && Config::$saves === $before+1, 'one atomic batch');
    check($unchanged === serialize([Config::$data['Client'],Config::$data['Server']]), 'batch preserves native state');
    check(!$rows()[$self]['managed'] && !$rows()[$good]['enabled'] && !$rows()[$good]['expires'], 'skip and keep disabled');
    Config::$data = $snapshot;
    $manager->adopt($existingId, $review);
    check(serialize(Config::$data['Client']['clients']->client->nodes[$existingId]) === $nativeBefore, 'adoption preserves client');
    check($view()['managed'] && $view()['origin'] === 'adopted' && !$view()['can_export'] && !$view()['expires'], 'adopt without private key or deadline');
    rejects(fn () => $manager->adopt($existingId, $review), 'no repeat adoption');
    rejects(fn () => $manager->export($existingId), 'no export for adopted peer');
    rejects(fn () => $manager->remove($existingId, $review + ['confirm' => $existingId]), 'no deletion while enabled');
    $manager->update($existingId, ['expires' => (string)(time()+600)]);
    metadata($existingId)->expires = (string)(time()-1);
    check($manager->expire()['changed'] === [$existingId], 'adopted peer expires');
    $remove = ['revision' => $view()['revision'], 'confirm' => $existingId];
    rejects(fn () => $manager->remove($existingId, $remove), 'live peer cannot be deleted');
    Backend::$records = null;
    rejects(fn () => $manager->remove($existingId, $remove), 'requires runtime verification');
    Backend::$records = [$iface];
    rejects(fn () => $manager->remove($existingId, $review + ['confirm' => $existingId]), 'stale delete');
    rejects(fn () => $manager->remove($existingId, ['revision' => $remove['revision']]), 'explicit confirmation');
    $manager->remove($existingId, $remove);
    check(!isset(Config::$data['Client']['clients']->client->nodes[$existingId]), 'remove native client');
    check(!in_array($existingId, explode(',', (string)Config::$data['Server']['servers']->server->nodes[$serverId]->peers), true), 'remove relation');
    check($manager->snapshot()['orphans'] === [], 'metadata removed');
    $new = $manager->create(['request_id' => '66666666-6666-4666-8666-666666666666', 'server' => $serverId, 'name' => 'reuse']);
    check(str_contains($new['config'], 'Address = 192.0.2.2/32'), 'deleted address reusable');
    check(!Config::$locked, 'config lock released on success and failure');
    echo "Manager: lifecycle, ownership, idempotency, expiry, native adoption, telemetry, deletion, orphan cleanup and failed-apply checks passed.\n";
}
