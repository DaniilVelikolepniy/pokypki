<?php
class contactmeFieldsModel extends waModel
{
    protected $table = 'contactme_fields';
    
    /*public function erase() {
        $this->exec("delete from `".$this->table."`");
        return;
    }*/
    
    public function getMaxId() {
        $max_id = $this->query("select max(id) m from `".$this->table."`")->fetch();
        return $max_id['m'];
    }
}