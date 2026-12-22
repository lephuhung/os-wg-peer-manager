<?php

namespace OPNsense\WgPeerManager\Api;

use OPNsense\WgPeerManager\Manager;

class AdminController extends BaseController
{
    public function adoptAction($id = '')
    {
        return $this->respond(fn ($manager) => $manager->adopt($id, $this->request->getPost()), true);
    }

    public function adoptBatchAction()
    {
        return $this->respond(fn ($manager) => $manager->adoptBatch($this->request->getPost()), true);
    }

    public function removeAction($id = '')
    {
        return $this->respond(fn ($manager) => $manager->remove($id, $this->request->getPost()), true);
    }

    public function cleanupAction($id = '')
    {
        return $this->respond(fn ($manager) => $manager->cleanup($id, $this->request->getPost()), true);
    }
}
