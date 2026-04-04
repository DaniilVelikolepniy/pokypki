<?php

/**
 * Class shopKmsuppliersPluginImportDeleteHistoryController
 */
class shopKmsuppliersPluginImportDeleteHistoryController extends waJsonController
{
    /**
     * @throws waException
     * @throws waRightsException
     */
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $ids = waRequest::post('id', false, waRequest::TYPE_ARRAY);
        if ($ids) {
            $deleter = new shopKmsuppliersPluginServiceDeleter();

            foreach ($ids as $id) {
                if ($deleter->deleteImportHistoryData($id)) {
                    $this->response[] = $id;
                }
            }
        } else {
            $this->errors = array('Не передано идентификатора импорта');
        }
    }
}

