<?php
return array (
  'states' => 
  array (
    'new' => 
    array (
      'name' => 'Новый',
      'options' => 
      array (
        'style' => 
        array (
          'color' => '#2b931c',
          'font-weight' => 'bold',
        ),
        'icon' => 'icon16 ss new',
      ),
      'available_actions' => 
      array (
        0 => 'process',
        1 => 'pay',
        2 => 'ship',
        3 => 'complete',
        4 => 'comment',
        5 => 'edit',
        6 => 'message',
        7 => 'delete',
        8 => 'editshippingdetails',
        9 => 'editcode',
        10 => 'initpay',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'processing' => 
    array (
      'name' => 'Подтвержден',
      'options' => 
      array (
        'icon' => 'icon16 ss confirmed',
        'style' => 
        array (
          'color' => '#0B630F',
        ),
      ),
      'available_actions' => 
      array (
        0 => 'pay',
        1 => 'ship',
        2 => 'complete',
        3 => 'comment',
        4 => 'edit',
        5 => 'message',
        6 => 'delete',
        7 => 'editshippingdetails',
        8 => 'editcode',
        9 => 'initpay',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'auth' => 
    array (
      'name' => 'Средства заблокированы',
      'options' => 
      array (
        'icon' => 'icon16 ss flag-white',
        'style' => 
        array (
          'color' => '#008800',
          'font-style' => 'italic',
        ),
      ),
      'available_actions' => 
      array (
        0 => 'capture',
        1 => 'cancel',
        2 => 'comment',
        3 => 'message',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'paid' => 
    array (
      'name' => 'Оплачен',
      'options' => 
      array (
        'icon' => 'icon16 ss flag-yellow',
        'style' => 
        array (
          'color' => '#FFCCFF',
          'font-weight' => 'bold',
        ),
      ),
      'available_actions' => 
      array (
        0 => 'ship',
        1 => 'complete',
        2 => 'refund',
        3 => 'comment',
        4 => 'message',
        5 => 'editshippingdetails',
        6 => 'editcode',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'shipped' => 
    array (
      'name' => 'Отправлен',
      'options' => 
      array (
        'icon' => 'icon16 ss sent',
        'style' => 
        array (
          'color' => '#0000FF',
          'font-style' => 'italic',
        ),
      ),
      'available_actions' => 
      array (
        0 => 'complete',
        1 => 'comment',
        2 => 'delete',
        3 => 'message',
        4 => 'editshippingdetails',
        5 => 'editcode',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'completed' => 
    array (
      'name' => 'Выполнен',
      'options' => 
      array (
        'icon' => 'icon16 ss completed',
        'style' => 
        array (
          'color' => '#0032FF',
        ),
      ),
      'available_actions' => 
      array (
        0 => 'comment',
        1 => 'refund',
        2 => 'message',
        3 => 'editcode',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'refunded' => 
    array (
      'name' => 'Возврат',
      'options' => 
      array (
        'style' => 
        array (
          'color' => '#800000',
        ),
        'icon' => 'icon16 ss trash',
      ),
      'available_actions' => 
      array (
        0 => 'message',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'deleted' => 
    array (
      'name' => 'Удален',
      'options' => 
      array (
        'style' => 
        array (
          'color' => '#888888',
          'font-weight' => 'bold',
        ),
        'icon' => 'icon16 ss trash',
      ),
      'payment_allowed' => false,
      'payment_not_allowed_text' => NULL,
      'available_actions' => 
      array (
        0 => 'restore',
        1 => 'message',
      ),
    ),
    'otgruzhen_v_tk' => 
    array (
      'name' => 'Отгружен в тк',
      'options' => 
      array (
        'style' => 
        array (
          'color' => '#330066',
        ),
        'icon' => 'icon16 ss paid',
      ),
      'available_actions' => 
      array (
      ),
      'classname' => 'shopWorkflowState',
    ),
    'obrabotany' => 
    array (
      'name' => 'Обработаны',
      'options' => 
      array (
        'icon' => 'icon16 ss flag-white',
        'style' => 
        array (
        ),
      ),
      'available_actions' => 
      array (
      ),
      'classname' => 'shopWorkflowState',
    ),
    'dostavlen' => 
    array (
      'name' => 'Доставлен',
      'options' => 
      array (
        'style' => 
        array (
          'color' => '#ccc',
        ),
        'icon' => 'icon16 ss new',
      ),
      'available_actions' => 
      array (
        0 => 'v-arkhiv',
      ),
      'classname' => 'shopWorkflowState',
    ),
    'pos' => 
    array (
      'name' => 'Заказ на кассе',
      'options' => 
      array (
        'icon' => 'icon16 ss new',
        'style' => 
        array (
          'color' => '#bae1ba',
        ),
      ),
      'available_actions' => 
      array (
        0 => 'process',
        1 => 'initpay',
        2 => 'pay',
        3 => 'ship',
        4 => 'complete',
        5 => 'comment',
        6 => 'edit',
        7 => 'editcode',
        8 => 'editshippingdetails',
        9 => 'message',
        10 => 'delete',
      ),
      'classname' => 'shopWorkflowState',
    ),
  ),
  'actions' => 
  array (
    'create' => 
    array (
      'classname' => 'shopWorkflowCreateAction',
      'internal' => true,
      'name' => 'Создать',
      'options' => 
      array (
        'log_record' => 'Заказ оформлен',
      ),
      'state' => 'new',
    ),
    'process' => 
    array (
      'classname' => 'shopWorkflowProcessAction',
      'name' => 'В обработку',
      'options' => 
      array (
        'log_record' => 'Заказ подтвержден и принят в обработку',
        'button_class' => 'green',
      ),
      'state' => 'processing',
    ),
    'pay' => 
    array (
      'classname' => 'shopWorkflowPayAction',
      'name' => 'Оплачен',
      'options' => 
      array (
        'log_record' => 'Заказ оплачен',
        'button_class' => 'yellow',
      ),
      'state' => 'paid',
    ),
    'ship' => 
    array (
      'classname' => 'shopWorkflowShipAction',
      'name' => 'Отправлен',
      'options' => 
      array (
        'log_record' => 'Заказ отправлен',
        'button_class' => 'blue',
      ),
      'state' => 'shipped',
    ),
    'refund' => 
    array (
      'classname' => 'shopWorkflowRefundAction',
      'name' => 'Возврат',
      'options' => 
      array (
        'log_record' => 'Возврат',
        'button_class' => 'red',
      ),
      'state' => 'refunded',
    ),
    'edit' => 
    array (
      'classname' => 'shopWorkflowEditAction',
      'name' => 'Редактировать заказ',
      'options' => 
      array (
        'position' => 'top',
        'icon' => 'edit',
        'log_record' => 'Заказ отредактирован',
      ),
    ),
    'delete' => 
    array (
      'classname' => 'shopWorkflowDeleteAction',
      'name' => 'Удалить',
      'options' => 
      array (
        'log_record' => 'Заказ удален',
      ),
      'state' => 'deleted',
    ),
    'restore' => 
    array (
      'classname' => 'shopWorkflowRestoreAction',
      'name' => 'Восстановить',
      'options' => 
      array (
        'icon' => 'restore',
        'log_record' => 'Заказ восстановлен',
        'button_class' => 'green',
      ),
    ),
    'complete' => 
    array (
      'classname' => 'shopWorkflowCompleteAction',
      'name' => 'Выполнен',
      'options' => 
      array (
        'log_record' => 'Заказ выполнен',
        'button_class' => 'purple',
      ),
      'state' => 'completed',
    ),
    'message' => 
    array (
      'classname' => 'shopWorkflowMessageAction',
      'name' => 'Написать клиенту',
      'options' => 
      array (
        'position' => 'top',
        'icon' => 'email',
        'log_record' => 'Сообщение отправлено',
        'template' => '',
        'sender_name' => 'general',
      ),
    ),
    'comment' => 
    array (
      'classname' => 'shopWorkflowCommentAction',
      'name' => 'Добавить комментарий',
      'options' => 
      array (
        'position' => 'bottom',
        'icon' => 'add',
        'button_class' => 'inline-link',
        'log_record' => 'Добавлен комментарий к заказу',
      ),
    ),
    'callback' => 
    array (
      'classname' => 'shopWorkflowCallbackAction',
      'internal' => true,
      'name' => 'Ответ платежной системы (callback)',
      'options' => 
      array (
        'log_record' => 'Ответ платежной системы (callback)',
      ),
    ),
    'settle' => 
    array (
      'classname' => 'shopWorkflowSettleAction',
      'internal' => true,
      'name' => 'Объединить',
      'options' => 
      array (
        'head' => true,
        'log_record' => 'Заказ был объединен с другим',
      ),
    ),
    'v-arkhiv' => 
    array (
      'name' => 'В архив',
      'options' => 
      array (
        'position' => '',
        'button_class' => '',
        'border_color' => 'ddd',
      ),
      'classname' => 'shopWorkflowAction',
      'id' => 'v-arkhiv',
    ),
    'editshippingdetails' => 
    array (
      'classname' => 'shopWorkflowEditshippingdetailsAction',
      'name' => 'Изменить параметры доставки',
      'options' => 
      array (
        'position' => 'top',
        'icon' => 'clock',
        'log_record' => 'Изменены параметры доставки',
      ),
    ),
    'auth' => 
    array (
      'classname' => 'shopWorkflowAuthAction',
      'internal' => true,
      'name' => 'Авторизовать платеж',
      'state' => 'auth',
      'options' => 
      array (
        'log_record' => 'Платеж авторизован',
      ),
    ),
    'cancel' => 
    array (
      'classname' => 'shopWorkflowCancelAction',
      'internal' => true,
      'name' => 'Отменить платеж',
      'state' => 'refunded',
      'options' => 
      array (
        'button_class' => 'red',
        'log_record' => 'Оплата заказа отменена',
      ),
    ),
    'capture' => 
    array (
      'classname' => 'shopWorkflowCaptureAction',
      'internal' => true,
      'state' => 'paid',
      'name' => 'Списать средства',
      'options' => 
      array (
        'button_class' => 'red',
        'log_record' => 'Средства списаны для оплаты заказа',
      ),
    ),
    'editcode' => 
    array (
      'classname' => 'shopWorkflowEditcodeAction',
      'name' => 'Изменить товарные коды',
      'options' => 
      array (
        'position' => 'top',
        'icon' => 'ss parameter',
        'log_record' => 'Изменены товарные коды',
      ),
    ),
    'initpay' => 
    array (
      'classname' => 'shopWorkflowInitpayAction',
      'name' => 'Оплата на кассе',
      'options' => 
      array (
        'log_record' => 'Заказ отправлен на ККТ в ручном режиме',
        'button_class' => 'green',
        'description' => 'Действие для отправки заказа на ККТ в ручном режиме.',
        'position' => 'top',
        'icon' => 'fas fa-fax',
      ),
    ),
  ),
);
