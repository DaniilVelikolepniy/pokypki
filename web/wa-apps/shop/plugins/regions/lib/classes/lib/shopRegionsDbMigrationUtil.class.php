<?php

class shopRegionsDbMigrationUtil
{
    const ER_CANT_DROP_FIELD_OR_KEY = 1091;
    const ER_DUP_FIELDNAME = 1060;

    public static function execAndIgnoreErrorCode($query, $error_code)
    {
        $model = new waModel();

        try {
            $model->exec($query);
        } catch (waDbException $e) {
            if (strpos($e->real_message, "Query Error {$error_code}:") !== 0) {
                throw $e;
            }
        }
    }
}
