<?php
class shopYmleasyimportPluginBackendShowlogController extends waController
{
    public function execute()
    {
		$id = waRequest::get('id', 0);
		
        wa()->getResponse()->addHeader('Content-type', 'application/octet-stream');
        wa()->getResponse()->addHeader('Content-Disposition', 'attachment; filename="ymleasyimport_'.md5($id).'.log"');
        wa()->getResponse()->addHeader('Content-Transfer-Encoding', 'binary');

        echo '<br><br><b>Содержимое лога последнего импорта:</b><br><br>';
        echo shopYmleasyimportLog::get_logtext($id);
	}
}
