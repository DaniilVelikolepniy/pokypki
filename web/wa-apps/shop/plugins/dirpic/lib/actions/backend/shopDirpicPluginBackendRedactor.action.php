<?php

class shopDirpicPluginBackendRedactorAction extends waViewAction
{


	public function execute()
	{
		$dirpic = wa()->getPlugin('dirpic');
		$this->view->assign('version', $dirpic->getVersion());
	}
}