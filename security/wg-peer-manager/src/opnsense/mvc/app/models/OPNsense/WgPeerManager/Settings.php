<?php

namespace OPNsense\WgPeerManager;

class Settings extends \OPNsense\Base\BaseModel
{
    /** OPNsense indexes UUIDs globally, including unrelated models. */
    private function byReference($collection, string $field): array
    {
        $index = [];
        foreach ($collection->iterateItems() as $node) {
            $id = Policy::uuid((string)$node->$field);
            if (isset($index[$id])) {
                throw new \RuntimeException('Duplicate WireGuard metadata reference');
            }
            $index[$id] = $node;
        }
        return $index;
    }

    public function profilesByServer(): array
    {
        return $this->byReference($this->profiles->profile, 'server');
    }

    public function peersByClient(): array
    {
        return $this->byReference($this->peers->peer, 'client');
    }

    /** Run under the config lock. Only 0.1.0 used native UUIDs as metadata keys. */
    public function migrateLegacyReferences(): bool
    {
        $changed = false;
        foreach ([
            [$this->profiles->profile, 'server', ['endpoint', 'routes', 'dns']],
            [$this->peers->peer, 'client', ['server', 'pubkey', 'expires', 'privkey', 'endpoint', 'routes', 'dns', 'mtu']]
        ] as [$collection, $reference, $fields]) {
            $legacy = [];
            foreach ($collection->iterateItems() as $id => $node) {
                if ((string)$node->$reference !== '') {
                    continue;
                }
                $values = [$reference => Policy::uuid($id)];
                if ($reference === 'client') {
                    $values['request_id'] = $id;
                }
                foreach ($fields as $field) {
                    $values[$field] = (string)$node->$field;
                }
                $legacy[$id] = $values;
            }
            foreach ($legacy as $id => $values) {
                $collection->add()->setNodes($values);
                $collection->del($id);
                $changed = true;
            }
        }
        return $changed;
    }
}
