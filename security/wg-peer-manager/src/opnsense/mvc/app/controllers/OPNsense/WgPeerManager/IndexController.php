<?php

namespace OPNsense\WgPeerManager;

class IndexController extends \OPNsense\Base\IndexController
{
    protected function templateJSIncludes()
    {
        return array_merge(parent::templateJSIncludes(), [
            '/ui/js/qrcode.js', '/ui/js/jquery.qrcode.js', '/ui/js/wgpeermanager.js?release=020'
        ]);
    }

    public function indexAction()
    {
        $this->view->pick('OPNsense/WgPeerManager/index');
    }
}
