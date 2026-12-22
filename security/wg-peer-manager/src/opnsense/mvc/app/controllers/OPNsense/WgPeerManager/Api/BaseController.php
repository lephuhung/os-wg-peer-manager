<?php

namespace OPNsense\WgPeerManager\Api;

use OPNsense\Base\ApiControllerBase;
use OPNsense\WgPeerManager\Manager;

abstract class BaseController extends ApiControllerBase
{
    protected function respond(callable $callback, bool $write = false): array
    {
        $this->response->setHeader('Cache-Control', 'no-store');
        $this->response->setHeader('Pragma', 'no-cache');
        if (($write && !$this->request->isPost()) || (!$write && !$this->request->isGet())) {
            $this->response->setStatusCode(405);
            return ['status' => 'failed', 'message' => 'Method not allowed'];
        }
        if ($write) {
            $this->throwReadOnly();
        }
        try {
            return $callback(new Manager());
        } catch (\InvalidArgumentException $e) {
            $this->response->setStatusCode(400);
            return ['status' => 'failed', 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            $this->response->setStatusCode(500);
            return ['status' => 'failed', 'message' => 'Operation incomplete. Check the peer list and configd before retrying.'];
        }
    }

}
