<?php

/**
 * Class shopKmsuppliersPluginMarkupRelModel
 */
class shopKmsuppliersPluginMarkupRelModel extends waModel
{
    /**
     * @var string
     */
    protected $table = 'shop_kmsuppliers_markup_rel';

    /**
     * @param $type
     * @param $ids
     *
     * @return void
     */
    public function deleteAllMarkupInfo($type, $ids)
    {
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $markupIds = $this->query(
            'select m.id from shop_kmsuppliers_markup m
                left join shop_kmsuppliers_markup_rel mrel ON mrel.markup_id = m.id
                where m.type = s:type and mrel.rel_id IN (i:ids)',
            ['type' => $type, 'ids' => $ids]
        )->fetchAll();

        $markupIds = array_column($markupIds, 'id');

        $this->exec(
            'delete mrel
              from shop_kmsuppliers_markup_rel mrel
              left join shop_kmsuppliers_markup m on mrel.markup_id = m.id
              where m.type = s:type and mrel.rel_id in (i:ids)',
            ['type' => $type, 'ids' => $ids]
        );

        if ($markupIds) {
            $this->exec(
                'delete markup, rule
            from shop_kmsuppliers_markup markup
            left join shop_kmsuppliers_markup_rule rule on rule.markup_id = markup.id
            where markup.id not in (
                select skmr.markup_id
                from shop_kmsuppliers_markup_rel skmr
                where skmr.markup_id in (i:markup_ids))
              and markup.id in (i:markup_ids)',
                ['markup_ids' => $markupIds]
            );
        }

        return ;
    }
}
