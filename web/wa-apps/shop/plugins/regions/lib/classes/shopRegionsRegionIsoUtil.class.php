<?php

class shopRegionsRegionIsoUtil
{
    private static $ru_iso_to_region_code = array(
        'RU-AD' => 'RU-01',
        'RU-AL' => 'RU-04',
        'RU-BA' => 'RU-02',
        'RU-BU' => 'RU-03',
        'RU-DA' => 'RU-05',
        'RU-IN' => 'RU-06',
        'RU-KB' => 'RU-07',
        'RU-KL' => 'RU-08',
        'RU-KC' => 'RU-09',
        'RU-KR' => 'RU-10',
        'RU-KO' => 'RU-11',
        'RU-CR' => 'RU-91',
        'RU-ME' => 'RU-12',
        'RU-MO' => 'RU-13',
        'RU-SA' => 'RU-14',
        'RU-SE' => 'RU-15',
        'RU-TA' => 'RU-16',
        'RU-TY' => 'RU-17',
        'RU-UD' => 'RU-18',
        'RU-KK' => 'RU-19',
        'RU-CE' => 'RU-20',
        'RU-CU' => 'RU-21',
        'RU-ALT' => 'RU-22',
        'RU-ZAB' => 'RU-75',
        'RU-KAM' => 'RU-41',
        'RU-KDA' => 'RU-23',
        'RU-KYA' => 'RU-24',
        'RU-PER' => 'RU-59',
        'RU-PRI' => 'RU-25',
        'RU-STA' => 'RU-26',
        'RU-KHA' => 'RU-27',
        'RU-AMU' => 'RU-28',
        'RU-ARK' => 'RU-29',
        'RU-AST' => 'RU-30',
        'RU-BEL' => 'RU-31',
        'RU-BRY' => 'RU-32',
        'RU-VLA' => 'RU-33',
        'RU-VGG' => 'RU-34',
        'RU-VLG' => 'RU-35',
        'RU-VOR' => 'RU-36',
        'RU-IVA' => 'RU-37',
        'RU-IRK' => 'RU-38',
        'RU-KGD' => 'RU-39',
        'RU-KLU' => 'RU-40',
        'RU-KEM' => 'RU-42',
        'RU-KIR' => 'RU-43',
        'RU-KOS' => 'RU-44',
        'RU-KGN' => 'RU-45',
        'RU-KRS' => 'RU-46',
        'RU-LEN' => 'RU-47',
        'RU-LIP' => 'RU-48',
        'RU-MAG' => 'RU-49',
        'RU-MOS' => 'RU-50',
        'RU-MUR' => 'RU-51',
        'RU-NIZ' => 'RU-52',
        'RU-NGR' => 'RU-53',
        'RU-NVS' => 'RU-54',
        'RU-OMS' => 'RU-55',
        'RU-ORE' => 'RU-56',
        'RU-ORL' => 'RU-57',
        'RU-PNZ' => 'RU-58',
        'RU-PSK' => 'RU-60',
        'RU-ROS' => 'RU-61',
        'RU-RYA' => 'RU-62',
        'RU-SAM' => 'RU-63',
        'RU-SAR' => 'RU-64',
        'RU-SAK' => 'RU-65',
        'RU-SVE' => 'RU-66',
        'RU-SMO' => 'RU-67',
        'RU-TAM' => 'RU-68',
        'RU-TVE' => 'RU-69',
        'RU-TOM' => 'RU-70',
        'RU-TUL' => 'RU-71',
        'RU-TYU' => 'RU-72',
        'RU-ULY' => 'RU-73',
        'RU-CHE' => 'RU-74',
        'RU-YAR' => 'RU-76',
        'RU-MOW' => 'RU-77',
        'RU-SPE' => 'RU-78',
        'RU-SEV' => 'RU-92',
        'RU-YEV' => 'RU-79',
        'RU-NEN' => 'RU-83',
        'RU-KHM' => 'RU-86',
        'RU-CHU' => 'RU-87',
        'RU-YAN' => 'RU-89'
    );

    private static $ua_iso_to_ru_region_code = [
        'UA-43' => 'RU-91',
        'UA-40' => 'RU-92',
    ];

    public static function getRuRegionCodeByUaIso($iso)
    {
        return isset(self::$ua_iso_to_ru_region_code[$iso]) ? self::$ua_iso_to_ru_region_code[$iso] : null;
    }

    public static function getRuRegionCodeByRuIso($iso)
    {
        return isset(self::$ru_iso_to_region_code[$iso]) ? self::$ru_iso_to_region_code[$iso] : null;
    }
}
