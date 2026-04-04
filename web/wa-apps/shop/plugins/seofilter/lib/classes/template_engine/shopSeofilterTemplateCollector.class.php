<?php

class shopSeofilterTemplateCollector
{
    private $storefront;
    private $category_id;
    private $category_page;
    private $active_contexts;
    /** @var shopSeofilterLayoutsCollection */
    private $collection;
    /** @var shopSeofilterFilter */
    private $filter;
    /** @var shopSeofilterDefaultTemplateModel */
    private $default_template_model;


    public function __construct(shopSeofilterFilter $filter, $storefront, $category_id, $category_page)
    {
        $this->collection = new shopSeofilterLayoutsCollection();

        $this->filter = $filter;
        $this->storefront = $storefront;
        $this->category_id = $category_id;
        $this->category_page = $category_page;
        $this->default_template_model = new shopSeofilterDefaultTemplateModel();
        $this->active_contexts = $this->getActiveContexts();

        $this->collectPersonalRulesLayouts();
        $this->collectDefaultLayouts();
        $this->collectGeneralDefaultLayouts();
    }

    public function getTemplates()
    {
        return $this->collection->getUpperItems();
    }

    private function collectPersonalRulesLayouts()
    {
        $rule = $this->filter->getActivePersonalRule($this->storefront, $this->category_id);
        if (!$rule) {
            return;
        }

        $rule_templates = $rule->templates($this->active_contexts);
        foreach ($rule_templates as $context => $template) {
            $this->collection->push($template);
        }
    }

    private function collectDefaultLayouts()
    {
        $template_settings = shopSeofilterDefaultTemplateSettingsModel::getSettings($this->storefront);
        $default_templates = $this->default_template_model->getActiveTemplates($this->storefront, $this->active_contexts);

        foreach ($default_templates as $template) {
            foreach ($this->explodeTemplateByIgnoreRules($template_settings, $template) as $template_part_data) {
                $priority = $template_part_data['priority'];
                $template_part = $template_part_data['template'];

                $this->collection->push($template_part, $priority);
            }
        }
    }

    private function collectGeneralDefaultLayouts()
    {
        $template_settings = shopSeofilterDefaultTemplateSettingsModel::getSettings('*');
        $general_default_templates = $this->default_template_model->getActiveTemplates('*', $this->active_contexts);

        foreach ($general_default_templates as $field => $template) {
            foreach ($this->explodeTemplateByIgnoreRules($template_settings, $template) as $template_part_data) {
                $priority = $template_part_data['priority'];
                $template_part = $template_part_data['template'];

                $this->collection->push($template_part, $priority);
            }
        }
    }

    private function explodeTemplateByIgnoreRules(shopSeofilterDefaultTemplateSettings $template_settings, array $template)
    {
        $template_part_data = [];

        if ($template_settings->ignore_personal_headers) {
            $part = [];

            foreach ($template as $field => $t) {
                if ($this->isHeaderField($field)) {
                    $part[$field] = $t;
                }
            }

            if (count($part) > 0) {
                $template_part_data[] = [
                    'priority' => shopSeofilterLayoutsCollection::OVERWRITE_BASIC_PRIORITY,
                    'template' => $part,
                ];
            }
        }

        if ($template_settings->ignore_personal_description) {
            $part = [];

            foreach ($template as $field => $t) {
                if ($this->isDescriptionField($field)) {
                    $part[$field] = $t;
                }
            }

            if (count($part) > 0) {
                $template_part_data[] = [
                    'priority' => shopSeofilterLayoutsCollection::OVERWRITE_BASIC_PRIORITY,
                    'template' => $part,
                ];
            }
        }

        if (count($template_part_data) > 0) {
            return $template_part_data;
        } else {
            return [
                [
                    'priority' => shopSeofilterLayoutsCollection::ONLY_EMPTY_BASIC_PRIORITY,
                    'template' => $template,
                ]
            ];
        }
    }

    private function isHeaderField($field)
    {
        return $field === 'meta_title'
            || $field === 'meta_keywords'
            || $field === 'meta_description';
    }

    private function isDescriptionField($field)
    {
        return $field === 'description'
            || $field === 'additional_description';
    }

    private function getActiveContexts()
    {
        $active_contexts = array(
            shopSeofilterDefaultTemplateModel::CONTEXT_DEFAULT,
        );

        if (wa_is_int($this->category_page) && $this->category_page > 1) {
            $active_contexts[] = shopSeofilterDefaultTemplateModel::CONTEXT_PAGINATION;
        }

        return $active_contexts;
    }
}
