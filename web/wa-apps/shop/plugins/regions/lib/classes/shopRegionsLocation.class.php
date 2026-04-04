<?php

class shopRegionsLocation implements Serializable
{
    private $country_iso3;
    private $region_code_or_name;
    private $city;
    private $lat;
    private $lon;
    private $zip;

    public function __construct($country_iso3, $region_code_or_name, $city, $lat, $lon, $zip)
    {
        $this->country_iso3 = $country_iso3;
        $this->region_code_or_name = $region_code_or_name;
        $this->city = $city;
        $this->lat = $lat;
        $this->lon = $lon;
        $this->zip = $zip;
    }

    public function getCountryIso3()
    {
        return $this->country_iso3;
    }

    public function getRegionCodeOrName()
    {
        return $this->region_code_or_name;
    }

    public function getCity()
    {
        return $this->city;
    }

    public function getLat()
    {
        return $this->lat;
    }

    public function getLon()
    {
        return $this->lon;
    }

    public function getZip()
    {
        return $this->zip;
    }

    public function toArray()
    {
        return [
            'country_iso3' => $this->country_iso3,
            'region_code_or_name' => $this->region_code_or_name,
            'city' => $this->city,
            'lat' => $this->lat,
            'lon' => $this->lon,
            'zip' => $this->zip,
        ];
    }

    public function serialize()
    {
        return serialize($this->toArray());
    }

    public function unserialize($data)
    {
        $array = unserialize($data);
        $this->country_iso3 = $array['country_iso3'];
        $this->region_code_or_name = $array['region_code_or_name'];
        $this->city = $array['city'];
        $this->lat = $array['lat'];
        $this->lon = $array['lon'];
        $this->zip = $array['zip'];
    }
}
