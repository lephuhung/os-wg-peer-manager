<?php

namespace OPNsense\WgPeerManager\Api;

use OPNsense\WgPeerManager\Manager;

class PeerController extends BaseController
{
    public function listAction()
    {
        return $this->respond(fn ($manager) => $manager->snapshot());
    }

    public function profileAction($server = '')
    {
        return $this->respond(fn ($manager) => $manager->saveProfile($server, $this->request->getPost()), true);
    }

    public function createAction()
    {
        return $this->respond(fn ($manager) => $manager->create($this->request->getPost()), true);
    }

    public function updateAction($id = '')
    {
        return $this->respond(fn ($manager) => $manager->update($id, $this->request->getPost()), true);
    }

    public function exportAction($id = '')
    {
        return $this->respond(fn ($manager) => $manager->export($id), true);
    }
}
