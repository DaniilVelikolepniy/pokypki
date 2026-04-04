<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 25/02/15
 * Time: 15:26
 */
class shopKmsuppliersPluginImportListAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        // Parameters for the list
        $start = waRequest::request('start', 0, 'int');
        $limit = waRequest::request('records', 10, 'int');
        $total_rows = true;

        $si = new shopKmsuppliersPluginImportModel();
        $all = $si->getAllImports($start, $limit, $total_rows);
        $ss = new shopKmsuppliersPluginSupplierModel();
        $all_suppliers = $ss->getAll('id');
        foreach ($all as $key => $i) {
            $suppliers = unserialize($i['suppliers'], ['allowed_classes' => false]);
            if (is_array($suppliers)) {
                $all[$key]['suppliers'] = array();
                foreach ($suppliers as $sk => $s) {
                    $all[$key]['suppliers'][] = isset($all_suppliers[$s]) ? $all_suppliers[$s] : false;
                }
            }
            $all[$key]['user'] = array(
                'id'    => 0,
                'name' => $i['user_id'] == -1 ? 'робот' : 'Нет',
                'photo' => $i['user_id'] == -1 ? '<i class="animal-monkey icon16"></i>' : '',
            );
            if ($i['user_id'] > 0) {
                $user = new waContact($i['user_id']);
                $all[$key]['user'] = $user->exists()
                    ? array(
                        'id'    => $i['user_id'],
                        'name'  => $user->getName(),
                        'photo' => '<img width="20" height="20" class="userpic" src="' . $user->getPhoto(20) . '">',
                    )
                    : array(
                        'id'    => 0,
                        'name'  => 'удаленный пользователь',
                        'photo' => '<img width="20" height="20" class="userpic" src="/wa-content/img/userpic20@2x.jpg">',
                    );
            }
            $all[$key]['settings'] = json_encode((new shopKmsuppliersPluginSettings($i['id']))->getData(), JSON_PRETTY_PRINT);
        }

        $this->view->assign('imports', $all);

        shopKmsuppliersPluginHelper::assignPagination($this->view, $start, $limit, $total_rows);
    }
}
