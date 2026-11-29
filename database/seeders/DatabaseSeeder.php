<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with demo accounts & global shipments.
     */
    public function run(): void
    {
        $etaService = new EtaService();

        // ══════════════════════════════════════════════════════════════════════════
        // 1. DEMO ACCOUNTS (Password: password123)
        // ══════════════════════════════════════════════════════════════════════════
        $admin = User::updateOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name'      => 'Serena',
                'password'  => Hash::make('password123'),
                'role'      => User::ROLE_ADMIN,
                'phone'     => '+62-21-5088-7700',
                'company'   => 'CargoTrace Global HQ',
                'is_active' => true,
            ]
        );

        $operator = User::updateOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name'      => 'Abian',
                'password'  => Hash::make('password123'),
                'role'      => User::ROLE_OPERATOR,
                'phone'     => '+62-21-5088-7711',
                'company'   => 'CargoTrace Regional Hub',
                'is_active' => true,
            ]
        );

        $customer = User::updateOrCreate(
            ['email' => 'customer@cargotrace.com'],
            [
                'name'      => 'Karina',
                'password'  => Hash::make('password123'),
                'role'      => User::ROLE_CUSTOMER,
                'phone'     => '+62-811-9988-7766',
                'company'   => 'PT Nusantara Global Export',
                'is_active' => true,
            ]
        );

        // ══════════════════════════════════════════════════════════════════════════
        // 2. GLOBAL CARRIER PARTNERS
        // ══════════════════════════════════════════════════════════════════════════
        $carriersData = [
            ['name' => 'Maersk Line',              'code' => 'MAEU', 'country' => 'Denmark',       'service_type' => 'sea',        'website' => 'https://www.maersk.com'],
            ['name' => 'MSC Mediterranean',        'code' => 'MSCU', 'country' => 'Switzerland',   'service_type' => 'sea',        'website' => 'https://www.msc.com'],
            ['name' => 'CMA CGM Group',            'code' => 'CMDU', 'country' => 'France',        'service_type' => 'sea',        'website' => 'https://www.cma-cgm.com'],
            ['name' => 'Hapag-Lloyd',              'code' => 'HLCU', 'country' => 'Germany',       'service_type' => 'sea',        'website' => 'https://www.hapag-lloyd.com'],
            ['name' => 'Singapore Airlines Cargo', 'code' => 'SQC',  'country' => 'Singapore',     'service_type' => 'air',        'website' => 'https://www.siacargo.com'],
            ['name' => 'Garuda Indonesia Cargo',   'code' => 'GAX',  'country' => 'Indonesia',     'service_type' => 'air',        'website' => 'https://cargo.garuda-indonesia.com'],
            ['name' => 'DHL Global Forwarding',    'code' => 'DHLA', 'country' => 'Germany',       'service_type' => 'multimodal', 'website' => 'https://www.dhl.com'],
        ];

        $carriers = [];
        foreach ($carriersData as $c) {
            $carriers[$c['code']] = Carrier::updateOrCreate(['code' => $c['code']], $c);
        }

        // ══════════════════════════════════════════════════════════════════════════
        // 3. GLOBAL HUBS & SEAPORTS (Accurate Geocoded Coordinates)
        // ══════════════════════════════════════════════════════════════════════════
        $locationsData = [
            'JKT' => ['name' => 'Port of Tanjung Priok',          'code' => 'IDTPP', 'city' => 'Jakarta',     'country' => 'Indonesia',     'type' => 'port',    'latitude' => -6.103890, 'longitude' => 106.882778, 'timezone' => 'Asia/Jakarta'],
            'SUB' => ['name' => 'Port of Tanjung Perak',          'code' => 'IDTPS', 'city' => 'Surabaya',    'country' => 'Indonesia',     'type' => 'port',    'latitude' => -7.198200, 'longitude' => 112.733900, 'timezone' => 'Asia/Jakarta'],
            'SIN' => ['name' => 'Port of Singapore',              'code' => 'SGSIN', 'city' => 'Singapore',   'country' => 'Singapore',     'type' => 'port',    'latitude' => 1.264400,  'longitude' => 103.840000, 'timezone' => 'Asia/Singapore'],
            'TYO' => ['name' => 'Port of Tokyo',                  'code' => 'JPTYO', 'city' => 'Tokyo',       'country' => 'Japan',         'type' => 'port',    'latitude' => 35.619000, 'longitude' => 139.796000, 'timezone' => 'Asia/Tokyo'],
            'SHA' => ['name' => 'Port of Shanghai',               'code' => 'CNSHA', 'city' => 'Shanghai',    'country' => 'China',         'type' => 'port',    'latitude' => 31.230400, 'longitude' => 121.473700, 'timezone' => 'Asia/Shanghai'],
            'RTM' => ['name' => 'Port of Rotterdam',              'code' => 'NLRTM', 'city' => 'Rotterdam',   'country' => 'Netherlands',   'type' => 'port',    'latitude' => 51.905445, 'longitude' => 4.466637,   'timezone' => 'Europe/Amsterdam'],
            'NYC' => ['name' => 'Port of New York and New Jersey', 'code' => 'USNYC', 'city' => 'New York',    'country' => 'United States', 'type' => 'port',    'latitude' => 40.684000, 'longitude' => -74.040000, 'timezone' => 'America/New_York'],
            'LAX' => ['name' => 'Port of Los Angeles',            'code' => 'USLAX', 'city' => 'Los Angeles',  'country' => 'United States', 'type' => 'port',    'latitude' => 33.743000, 'longitude' => -118.267000,'timezone' => 'America/Los_Angeles'],
            'DXB' => ['name' => 'Port of Jebel Ali (Dubai)',      'code' => 'AEDXB', 'city' => 'Dubai',        'country' => 'United Arab Emirates', 'type' => 'port', 'latitude' => 25.011300, 'longitude' => 55.061700, 'timezone' => 'Asia/Dubai'],
            'HAM' => ['name' => 'Port of Hamburg',                'code' => 'DEHAM', 'city' => 'Hamburg',      'country' => 'Germany',       'type' => 'port',    'latitude' => 53.532300, 'longitude' => 9.967800,   'timezone' => 'Europe/Berlin'],
            'HKG' => ['name' => 'Port of Hong Kong',              'code' => 'HKHKG', 'city' => 'Hong Kong',    'country' => 'Hong Kong',     'type' => 'port',    'latitude' => 22.352600, 'longitude' => 114.112700, 'timezone' => 'Asia/Hong_Kong'],
            'PKG' => ['name' => 'Port Klang',                     'code' => 'MYPKG', 'city' => 'Port Klang',   'country' => 'Malaysia',      'type' => 'port',    'latitude' => 2.999900,  'longitude' => 101.392400, 'timezone' => 'Asia/Kuala_Lumpur'],
            'SYD' => ['name' => 'Port Botany (Sydney)',           'code' => 'AUSYD', 'city' => 'Sydney',       'country' => 'Australia',     'type' => 'port',    'latitude' => -33.971200,'longitude' => 151.217300, 'timezone' => 'Australia/Sydney'],
            'CGK' => ['name' => 'Soekarno-Hatta Int Airport',     'code' => 'CGK',   'city' => 'Tangerang',    'country' => 'Indonesia',     'type' => 'airport', 'latitude' => -6.127500, 'longitude' => 106.653700, 'timezone' => 'Asia/Jakarta'],
            'SIN_AIR' => ['name' => 'Singapore Changi Cargo Hub', 'code' => 'SIN',   'city' => 'Singapore',    'country' => 'Singapore',     'type' => 'airport', 'latitude' => 1.364400,  'longitude' => 103.991500, 'timezone' => 'Asia/Singapore'],
        ];

        $locations = [];
        foreach ($locationsData as $key => $loc) {
            $locations[$key] = Location::updateOrCreate(['name' => $loc['name']], $loc);
        }

        // ══════════════════════════════════════════════════════════════════════════
        // 4. REALISTIC INTERNATIONAL SHIPMENTS
        // ══════════════════════════════════════════════════════════════════════════
        $shipmentsPlan = [
            // Route 1: Jakarta -> Singapore (In Transit - Sea)
            [
                'tracking_number'       => 'CT-JKT-1001',
                'reference_number'      => 'PO-2026-SG01',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['MAEU']->id,
                'origin_id'             => $locations['JKT']->id,
                'destination_id'        => $locations['SIN']->id,
                'sender_name'           => 'PT Sumber Logistik Jakarta',
                'sender_address'        => 'Kawasan Berikat Priok Blok C, Jakarta',
                'receiver_name'         => 'Singa Trading Corp Ltd',
                'receiver_address'      => '12 Marina Boulevard, Singapore',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Electronics & Semiconductors',
                'weight_kg'             => 4500.00,
                'volume_cbm'            => 18.5,
                'quantity'              => 120,
                'status'                => Shipment::STATUS_IN_TRANSIT,
                'shipping_date'         => now()->subDays(2),
                'estimated_delivery'    => now()->addDays(1),
                'current_lat'           => 0.150000,
                'current_lng'           => 105.100000,
                'current_location_name' => 'Strait of Malacca (En route to Singapore)',
                'events' => [
                    ['status' => 'confirmed',  'title' => 'Booking Confirmed', 'location' => 'Port of Tanjung Priok', 'days_ago' => 3],
                    ['status' => 'picked_up',  'title' => 'Container Loaded',  'location' => 'Jakarta Terminal 3',     'days_ago' => 2],
                    ['status' => 'in_transit', 'title' => 'Vessel Departed',   'location' => 'Java Sea Northbound',    'days_ago' => 1],
                ]
            ],

            // Route 2: Surabaya -> Tokyo (Delivered - Sea)
            [
                'tracking_number'       => 'CT-SUB-2002',
                'reference_number'      => 'PO-2026-JP02',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['MSCU']->id,
                'origin_id'             => $locations['SUB']->id,
                'destination_id'        => $locations['TYO']->id,
                'sender_name'           => 'PT Agro Jatim Mandiri',
                'sender_address'        => 'Tanjung Perak Port Area, Surabaya',
                'receiver_name'         => 'Yamamoto Foods KK',
                'receiver_address'      => 'Chuo-ku, Tokyo, Japan',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Processed Seafood & Cold Chain',
                'weight_kg'             => 12800.00,
                'volume_cbm'            => 36.0,
                'quantity'              => 800,
                'status'                => Shipment::STATUS_DELIVERED,
                'shipping_date'         => now()->subDays(10),
                'estimated_delivery'    => now()->subDays(2),
                'actual_delivery'       => now()->subDays(2)->addHours(4),
                'current_lat'           => 35.619000,
                'current_lng'           => 139.796000,
                'current_location_name' => 'Port of Tokyo Container Yard',
                'events' => [
                    ['status' => 'picked_up',        'title' => 'Reefer Container Loaded',       'location' => 'Port of Tanjung Perak', 'days_ago' => 10],
                    ['status' => 'in_transit',       'title' => 'Transit via South China Sea',   'location' => 'South China Sea',       'days_ago' => 6],
                    ['status' => 'at_port',          'title' => 'Vessel Berthed in Tokyo',       'location' => 'Port of Tokyo',         'days_ago' => 3],
                    ['status' => 'out_for_delivery', 'title' => 'Customs Cleared & Dispatched',  'location' => 'Tokyo Customs Hub',     'days_ago' => 2],
                    ['status' => 'delivered',        'title' => 'Delivered to Consignee Facility','location' => 'Tokyo Cold Depot',      'days_ago' => 2],
                ]
            ],

            // Route 3: Singapore -> Rotterdam (Delayed - Sea)
            [
                'tracking_number'       => 'CT-SIN-3003',
                'reference_number'      => 'PO-2026-EU03',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['CMDU']->id,
                'origin_id'             => $locations['SIN']->id,
                'destination_id'        => $locations['RTM']->id,
                'sender_name'           => 'Asian Precision Components',
                'sender_address'        => 'Jurong Logistics Park, Singapore',
                'receiver_name'         => 'Van Der Meer Industrial NV',
                'receiver_address'      => 'Waalhaven, Rotterdam, Netherlands',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Industrial Machinery Parts',
                'weight_kg'             => 24000.00,
                'volume_cbm'            => 65.0,
                'quantity'              => 42,
                'status'                => Shipment::STATUS_DELAYED,
                'shipping_date'         => now()->subDays(18),
                'estimated_delivery'    => now()->subDays(1),
                'current_lat'           => 12.500000,
                'current_lng'           => 43.500000,
                'current_location_name' => 'Red Sea / Bab-el-Mandeb Strait',
                'events' => [
                    ['status' => 'picked_up',  'title' => 'Departed Singapore Port',           'location' => 'Port of Singapore', 'days_ago' => 18],
                    ['status' => 'in_transit', 'title' => 'Crossed Indian Ocean',              'location' => 'Arabian Sea',        'days_ago' => 10],
                    ['status' => 'delayed',    'title' => 'Vessel Slowdown for Rerouting',     'location' => 'Gulf of Aden',       'days_ago' => 2],
                ],
                'exception' => [
                    'type'        => 'weather_delay',
                    'severity'    => 'medium',
                    'status'      => 'investigating',
                    'description' => 'Extreme sea conditions and canal congestion causing transit rerouting. Expected +28h delay.',
                ]
            ],

            // Route 4: Shanghai -> Jakarta (At Port / Customs Hold)
            [
                'tracking_number'       => 'CT-SHA-4004',
                'reference_number'      => 'PO-2026-ID04',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['MAEU']->id,
                'origin_id'             => $locations['SHA']->id,
                'destination_id'        => $locations['JKT']->id,
                'sender_name'           => 'Zhejiang Textiles Export Ltd',
                'sender_address'        => 'Pudong New Area, Shanghai, China',
                'receiver_name'         => 'PT Busana Garment Nusantara',
                'receiver_address'      => 'Kawasan Industri Pulogadung, Jakarta',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Raw Cotton Fabrics & Yarns',
                'weight_kg'             => 18500.00,
                'volume_cbm'            => 50.0,
                'quantity'              => 350,
                'status'                => Shipment::STATUS_AT_PORT,
                'shipping_date'         => now()->subDays(8),
                'estimated_delivery'    => now()->addDays(2),
                'current_lat'           => -6.103890,
                'current_lng'           => 106.882778,
                'current_location_name' => 'Port of Tanjung Priok Customs Yard',
                'events' => [
                    ['status' => 'picked_up',  'title' => 'Container Loaded Shanghai',        'location' => 'Port of Shanghai',        'days_ago' => 8],
                    ['status' => 'in_transit', 'title' => 'En Route via Karimata Strait',     'location' => 'Karimata Strait',         'days_ago' => 3],
                    ['status' => 'at_port',    'title' => 'Arrived Tanjung Priok',             'location' => 'Port of Tanjung Priok',   'days_ago' => 1],
                ],
                'exception' => [
                    'type'        => 'customs_hold',
                    'severity'    => 'medium',
                    'status'      => 'open',
                    'description' => 'Customs inspection hold pending import clearance documentation verification.',
                ]
            ],

            // Route 5: New York -> Jakarta (Air Cargo - In Transit)
            [
                'tracking_number'       => 'CT-NYC-5005',
                'reference_number'      => 'PO-2026-AIR05',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['DHLA']->id,
                'origin_id'             => $locations['NYC']->id,
                'destination_id'        => $locations['CGK']->id,
                'sender_name'           => 'Apex Medical Technologies USA',
                'sender_address'        => 'JFK Cargo Area, New York',
                'receiver_name'         => 'RSUP Nasional Medika',
                'receiver_address'      => 'Jakarta Pusat, Indonesia',
                'transport_mode'        => 'air',
                'cargo_type'            => 'Urgent Medical Diagnostic Devices',
                'weight_kg'             => 320.00,
                'volume_cbm'            => 2.8,
                'quantity'              => 14,
                'status'                => Shipment::STATUS_IN_TRANSIT,
                'shipping_date'         => now()->subHours(20),
                'estimated_delivery'    => now()->addHours(14),
                'current_lat'           => 1.364400,
                'current_lng'           => 103.991500,
                'current_location_name' => 'Singapore Changi Transit Hub (Flight Transit)',
                'events' => [
                    ['status' => 'picked_up',  'title' => 'Dispatched JFK Airport',            'location' => 'Port of New York / JFK', 'days_ago' => 1],
                    ['status' => 'in_transit', 'title' => 'Flight Arrived Singapore Transit',  'location' => 'Changi Cargo Center',    'days_ago' => 0],
                ]
            ],

            // Route 6: Jakarta -> Los Angeles (Pending Confirmation)
            [
                'tracking_number'       => 'CT-LAX-6006',
                'reference_number'      => 'PO-2026-US06',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['MSCU']->id,
                'origin_id'             => $locations['JKT']->id,
                'destination_id'        => $locations['LAX']->id,
                'sender_name'           => 'PT Furniture Kreasi Indonesia',
                'sender_address'        => 'Jepara & Tanjung Priok Port, Jakarta',
                'receiver_name'         => 'Pacific Living Designs LLC',
                'receiver_address'      => 'Long Beach, California, USA',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Handcrafted Teak Furniture',
                'weight_kg'             => 9500.00,
                'volume_cbm'            => 42.0,
                'quantity'              => 85,
                'status'                => Shipment::STATUS_PENDING,
                'shipping_date'         => now()->addDays(2),
                'estimated_delivery'    => now()->addDays(24),
                'current_lat'           => -6.103890,
                'current_lng'           => 106.882778,
                'current_location_name' => 'Tanjung Priok Container Freight Station',
                'events' => [
                    ['status' => 'pending', 'title' => 'Booking Created in System', 'location' => 'Port of Tanjung Priok', 'days_ago' => 0],
                ]
            ],

            // Route 7: Dubai -> Hamburg (In Transit - Sea)
            [
                'tracking_number'       => 'CT-DXB-7007',
                'reference_number'      => 'PO-2026-ME07',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['HLCU']->id,
                'origin_id'             => $locations['DXB']->id,
                'destination_id'        => $locations['HAM']->id,
                'sender_name'           => 'Gulf Petrochemical Industries',
                'sender_address'        => 'Jebel Ali Free Zone, Dubai',
                'receiver_name'         => 'Hanseatic Chemical Logistics',
                'receiver_address'      => 'Altenwerder, Hamburg, Germany',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Specialized Polymer Resins',
                'weight_kg'             => 28500.00,
                'volume_cbm'            => 72.0,
                'quantity'              => 54,
                'status'                => Shipment::STATUS_IN_TRANSIT,
                'shipping_date'         => now()->subDays(6),
                'estimated_delivery'    => now()->addDays(8),
                'current_lat'           => 36.140000,
                'current_lng'           => -5.350000,
                'current_location_name' => 'Strait of Gibraltar (Westbound)',
                'events' => [
                    ['status' => 'confirmed',  'title' => 'Booking Accepted',                  'location' => 'Port of Jebel Ali (Dubai)', 'days_ago' => 8],
                    ['status' => 'picked_up',  'title' => 'Containers Loaded on Hapag Vessel',  'location' => 'Jebel Ali Terminal 2',      'days_ago' => 6],
                    ['status' => 'in_transit', 'title' => 'Suez Canal Transit Completed',      'location' => 'Port Said Northbound',      'days_ago' => 2],
                ]
            ],

            // Route 8: Hong Kong -> Sydney (In Transit - Multimodal)
            [
                'tracking_number'       => 'CT-HKG-8008',
                'reference_number'      => 'PO-2026-AU08',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['DHLA']->id,
                'origin_id'             => $locations['HKG']->id,
                'destination_id'        => $locations['SYD']->id,
                'sender_name'           => 'Kowloon Smart Devices Ltd',
                'sender_address'        => 'Kwai Tsing Container Port, Hong Kong',
                'receiver_name'         => 'Austral Smart Living Corp',
                'receiver_address'      => 'Port Botany Industrial Area, Sydney',
                'transport_mode'        => 'multimodal',
                'cargo_type'            => 'Consumer Smart Audio Equipment',
                'weight_kg'             => 6200.00,
                'volume_cbm'            => 26.0,
                'quantity'              => 450,
                'status'                => Shipment::STATUS_IN_TRANSIT,
                'shipping_date'         => now()->subDays(4),
                'estimated_delivery'    => now()->addDays(5),
                'current_lat'           => -8.500000,
                'current_lng'           => 130.000000,
                'current_location_name' => 'Timor Sea (Southbound toward Sydney)',
                'events' => [
                    ['status' => 'picked_up',  'title' => 'Departed Kwai Tsing Hub',          'location' => 'Port of Hong Kong',         'days_ago' => 4],
                    ['status' => 'in_transit', 'title' => 'Crossed Coral Sea Boundary',        'location' => 'Timor Sea Transits',        'days_ago' => 1],
                ]
            ],

            // Route 9: Port Klang -> Jakarta (Delivered - Sea)
            [
                'tracking_number'       => 'CT-PKG-9009',
                'reference_number'      => 'PO-2026-MY09',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['MAEU']->id,
                'origin_id'             => $locations['PKG']->id,
                'destination_id'        => $locations['JKT']->id,
                'sender_name'           => 'Malaysian Automotive Precision',
                'sender_address'        => 'Northport, Port Klang, Malaysia',
                'receiver_name'         => 'PT Astra Komponen Indonesia',
                'receiver_address'      => 'Sunter II, Jakarta Utara',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Automotive Brake Assemblies',
                'weight_kg'             => 11200.00,
                'volume_cbm'            => 30.5,
                'quantity'              => 220,
                'status'                => Shipment::STATUS_DELIVERED,
                'shipping_date'         => now()->subDays(5),
                'estimated_delivery'    => now()->subDay(),
                'actual_delivery'       => now()->subDay()->addHours(2),
                'current_lat'           => -6.103890,
                'current_lng'           => 106.882778,
                'current_location_name' => 'Consignee Plant (Sunter, Jakarta)',
                'events' => [
                    ['status' => 'picked_up',        'title' => 'Cargo Loaded at Northport',     'location' => 'Port Klang Northport',     'days_ago' => 5],
                    ['status' => 'in_transit',       'title' => 'Malacca Strait Crossing',       'location' => 'Strait of Malacca',        'days_ago' => 3],
                    ['status' => 'at_port',          'title' => 'Discharged at Tanjung Priok',   'location' => 'Port of Tanjung Priok',    'days_ago' => 2],
                    ['status' => 'out_for_delivery', 'title' => 'Customs Released & Trucked',    'location' => 'Jakarta Green Line Exit',  'days_ago' => 1],
                    ['status' => 'delivered',        'title' => 'Consignee Received & Signed',   'location' => 'Sunter Receiving Facility','days_ago' => 1],
                ]
            ],

            // Route 10: Tokyo -> Singapore (In Transit - Air)
            [
                'tracking_number'       => 'CT-TYO-1010',
                'reference_number'      => 'PO-2026-JP10',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['SQC']->id,
                'origin_id'             => $locations['TYO']->id,
                'destination_id'        => $locations['SIN_AIR']->id,
                'sender_name'           => 'Tokyo Electron Devices Ltd',
                'sender_address'        => 'Haneda Cargo Terminal, Tokyo',
                'receiver_name'         => 'Silicon Systems Asia Pte Ltd',
                'receiver_address'      => 'Changi Business Park, Singapore',
                'transport_mode'        => 'air',
                'cargo_type'            => 'High-Precision Semiconductor Wafers',
                'weight_kg'             => 780.00,
                'volume_cbm'            => 4.2,
                'quantity'              => 60,
                'status'                => Shipment::STATUS_IN_TRANSIT,
                'shipping_date'         => now()->subHours(12),
                'estimated_delivery'    => now()->addHours(18),
                'current_lat'           => 14.5995,
                'current_lng'           => 120.9842,
                'current_location_name' => 'South China Sea Airspace (Transit Flight SQ-631)',
                'events' => [
                    ['status' => 'confirmed',  'title' => 'Airway Bill Issued',                'location' => 'Port of Tokyo Air Cargo',  'days_ago' => 1],
                    ['status' => 'picked_up',  'title' => 'Palletized & Loaded into Boeing 777F', 'location' => 'Tokyo Cargo Hub',         'days_ago' => 0],
                    ['status' => 'in_transit', 'title' => 'Cruising Altitude Over West Pacific',  'location' => 'West Pacific Air Corridor','days_ago' => 0],
                ]
            ],

            // Route 11: Surabaya -> Rotterdam (Confirmed - Sea)
            [
                'tracking_number'       => 'CT-SUB-1111',
                'reference_number'      => 'PO-2026-NL11',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['MAEU']->id,
                'origin_id'             => $locations['SUB']->id,
                'destination_id'        => $locations['RTM']->id,
                'sender_name'           => 'PT Java Coffee Export Nusantara',
                'sender_address'        => 'Perak Timur, Surabaya, East Java',
                'receiver_name'         => 'Rotterdam Roastery & Commodities BV',
                'receiver_address'      => 'Europoort West, Rotterdam, Netherlands',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Specialty Arabica Green Coffee Beans',
                'weight_kg'             => 21600.00,
                'volume_cbm'            => 58.0,
                'quantity'              => 360,
                'status'                => Shipment::STATUS_CONFIRMED,
                'shipping_date'         => now()->addDay(),
                'estimated_delivery'    => now()->addDays(28),
                'current_lat'           => -7.198200,
                'current_lng'           => 112.733900,
                'current_location_name' => 'Tanjung Perak Container Yard (Awaiting Loading)',
                'events' => [
                    ['status' => 'confirmed', 'title' => 'Booking Accepted & Container Sealed', 'location' => 'Port of Tanjung Perak', 'days_ago' => 0],
                ]
            ],

            // Route 12: Shanghai -> Sydney (In Transit - Sea)
            [
                'tracking_number'       => 'CT-SHA-1212',
                'reference_number'      => 'PO-2026-AU12',
                'user_id'               => $customer->id,
                'carrier_id'            => $carriers['CMDU']->id,
                'origin_id'             => $locations['SHA']->id,
                'destination_id'        => $locations['SYD']->id,
                'sender_name'           => 'SunPower Global New Energy Ltd',
                'sender_address'        => 'Yangshan Deepwater Port, Shanghai',
                'receiver_name'         => 'CleanEnergy Australia Wholesale',
                'receiver_address'      => 'Port Botany Terminal, Sydney, Australia',
                'transport_mode'        => 'sea',
                'cargo_type'            => 'Renewable Solar Microinverters & Panels',
                'weight_kg'             => 16400.00,
                'volume_cbm'            => 48.0,
                'quantity'              => 520,
                'status'                => Shipment::STATUS_IN_TRANSIT,
                'shipping_date'         => now()->subDays(4),
                'estimated_delivery'    => now()->addDays(7),
                'current_lat'           => -5.200000,
                'current_lng'           => 145.800000,
                'current_location_name' => 'Bismarck Sea (Southbound toward Sydney)',
                'events' => [
                    ['status' => 'picked_up',  'title' => 'Container Loaded onto CMA CGM Magellan', 'location' => 'Port of Shanghai',        'days_ago' => 4],
                    ['status' => 'in_transit', 'title' => 'Passed Philippine Sea Passage',        'location' => 'Philippine Sea Corridor', 'days_ago' => 2],
                    ['status' => 'in_transit', 'title' => 'Entering Coral Sea Boundary',          'location' => 'Bismarck Sea',             'days_ago' => 0],
                ]
            ]
        ];

        foreach ($shipmentsPlan as $sPlan) {
            $events = $sPlan['events'] ?? [];
            $exception = $sPlan['exception'] ?? null;
            unset($sPlan['events'], $sPlan['exception']);

            $shipment = Shipment::updateOrCreate(
                ['tracking_number' => $sPlan['tracking_number']],
                $sPlan
            );

            // Re-evaluate delay using EtaService logic
            $etaService->evaluateDelay($shipment);
            $shipment->save();

            // Seed items
            ShipmentItem::updateOrCreate(
                ['shipment_id' => $shipment->id, 'item_name' => $shipment->cargo_type],
                [
                    'quantity'       => $shipment->quantity,
                    'weight_kg'      => $shipment->weight_kg,
                    'declared_value' => rand(10000, 75000),
                    'currency'       => 'USD',
                ]
            );

            // Seed Tracking Events
            foreach ($events as $ev) {
                TrackingEvent::updateOrCreate(
                    [
                        'shipment_id' => $shipment->id,
                        'title'       => $ev['title'],
                    ],
                    [
                        'created_by'    => $operator->id,
                        'status'        => $ev['status'],
                        'description'   => "Checkpoint verification logged at {$ev['location']}.",
                        'location_name' => $ev['location'],
                        'country'       => 'Global Network',
                        'latitude'      => $shipment->current_lat,
                        'longitude'     => $shipment->current_lng,
                        'event_time'    => now()->subDays($ev['days_ago'] ?? 0),
                    ]
                );
            }

            // Seed Exception if specified
            if ($exception) {
                ShipmentException::updateOrCreate(
                    [
                        'shipment_id' => $shipment->id,
                        'type'        => $exception['type'],
                    ],
                    [
                        'reported_by' => $operator->id,
                        'severity'    => $exception['severity'],
                        'status'      => $exception['status'],
                        'description' => $exception['description'],
                        'reported_at' => now()->subDay(),
                    ]
                );
            }
        }

        // Seed realistic notifications for Customer & Admin
        Notification::updateOrCreate(
            ['user_id' => $customer->id, 'title' => 'Shipment CT-SIN-3003 Transit Delay'],
            [
                'shipment_id' => Shipment::where('tracking_number', 'CT-SIN-3003')->value('id'),
                'message'     => 'Shipment CT-SIN-3003 has been flagged as delayed (+28h) due to weather conditions in Red Sea.',
                'type'        => 'warning',
                'is_read'     => false,
                'action_url'  => '/shipments/' . Shipment::where('tracking_number', 'CT-SIN-3003')->value('id'),
            ]
        );

        Notification::updateOrCreate(
            ['user_id' => $customer->id, 'title' => 'Shipment CT-SUB-2002 Successfully Delivered'],
            [
                'shipment_id' => Shipment::where('tracking_number', 'CT-SUB-2002')->value('id'),
                'message'     => 'Your shipment CT-SUB-2002 has arrived safely at Port of Tokyo and was signed by consignee.',
                'type'        => 'success',
                'is_read'     => true,
                'action_url'  => '/shipments/' . Shipment::where('tracking_number', 'CT-SUB-2002')->value('id'),
            ]
        );

        Notification::updateOrCreate(
            ['user_id' => $admin->id, 'title' => 'Customs Hold on CT-SHA-4004'],
            [
                'shipment_id' => Shipment::where('tracking_number', 'CT-SHA-4004')->value('id'),
                'message'     => 'Customs inspection hold recorded for shipment CT-SHA-4004 at Tanjung Priok Customs Yard.',
                'type'        => 'danger',
                'is_read'     => false,
                'action_url'  => '/exceptions',
            ]
        );

        $this->command->info('✅ CargoTrace Global demo dataset seeded successfully.');
    }
}
