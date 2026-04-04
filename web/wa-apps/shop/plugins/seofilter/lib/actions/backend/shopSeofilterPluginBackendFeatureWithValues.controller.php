<?php

class shopSeofilterPluginBackendFeatureWithValuesController extends waJsonController
{
    public function execute()
    {
        $id = waRequest::get('id');

        $this->response = $this->getFeatureWithValues($id);
    }

    private function getFeatureWithValues($id)
    {
        $price_prefix = shopSeofilterFilter::TYPE_PRICE . '_';

        if (strpos($id, $price_prefix) === 0) {
            $currency_code = substr($id, strlen($price_prefix));
            $currency_model = new shopCurrencyModel();
            $currency = $currency_model->getById($currency_code);

            if (!$currency) {
                throw new waException("Unknown currency: " . $currency_code);
            }

            return [
                'id' => shopSeofilterFilter::TYPE_PRICE . '_' . $id,
                'type' => shopSeofilterFilter::TYPE_PRICE,
                'name' => 'Цена в ' . $currency['sign'],
                'is_range' => true,
            ];
        }

        $feature_model = new shopFeatureModel();
        $feature = $feature_model->getById($id);

        if (!$feature) {
            throw new waException("Unknown feature with id: " . $id);
        }

        $feature_id = $feature['id'];
        $type = $feature['type'];

        $values_model = shopFeatureModel::getValuesModel($type);

        if (!$values_model) {
            throw new waException("Unknown feature type: " . $type);
        }

        $feature['is_range'] = false;

        if ($type === shopFeatureModel::TYPE_BOOLEAN) {
            $feature['values'] = array(
                array('value' => '1', 'label' => 'Да',),
                array('value' => '0', 'label' => 'Нет'),
            );

            return $feature;
        }

        $values = $values_model
            ->select('*')
            ->where('feature_id = :feature_id', array('feature_id' => $feature_id))
            ->query();

        if (strpos($type, shopFeatureModel::TYPE_DIMENSION) === 0) {
            $feature['values'] = array();
            foreach ($values as $row) {
                $value = new shopDimensionValue($row);
                $feature['values'][] = array(
                    'value' => '' . $value->id,
                    'label' => $value->value . ' ' . $value->unit_name,
                );
            }
        } elseif ($type === shopFeatureModel::TYPE_VARCHAR || $type === shopFeatureModel::TYPE_DOUBLE || $type === shopFeatureModel::TYPE_TEXT) {
            $feature['values'] = array();
            foreach ($values as $row) {
                $feature['values'][] = array(
                    'value' => $row['id'],
                    'label' => $row['value'],
                );
            }
        } elseif (strpos($type, shopFeatureModel::TYPE_RANGE) === 0) {
            unset($feature['values']);
            $feature['is_range'] = true;
        } elseif ($type === shopFeatureModel::TYPE_COLOR) {
            $feature['values'] = array();
            foreach ($values as $row) {
                $feature['values'][] = array(
                    'value' => '' . $row['id'],
                    'label' => $row['value'],
                );
            }
        }

        return $feature;
    }
}
