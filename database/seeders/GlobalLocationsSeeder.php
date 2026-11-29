<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class GlobalLocationsSeeder extends Seeder
{
    /**
     * Complete list of international logistics hubs, seaports, and cargo airports.
     * Preserves existing 15 locations and adds comprehensive global coverage across all continents.
     */
    public static function getLocationsData(): array
    {
        return [
            // ── EXISTING PRESERVED LOCATIONS ────────────────────────────────
            'JKT' => [
                'name' => 'Port of Tanjung Priok',
                'code' => 'IDTPP',
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'port',
                'latitude' => -6.103890,
                'longitude' => 106.882778,
                'timezone' => 'Asia/Jakarta'
            ],
            'SUB' => [
                'name' => 'Port of Tanjung Perak',
                'code' => 'IDTPS',
                'city' => 'Surabaya',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'port',
                'latitude' => -7.198200,
                'longitude' => 112.733900,
                'timezone' => 'Asia/Jakarta'
            ],
            'SIN' => [
                'name' => 'Port of Singapore',
                'code' => 'SGSIN',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'country_code' => 'SG',
                'type' => 'port',
                'latitude' => 1.264400,
                'longitude' => 103.840000,
                'timezone' => 'Asia/Singapore'
            ],
            'TYO' => [
                'name' => 'Port of Tokyo',
                'code' => 'JPTYO',
                'city' => 'Tokyo',
                'country' => 'Japan',
                'country_code' => 'JP',
                'type' => 'port',
                'latitude' => 35.619000,
                'longitude' => 139.796000,
                'timezone' => 'Asia/Tokyo'
            ],
            'SHA' => [
                'name' => 'Port of Shanghai',
                'code' => 'CNSHA',
                'city' => 'Shanghai',
                'country' => 'China',
                'country_code' => 'CN',
                'type' => 'port',
                'latitude' => 31.230400,
                'longitude' => 121.473700,
                'timezone' => 'Asia/Shanghai'
            ],
            'RTM' => [
                'name' => 'Port of Rotterdam',
                'code' => 'NLRTM',
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'type' => 'port',
                'latitude' => 51.905445,
                'longitude' => 4.466637,
                'timezone' => 'Europe/Amsterdam'
            ],
            'NYC' => [
                'name' => 'Port of New York and New Jersey',
                'code' => 'USNYC',
                'city' => 'New York',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'port',
                'latitude' => 40.684000,
                'longitude' => -74.040000,
                'timezone' => 'America/New_York'
            ],
            'LAX' => [
                'name' => 'Port of Los Angeles',
                'code' => 'USLAX',
                'city' => 'Los Angeles',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'port',
                'latitude' => 33.743000,
                'longitude' => -118.267000,
                'timezone' => 'America/Los_Angeles'
            ],
            'DXB' => [
                'name' => 'Port of Jebel Ali (Dubai)',
                'code' => 'AEDXB',
                'city' => 'Dubai',
                'country' => 'United Arab Emirates',
                'country_code' => 'AE',
                'type' => 'port',
                'latitude' => 25.011300,
                'longitude' => 55.061700,
                'timezone' => 'Asia/Dubai'
            ],
            'HAM' => [
                'name' => 'Port of Hamburg',
                'code' => 'DEHAM',
                'city' => 'Hamburg',
                'country' => 'Germany',
                'country_code' => 'DE',
                'type' => 'port',
                'latitude' => 53.532300,
                'longitude' => 9.967800,
                'timezone' => 'Europe/Berlin'
            ],
            'HKG' => [
                'name' => 'Port of Hong Kong',
                'code' => 'HKHKG',
                'city' => 'Hong Kong',
                'country' => 'Hong Kong',
                'country_code' => 'HK',
                'type' => 'port',
                'latitude' => 22.352600,
                'longitude' => 114.112700,
                'timezone' => 'Asia/Hong_Kong'
            ],
            'PKG' => [
                'name' => 'Port Klang',
                'code' => 'MYPKG',
                'city' => 'Port Klang',
                'country' => 'Malaysia',
                'country_code' => 'MY',
                'type' => 'port',
                'latitude' => 2.999900,
                'longitude' => 101.392400,
                'timezone' => 'Asia/Kuala_Lumpur'
            ],
            'SYD' => [
                'name' => 'Port Botany (Sydney)',
                'code' => 'AUSYD',
                'city' => 'Sydney',
                'country' => 'Australia',
                'country_code' => 'AU',
                'type' => 'port',
                'latitude' => -33.971200,
                'longitude' => 151.217300,
                'timezone' => 'Australia/Sydney'
            ],
            'CGK' => [
                'name' => 'Soekarno-Hatta Int Airport',
                'code' => 'CGK',
                'city' => 'Tangerang',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'airport',
                'latitude' => -6.127500,
                'longitude' => 106.653700,
                'timezone' => 'Asia/Jakarta'
            ],
            'SIN_AIR' => [
                'name' => 'Singapore Changi Cargo Hub',
                'code' => 'SIN',
                'city' => 'Singapore',
                'country' => 'Singapore',
                'country_code' => 'SG',
                'type' => 'airport',
                'latitude' => 1.364400,
                'longitude' => 103.991500,
                'timezone' => 'Asia/Singapore'
            ],

            // ── INDONESIA (DOMESTIC EXPANSION) ──────────────────────────────
            'IDBLW' => [
                'name' => 'Port of Belawan',
                'code' => 'IDBLW',
                'city' => 'Medan',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'port',
                'latitude' => 3.784400,
                'longitude' => 98.691700,
                'timezone' => 'Asia/Jakarta'
            ],
            'IDSRG' => [
                'name' => 'Port of Tanjung Emas',
                'code' => 'IDSRG',
                'city' => 'Semarang',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'port',
                'latitude' => -6.950000,
                'longitude' => 110.420000,
                'timezone' => 'Asia/Jakarta'
            ],
            'IDMAK' => [
                'name' => 'Port of Soekarno-Hatta (Makassar)',
                'code' => 'IDMAK',
                'city' => 'Makassar',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'port',
                'latitude' => -5.120000,
                'longitude' => 119.410000,
                'timezone' => 'Asia/Makassar'
            ],
            'IDBTM' => [
                'name' => 'Port of Batu Ampar',
                'code' => 'IDBTM',
                'city' => 'Batam',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'port',
                'latitude' => 1.157800,
                'longitude' => 104.004400,
                'timezone' => 'Asia/Jakarta'
            ],
            'SUB_AIR' => [
                'name' => 'Juanda Cargo Terminal',
                'code' => 'SUB',
                'city' => 'Surabaya',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'type' => 'airport',
                'latitude' => -7.379800,
                'longitude' => 112.787400,
                'timezone' => 'Asia/Jakarta'
            ],

            // ── SOUTHEAST ASIA ──────────────────────────────────────────────
            'MYTPP' => [
                'name' => 'Port of Tanjung Pelepas',
                'code' => 'MYTPP',
                'city' => 'Johor',
                'country' => 'Malaysia',
                'country_code' => 'MY',
                'type' => 'port',
                'latitude' => 1.365300,
                'longitude' => 103.551100,
                'timezone' => 'Asia/Kuala_Lumpur'
            ],
            'KUL' => [
                'name' => 'Kuala Lumpur Cargo Terminal',
                'code' => 'KUL',
                'city' => 'Sepang',
                'country' => 'Malaysia',
                'country_code' => 'MY',
                'type' => 'airport',
                'latitude' => 2.745600,
                'longitude' => 101.709900,
                'timezone' => 'Asia/Kuala_Lumpur'
            ],
            'THLCH' => [
                'name' => 'Port of Laem Chabang',
                'code' => 'THLCH',
                'city' => 'Chonburi',
                'country' => 'Thailand',
                'country_code' => 'TH',
                'type' => 'port',
                'latitude' => 13.080000,
                'longitude' => 100.880000,
                'timezone' => 'Asia/Bangkok'
            ],
            'BKK' => [
                'name' => 'Suvarnabhumi Cargo Hub',
                'code' => 'BKK',
                'city' => 'Bangkok',
                'country' => 'Thailand',
                'country_code' => 'TH',
                'type' => 'airport',
                'latitude' => 13.690000,
                'longitude' => 100.750100,
                'timezone' => 'Asia/Bangkok'
            ],
            'VNCMT' => [
                'name' => 'Cai Mep International Terminal',
                'code' => 'VNCMT',
                'city' => 'Vung Tau',
                'country' => 'Vietnam',
                'country_code' => 'VN',
                'type' => 'port',
                'latitude' => 10.518600,
                'longitude' => 107.014200,
                'timezone' => 'Asia/Ho_Chi_Minh'
            ],
            'SGN' => [
                'name' => 'Tan Son Nhat Cargo Terminal',
                'code' => 'SGN',
                'city' => 'Ho Chi Minh City',
                'country' => 'Vietnam',
                'country_code' => 'VN',
                'type' => 'airport',
                'latitude' => 10.818800,
                'longitude' => 106.652000,
                'timezone' => 'Asia/Ho_Chi_Minh'
            ],
            'PHMNL' => [
                'name' => 'Port of Manila',
                'code' => 'PHMNL',
                'city' => 'Manila',
                'country' => 'Philippines',
                'country_code' => 'PH',
                'type' => 'port',
                'latitude' => 14.583300,
                'longitude' => 120.966700,
                'timezone' => 'Asia/Manila'
            ],

            // ── EAST ASIA ───────────────────────────────────────────────────
            'CNNGB' => [
                'name' => 'Port of Ningbo-Zhoushan',
                'code' => 'CNNGB',
                'city' => 'Ningbo',
                'country' => 'China',
                'country_code' => 'CN',
                'type' => 'port',
                'latitude' => 29.868300,
                'longitude' => 121.544000,
                'timezone' => 'Asia/Shanghai'
            ],
            'CNSZX' => [
                'name' => 'Port of Shenzhen (Yantian)',
                'code' => 'CNSZX',
                'city' => 'Shenzhen',
                'country' => 'China',
                'country_code' => 'CN',
                'type' => 'port',
                'latitude' => 22.580000,
                'longitude' => 114.280000,
                'timezone' => 'Asia/Shanghai'
            ],
            'CNCAN' => [
                'name' => 'Port of Guangzhou (Nansha)',
                'code' => 'CNCAN',
                'city' => 'Guangzhou',
                'country' => 'China',
                'country_code' => 'CN',
                'type' => 'port',
                'latitude' => 22.766700,
                'longitude' => 113.600000,
                'timezone' => 'Asia/Shanghai'
            ],
            'CNTAO' => [
                'name' => 'Port of Qingdao',
                'code' => 'CNTAO',
                'city' => 'Qingdao',
                'country' => 'China',
                'country_code' => 'CN',
                'type' => 'port',
                'latitude' => 36.083300,
                'longitude' => 120.316700,
                'timezone' => 'Asia/Shanghai'
            ],
            'HKG_AIR' => [
                'name' => 'Hong Kong Int Cargo Terminal',
                'code' => 'HKG_A',
                'city' => 'Hong Kong',
                'country' => 'Hong Kong',
                'country_code' => 'HK',
                'type' => 'airport',
                'latitude' => 22.308000,
                'longitude' => 113.918500,
                'timezone' => 'Asia/Hong_Kong'
            ],
            'TWKHH' => [
                'name' => 'Port of Kaohsiung',
                'code' => 'TWKHH',
                'city' => 'Kaohsiung',
                'country' => 'Taiwan',
                'country_code' => 'TW',
                'type' => 'port',
                'latitude' => 22.616700,
                'longitude' => 120.283300,
                'timezone' => 'Asia/Taipei'
            ],
            'TPE' => [
                'name' => 'Taoyuan Cargo Terminal',
                'code' => 'TPE',
                'city' => 'Taipei',
                'country' => 'Taiwan',
                'country_code' => 'TW',
                'type' => 'airport',
                'latitude' => 25.079700,
                'longitude' => 121.234200,
                'timezone' => 'Asia/Taipei'
            ],
            'JPYOK' => [
                'name' => 'Port of Yokohama',
                'code' => 'JPYOK',
                'city' => 'Yokohama',
                'country' => 'Japan',
                'country_code' => 'JP',
                'type' => 'port',
                'latitude' => 35.443000,
                'longitude' => 139.638000,
                'timezone' => 'Asia/Tokyo'
            ],
            'NRT' => [
                'name' => 'Narita Cargo Hub',
                'code' => 'NRT',
                'city' => 'Chiba',
                'country' => 'Japan',
                'country_code' => 'JP',
                'type' => 'airport',
                'latitude' => 35.764700,
                'longitude' => 140.386300,
                'timezone' => 'Asia/Tokyo'
            ],
            'KRPUS' => [
                'name' => 'Port of Busan',
                'code' => 'KRPUS',
                'city' => 'Busan',
                'country' => 'South Korea',
                'country_code' => 'KR',
                'type' => 'port',
                'latitude' => 35.102800,
                'longitude' => 129.040300,
                'timezone' => 'Asia/Seoul'
            ],
            'KRINC' => [
                'name' => 'Port of Incheon',
                'code' => 'KRINC',
                'city' => 'Incheon',
                'country' => 'South Korea',
                'country_code' => 'KR',
                'type' => 'port',
                'latitude' => 37.456300,
                'longitude' => 126.621400,
                'timezone' => 'Asia/Seoul'
            ],
            'ICN' => [
                'name' => 'Incheon Cargo Hub',
                'code' => 'ICN',
                'city' => 'Incheon',
                'country' => 'South Korea',
                'country_code' => 'KR',
                'type' => 'airport',
                'latitude' => 37.460200,
                'longitude' => 126.440700,
                'timezone' => 'Asia/Seoul'
            ],

            // ── SOUTH ASIA ──────────────────────────────────────────────────
            'INNSA' => [
                'name' => 'Jawaharlal Nehru Port (Nhava Sheva)',
                'code' => 'INNSA',
                'city' => 'Navi Mumbai',
                'country' => 'India',
                'country_code' => 'IN',
                'type' => 'port',
                'latitude' => 18.950000,
                'longitude' => 72.950000,
                'timezone' => 'Asia/Kolkata'
            ],
            'INMAA' => [
                'name' => 'Port of Chennai',
                'code' => 'INMAA',
                'city' => 'Chennai',
                'country' => 'India',
                'country_code' => 'IN',
                'type' => 'port',
                'latitude' => 13.082700,
                'longitude' => 80.298900,
                'timezone' => 'Asia/Kolkata'
            ],
            'DEL' => [
                'name' => 'Indira Gandhi Cargo Terminal',
                'code' => 'DEL',
                'city' => 'New Delhi',
                'country' => 'India',
                'country_code' => 'IN',
                'type' => 'airport',
                'latitude' => 28.556200,
                'longitude' => 77.100000,
                'timezone' => 'Asia/Kolkata'
            ],
            'LKCMB' => [
                'name' => 'Port of Colombo',
                'code' => 'LKCMB',
                'city' => 'Colombo',
                'country' => 'Sri Lanka',
                'country_code' => 'LK',
                'type' => 'port',
                'latitude' => 6.953300,
                'longitude' => 79.846700,
                'timezone' => 'Asia/Colombo'
            ],
            'PKKHI' => [
                'name' => 'Port of Karachi',
                'code' => 'PKKHI',
                'city' => 'Karachi',
                'country' => 'Pakistan',
                'country_code' => 'PK',
                'type' => 'port',
                'latitude' => 24.833300,
                'longitude' => 66.983300,
                'timezone' => 'Asia/Karachi'
            ],
            'BDCGP' => [
                'name' => 'Port of Chittagong',
                'code' => 'BDCGP',
                'city' => 'Chittagong',
                'country' => 'Bangladesh',
                'country_code' => 'BD',
                'type' => 'port',
                'latitude' => 22.316700,
                'longitude' => 91.800000,
                'timezone' => 'Asia/Dhaka'
            ],

            // ── MIDDLE EAST ─────────────────────────────────────────────────
            'AEKHL' => [
                'name' => 'Port of Khalifa',
                'code' => 'AEKHL',
                'city' => 'Abu Dhabi',
                'country' => 'United Arab Emirates',
                'country_code' => 'AE',
                'type' => 'port',
                'latitude' => 24.850000,
                'longitude' => 54.700000,
                'timezone' => 'Asia/Dubai'
            ],
            'DWC' => [
                'name' => 'Al Maktoum Int Cargo Hub',
                'code' => 'DWC',
                'city' => 'Dubai',
                'country' => 'United Arab Emirates',
                'country_code' => 'AE',
                'type' => 'airport',
                'latitude' => 24.896000,
                'longitude' => 55.161400,
                'timezone' => 'Asia/Dubai'
            ],
            'SAJED' => [
                'name' => 'Jeddah Islamic Port',
                'code' => 'SAJED',
                'city' => 'Jeddah',
                'country' => 'Saudi Arabia',
                'country_code' => 'SA',
                'type' => 'port',
                'latitude' => 21.483300,
                'longitude' => 39.183300,
                'timezone' => 'Asia/Riyadh'
            ],
            'SADAM' => [
                'name' => 'King Abdulaziz Port (Dammam)',
                'code' => 'SADAM',
                'city' => 'Dammam',
                'country' => 'Saudi Arabia',
                'country_code' => 'SA',
                'type' => 'port',
                'latitude' => 26.433300,
                'longitude' => 50.100000,
                'timezone' => 'Asia/Riyadh'
            ],
            'QAHMD' => [
                'name' => 'Port of Hamad',
                'code' => 'QAHMD',
                'city' => 'Doha',
                'country' => 'Qatar',
                'country_code' => 'QA',
                'type' => 'port',
                'latitude' => 25.013600,
                'longitude' => 51.608600,
                'timezone' => 'Asia/Qatar'
            ],
            'OMSLL' => [
                'name' => 'Port of Salalah',
                'code' => 'OMSLL',
                'city' => 'Salalah',
                'country' => 'Oman',
                'country_code' => 'OM',
                'type' => 'port',
                'latitude' => 16.940000,
                'longitude' => 54.004000,
                'timezone' => 'Asia/Muscat'
            ],

            // ── EUROPE ──────────────────────────────────────────────────────
            'AMS' => [
                'name' => 'Amsterdam Airport Schiphol Cargo',
                'code' => 'AMS',
                'city' => 'Amsterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'type' => 'airport',
                'latitude' => 52.308600,
                'longitude' => 4.763900,
                'timezone' => 'Europe/Amsterdam'
            ],
            'BEANR' => [
                'name' => 'Port of Antwerp-Bruges',
                'code' => 'BEANR',
                'city' => 'Antwerp',
                'country' => 'Belgium',
                'country_code' => 'BE',
                'type' => 'port',
                'latitude' => 51.240000,
                'longitude' => 4.400000,
                'timezone' => 'Europe/Brussels'
            ],
            'DEBRV' => [
                'name' => 'Port of Bremerhaven',
                'code' => 'DEBRV',
                'city' => 'Bremerhaven',
                'country' => 'Germany',
                'country_code' => 'DE',
                'type' => 'port',
                'latitude' => 53.550000,
                'longitude' => 8.566700,
                'timezone' => 'Europe/Berlin'
            ],
            'FRA' => [
                'name' => 'Frankfurt CargoCity',
                'code' => 'FRA',
                'city' => 'Frankfurt',
                'country' => 'Germany',
                'country_code' => 'DE',
                'type' => 'airport',
                'latitude' => 50.033300,
                'longitude' => 8.570600,
                'timezone' => 'Europe/Berlin'
            ],
            'GBFXT' => [
                'name' => 'Port of Felixstowe',
                'code' => 'GBFXT',
                'city' => 'Felixstowe',
                'country' => 'United Kingdom',
                'country_code' => 'GB',
                'type' => 'port',
                'latitude' => 51.960000,
                'longitude' => 1.350000,
                'timezone' => 'Europe/London'
            ],
            'GBLGW' => [
                'name' => 'London Gateway Port',
                'code' => 'GBLGW',
                'city' => 'London',
                'country' => 'United Kingdom',
                'country_code' => 'GB',
                'type' => 'port',
                'latitude' => 51.503900,
                'longitude' => 0.457800,
                'timezone' => 'Europe/London'
            ],
            'LHR' => [
                'name' => 'London Heathrow Cargo Terminal',
                'code' => 'LHR',
                'city' => 'London',
                'country' => 'United Kingdom',
                'country_code' => 'GB',
                'type' => 'airport',
                'latitude' => 51.470000,
                'longitude' => -0.454300,
                'timezone' => 'Europe/London'
            ],
            'FRLEH' => [
                'name' => 'Port of Le Havre',
                'code' => 'FRLEH',
                'city' => 'Le Havre',
                'country' => 'France',
                'country_code' => 'FR',
                'type' => 'port',
                'latitude' => 49.493800,
                'longitude' => 0.107700,
                'timezone' => 'Europe/Paris'
            ],
            'FRMRS' => [
                'name' => 'Port of Marseille Fos',
                'code' => 'FRMRS',
                'city' => 'Marseille',
                'country' => 'France',
                'country_code' => 'FR',
                'type' => 'port',
                'latitude' => 43.400000,
                'longitude' => 4.880000,
                'timezone' => 'Europe/Paris'
            ],
            'CDG' => [
                'name' => 'Paris Charles de Gaulle Cargo Hub',
                'code' => 'CDG',
                'city' => 'Paris',
                'country' => 'France',
                'country_code' => 'FR',
                'type' => 'airport',
                'latitude' => 49.009700,
                'longitude' => 2.547900,
                'timezone' => 'Europe/Paris'
            ],
            'ESVLC' => [
                'name' => 'Port of Valencia',
                'code' => 'ESVLC',
                'city' => 'Valencia',
                'country' => 'Spain',
                'country_code' => 'ES',
                'type' => 'port',
                'latitude' => 39.444700,
                'longitude' => -0.323600,
                'timezone' => 'Europe/Madrid'
            ],
            'ESBCN' => [
                'name' => 'Port of Barcelona',
                'code' => 'ESBCN',
                'city' => 'Barcelona',
                'country' => 'Spain',
                'country_code' => 'ES',
                'type' => 'port',
                'latitude' => 41.350000,
                'longitude' => 2.166700,
                'timezone' => 'Europe/Madrid'
            ],
            'ITGOA' => [
                'name' => 'Port of Genoa',
                'code' => 'ITGOA',
                'city' => 'Genoa',
                'country' => 'Italy',
                'country_code' => 'IT',
                'type' => 'port',
                'latitude' => 44.407200,
                'longitude' => 8.933900,
                'timezone' => 'Europe/Rome'
            ],
            'GRPIR' => [
                'name' => 'Port of Piraeus',
                'code' => 'GRPIR',
                'city' => 'Athens',
                'country' => 'Greece',
                'country_code' => 'GR',
                'type' => 'port',
                'latitude' => 37.947200,
                'longitude' => 23.637200,
                'timezone' => 'Europe/Athens'
            ],
            'TRAMB' => [
                'name' => 'Port of Ambarli (Istanbul)',
                'code' => 'TRAMB',
                'city' => 'Istanbul',
                'country' => 'Turkey',
                'country_code' => 'TR',
                'type' => 'port',
                'latitude' => 40.966700,
                'longitude' => 28.683300,
                'timezone' => 'Europe/Istanbul'
            ],
            'PLGDN' => [
                'name' => 'Port of Gdansk',
                'code' => 'PLGDN',
                'city' => 'Gdansk',
                'country' => 'Poland',
                'country_code' => 'PL',
                'type' => 'port',
                'latitude' => 54.400000,
                'longitude' => 18.683300,
                'timezone' => 'Europe/Warsaw'
            ],

            // ── NORTH AMERICA ───────────────────────────────────────────────
            'USLGB' => [
                'name' => 'Port of Long Beach',
                'code' => 'USLGB',
                'city' => 'Long Beach',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'port',
                'latitude' => 33.754000,
                'longitude' => -118.216000,
                'timezone' => 'America/Los_Angeles'
            ],
            'USSAV' => [
                'name' => 'Port of Savannah',
                'code' => 'USSAV',
                'city' => 'Savannah',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'port',
                'latitude' => 32.128900,
                'longitude' => -81.139700,
                'timezone' => 'America/New_York'
            ],
            'USHOU' => [
                'name' => 'Port of Houston',
                'code' => 'USHOU',
                'city' => 'Houston',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'port',
                'latitude' => 29.726700,
                'longitude' => -95.263600,
                'timezone' => 'America/Chicago'
            ],
            'USSEA' => [
                'name' => 'Port of Seattle',
                'code' => 'USSEA',
                'city' => 'Seattle',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'port',
                'latitude' => 47.606200,
                'longitude' => -122.332100,
                'timezone' => 'America/Los_Angeles'
            ],
            'ORD' => [
                'name' => 'Chicago O\'Hare Cargo Hub',
                'code' => 'ORD',
                'city' => 'Chicago',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'airport',
                'latitude' => 41.974200,
                'longitude' => -87.907300,
                'timezone' => 'America/Chicago'
            ],
            'MIA' => [
                'name' => 'Miami International Cargo Hub',
                'code' => 'MIA',
                'city' => 'Miami',
                'country' => 'United States',
                'country_code' => 'US',
                'type' => 'airport',
                'latitude' => 25.795900,
                'longitude' => -80.287000,
                'timezone' => 'America/New_York'
            ],
            'CAVAN' => [
                'name' => 'Port of Vancouver',
                'code' => 'CAVAN',
                'city' => 'Vancouver',
                'country' => 'Canada',
                'country_code' => 'CA',
                'type' => 'port',
                'latitude' => 49.282700,
                'longitude' => -123.120700,
                'timezone' => 'America/Vancouver'
            ],
            'YYZ' => [
                'name' => 'Toronto Pearson Cargo Terminal',
                'code' => 'YYZ',
                'city' => 'Toronto',
                'country' => 'Canada',
                'country_code' => 'CA',
                'type' => 'airport',
                'latitude' => 43.677700,
                'longitude' => -79.624800,
                'timezone' => 'America/Toronto'
            ],
            'MXZLO' => [
                'name' => 'Port of Manzanillo',
                'code' => 'MXZLO',
                'city' => 'Manzanillo',
                'country' => 'Mexico',
                'country_code' => 'MX',
                'type' => 'port',
                'latitude' => 19.052200,
                'longitude' => -104.316000,
                'timezone' => 'America/Mexico_City'
            ],
            'MEX' => [
                'name' => 'Mexico City Cargo Terminal',
                'code' => 'MEX',
                'city' => 'Mexico City',
                'country' => 'Mexico',
                'country_code' => 'MX',
                'type' => 'airport',
                'latitude' => 19.436100,
                'longitude' => -99.071900,
                'timezone' => 'America/Mexico_City'
            ],

            // ── CENTRAL & SOUTH AMERICA ─────────────────────────────────────
            'PACOL' => [
                'name' => 'Colon Container Terminal (Panama Canal)',
                'code' => 'PACOL',
                'city' => 'Colon',
                'country' => 'Panama',
                'country_code' => 'PA',
                'type' => 'port',
                'latitude' => 9.359800,
                'longitude' => -79.882400,
                'timezone' => 'America/Panama'
            ],
            'BRSSZ' => [
                'name' => 'Port of Santos',
                'code' => 'BRSSZ',
                'city' => 'Santos',
                'country' => 'Brazil',
                'country_code' => 'BR',
                'type' => 'port',
                'latitude' => -23.961900,
                'longitude' => -46.304200,
                'timezone' => 'America/Sao_Paulo'
            ],
            'GRU' => [
                'name' => 'Sao Paulo Guarulhos Cargo Hub',
                'code' => 'GRU',
                'city' => 'Sao Paulo',
                'country' => 'Brazil',
                'country_code' => 'BR',
                'type' => 'airport',
                'latitude' => -23.435600,
                'longitude' => -46.473100,
                'timezone' => 'America/Sao_Paulo'
            ],
            'ARBUE' => [
                'name' => 'Port of Buenos Aires',
                'code' => 'ARBUE',
                'city' => 'Buenos Aires',
                'country' => 'Argentina',
                'country_code' => 'AR',
                'type' => 'port',
                'latitude' => -34.580000,
                'longitude' => -58.370000,
                'timezone' => 'America/Argentina/Buenos_Aires'
            ],
            'CLVAP' => [
                'name' => 'Port of Valparaiso',
                'code' => 'CLVAP',
                'city' => 'Valparaiso',
                'country' => 'Chile',
                'country_code' => 'CL',
                'type' => 'port',
                'latitude' => -33.036000,
                'longitude' => -71.629600,
                'timezone' => 'America/Santiago'
            ],
            'COCTG' => [
                'name' => 'Port of Cartagena',
                'code' => 'COCTG',
                'city' => 'Cartagena',
                'country' => 'Colombia',
                'country_code' => 'CO',
                'type' => 'port',
                'latitude' => 10.400000,
                'longitude' => -75.533300,
                'timezone' => 'America/Bogota'
            ],
            'BOG' => [
                'name' => 'El Dorado International Cargo Hub',
                'code' => 'BOG',
                'city' => 'Bogota',
                'country' => 'Colombia',
                'country_code' => 'CO',
                'type' => 'airport',
                'latitude' => 4.701600,
                'longitude' => -74.146900,
                'timezone' => 'America/Bogota'
            ],
            'PECLO' => [
                'name' => 'Port of Callao',
                'code' => 'PECLO',
                'city' => 'Callao (Lima)',
                'country' => 'Peru',
                'country_code' => 'PE',
                'type' => 'port',
                'latitude' => -12.050000,
                'longitude' => -77.150000,
                'timezone' => 'America/Lima'
            ],

            // ── AFRICA ──────────────────────────────────────────────────────
            'EGPSD' => [
                'name' => 'Port Said (Suez Canal Hub)',
                'code' => 'EGPSD',
                'city' => 'Port Said',
                'country' => 'Egypt',
                'country_code' => 'EG',
                'type' => 'port',
                'latitude' => 31.265300,
                'longitude' => 32.301900,
                'timezone' => 'Africa/Cairo'
            ],
            'CAI' => [
                'name' => 'Cairo International Cargo Hub',
                'code' => 'CAI',
                'city' => 'Cairo',
                'country' => 'Egypt',
                'country_code' => 'EG',
                'type' => 'airport',
                'latitude' => 30.121900,
                'longitude' => 31.405600,
                'timezone' => 'Africa/Cairo'
            ],
            'ZADUR' => [
                'name' => 'Port of Durban',
                'code' => 'ZADUR',
                'city' => 'Durban',
                'country' => 'South Africa',
                'country_code' => 'ZA',
                'type' => 'port',
                'latitude' => -29.870000,
                'longitude' => 31.020000,
                'timezone' => 'Africa/Johannesburg'
            ],
            'JNB' => [
                'name' => 'O.R. Tambo Cargo Hub',
                'code' => 'JNB',
                'city' => 'Johannesburg',
                'country' => 'South Africa',
                'country_code' => 'ZA',
                'type' => 'airport',
                'latitude' => -26.136700,
                'longitude' => 28.241100,
                'timezone' => 'Africa/Johannesburg'
            ],
            'MAPTM' => [
                'name' => 'Tanger Med Port',
                'code' => 'MAPTM',
                'city' => 'Tangier',
                'country' => 'Morocco',
                'country_code' => 'MA',
                'type' => 'port',
                'latitude' => 35.890000,
                'longitude' => -5.500000,
                'timezone' => 'Africa/Casablanca'
            ],
            'KEMBA' => [
                'name' => 'Port of Mombasa',
                'code' => 'KEMBA',
                'city' => 'Mombasa',
                'country' => 'Kenya',
                'country_code' => 'KE',
                'type' => 'port',
                'latitude' => -4.050000,
                'longitude' => 39.660000,
                'timezone' => 'Africa/Nairobi'
            ],
            'NGLOS' => [
                'name' => 'Port of Apapa (Lagos)',
                'code' => 'NGLOS',
                'city' => 'Lagos',
                'country' => 'Nigeria',
                'country_code' => 'NG',
                'type' => 'port',
                'latitude' => 6.447400,
                'longitude' => 3.364400,
                'timezone' => 'Africa/Lagos'
            ],

            // ── OCEANIA ─────────────────────────────────────────────────────
            'AUMEL' => [
                'name' => 'Port of Melbourne',
                'code' => 'AUMEL',
                'city' => 'Melbourne',
                'country' => 'Australia',
                'country_code' => 'AU',
                'type' => 'port',
                'latitude' => -37.813600,
                'longitude' => 144.963100,
                'timezone' => 'Australia/Melbourne'
            ],
            'AUBNE' => [
                'name' => 'Port of Brisbane',
                'code' => 'AUBNE',
                'city' => 'Brisbane',
                'country' => 'Australia',
                'country_code' => 'AU',
                'type' => 'port',
                'latitude' => -27.380000,
                'longitude' => 153.170000,
                'timezone' => 'Australia/Brisbane'
            ],
            'NZTRG' => [
                'name' => 'Port of Tauranga',
                'code' => 'NZTRG',
                'city' => 'Tauranga',
                'country' => 'New Zealand',
                'country_code' => 'NZ',
                'type' => 'port',
                'latitude' => -37.666700,
                'longitude' => 176.183300,
                'timezone' => 'Pacific/Auckland'
            ],
            'NZAKL' => [
                'name' => 'Port of Auckland',
                'code' => 'NZAKL',
                'city' => 'Auckland',
                'country' => 'New Zealand',
                'country_code' => 'NZ',
                'type' => 'port',
                'latitude' => -36.848500,
                'longitude' => 174.763300,
                'timezone' => 'Pacific/Auckland'
            ],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = self::getLocationsData();
        foreach ($locations as $key => $loc) {
            Location::updateOrCreate(['name' => $loc['name']], $loc);
        }
    }
}
