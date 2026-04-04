<?php

class todayWidget extends waWidget
{
    public function defaultAction()
    {
        $data = $this->getData();
        $this->display(array(
                           'data' => $data,
                           'info' => $this->getInfo()
                       ));
    }

    private function getData()
    {
        wa('team');
        $cal = new teamCalendar();
        $cem = new waContactEventsModel();
        $date = $period_start = waDateTime::format('fulldatetime', '0:0:0', null, 'C');
        $period_end = waDateTime::format('fulldatetime', '23:59:59', null, 'C');
        $sql = "SELECT * FROM {$cem->getTableName()}
            WHERE (end >= s:start AND start <= s:end)
            ORDER BY is_allday DESC, start ASC";
        $events = $cem->query($sql, array('start' => $period_start, 'end' => $period_end))->fetchAll('id');
        $users = teamHelper::getUsers();
        $contacts = array();
        foreach ($events as $e) {
            $contacts[$e['contact_id']] = array(
                'id' => $e['contact_id'],
            );
        }
        teamUser::keepVisible($contacts);
        foreach ($events as $i => $e) {
            if (empty($contacts[$e['contact_id']])) {
                unset($events[$i]);
            }
        }
        $day = date('Y-m-d', strtotime($date));
        foreach ($users as $id => $u) {
            if (empty($u['birth_day']) || empty($u['birth_month'])) {
                continue;
            }
            $u['birthday'] = date('Y', strtotime($date))
                . '-' . str_pad($u['birth_month'], 2, '0', STR_PAD_LEFT)
                . '-' . str_pad($u['birth_day'], 2, '0', STR_PAD_LEFT);
            if ($u['birthday'] < $day || $u['birthday'] > $day) {
                continue;
            }

            $events['birthday' . $id] = [
                'id' => null,
                'calendar_id' => 'birthday',
                'contact_id' => $id,
                'name' => _w('Birthday'),
                'bg_color' => null,
                'font_color' => null,
                'icon_class' => 'cake',
                'start' => $date,
                'end' => $date,
                'is_allday' => 1,
                'is_status' => null,
                'summary' => $u['name'],
            ];
        }
        return array(
            'events' => $events,
            'users' => teamHelper::getUsers(),
            'calendars' => $cal::getCalendars(),
        );
    }
}
