<?php


class shopYmleasyimportPluginBackendSetupAction extends waViewAction
{

    public function execute()
    {
		$model = new shopYmleasyimportYmlModel;
		$yml =  $model->select('*')->order('id asc')->fetchAll();
		$this->view->assign('yml', $yml);
		
		$model = new shopCategoryModel();
		$categories =  $model->select('*')->where('parent_id = 0')->order('name asc')->fetchAll();
		$this->view->assign('categories', $categories);
		
		$model = new shopTypeModel();
		$types =  $model->select('*')->order('sort asc')->fetchAll();
		$this->view->assign('types', $types);
		
		$model = new shopYmleasyimportYmlModel;
		$yml = $model->select('id, md5(id) hash')->fetchAll();
		
		foreach($yml as $one_row) {
		   $cron_tasks[ $one_row['id'] ] = '* * * * * '.PHP_BINDIR.'/php '.wa()->getConfig()->getPath('root').'/cli.php shop YmleasyimportCron '.$one_row['hash'];
		}
		$this->view->assign('cron', $cron_tasks);
    }
}
