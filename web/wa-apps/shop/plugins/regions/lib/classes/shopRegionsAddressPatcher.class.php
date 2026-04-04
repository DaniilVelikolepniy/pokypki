<?php

class shopRegionsAddressPatcher
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function patchAll(shopRegionsCity $city)
    {
        $this->patchAuthContactAddress($city);
        $this->patchCheckoutContactAddress($city);
        $this->patchCheckoutOrderRegionAddress($city);
    }

    public function patchAuthContactAddress(shopRegionsCity $city, $ignore_current_address = false)
    {
        $auth_contact = $this->getAuthContact();

        if (!$auth_contact) {
            return;
        }

        if ($this->patchContactAddress($auth_contact, $city, $ignore_current_address)) {
            $auth_contact->save();
        }
    }

    public function patchCheckoutContactAddress(shopRegionsCity $city, $ignore_current_address = false)
    {
        $auth_contact = $this->getAuthContact();

        if ($auth_contact) {
            return;
        }

        $checkout = wa()->getStorage()->get('shop/checkout');

        if (!$checkout) {
            $checkout = [];
        }

        if (!isset($checkout['contact'])) {
            $checkout['contact'] = wa()->getUser();
        }

        if ($this->patchContactAddress($checkout['contact'], $city, $ignore_current_address)) {
            wa()->getStorage()->set('shop/checkout', $checkout);
        }
    }

    public function patchCheckoutOrderRegionAddress(shopRegionsCity $city, $ignore_current_address = false)
    {
        $auth_contact = $this->getAuthContact();

        if ($auth_contact) {
            return;
        }

        $checkout = wa()->getStorage()->get('shop/checkout');

        if (
            !$ignore_current_address
            && !empty($checkout['order']['region'])
            && $this->isAddressFill($checkout['order']['region'])
        ) {
            return;
        }

        if (!$checkout) {
            $checkout = [];
        }

        if (!isset($checkout['order'])) {
            $checkout['order'] = [];
        }

        $checkout['order']['region'] = [
            'country' => $city->getCountryIso3(),
            'region' => $city->getRegionCode(),
            'city' => $city->getName(),
            'zip' => $city->getZip()
        ];
        wa()->getStorage()->set('shop/checkout', $checkout);
    }

    private function getAuthContact()
    {
        $wa_auth_user = wa()->getUser();

        if (!$wa_auth_user->isAuth()) {
            return null;
        }

        return $wa_auth_user;
    }

    private function patchContactAddress(waContact $contact, shopRegionsCity $city, $ignore_current_address = false)
    {
        if (!$ignore_current_address && $this->hasContactAddress($contact)) {
            return false;
        }

        $contact->set('address.shipping', []);
        $contact->set('address:country.shipping', $city->getCountryIso3());
        $contact->set('address:region.shipping', $city->getRegionCode());
        $contact->set('address:city.shipping', $city->getName());
        $contact->set('address:zip.shipping', $city->getZip());

        return true;
    }

    private function hasContactAddress(waContact $contact)
    {
        $address = $this->getContactAddress($contact);

        if (!$address) {
            return false;
        }

        return $this->isAddressFill($address);
    }

    private function isAddressFill($address)
    {
        return !empty($address['country']) || !empty($address['region'])
        || !empty($address['city']) || !empty($address['zip']);
    }

    private function getContactAddress(waContact $contact)
    {
        $address_from_contact = $contact->get('address.shipping', 'js');

        if (!$address_from_contact) {
            $address_from_contact = $contact->get('address', 'js');
        }

        if (isset($address_from_contact[0])) {
            $address_from_contact = $address_from_contact[0];
        }

        return ifset($address_from_contact, 'data', null);
    }
}
