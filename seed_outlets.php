<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Outlet;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

$outlets = [
    [
        'store_code' => 'UDA001',
        'store_name' => 'Davahome Udaipur',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Active',
        'address_line_1' => 'Shop No. 12, Shreeji Complex, Mangal Marg',
        'address_line_2' => 'Near Central Bus Stand',
        'city' => 'Udaipur',
        'state' => 'Rajasthan',
        'pincode' => '313001',
        'mobile' => '+91 90790 12345',
        'landline' => '0294-XXXXXX',
        'email' => 'udaipur@davahome.com',
        'gstin' => '08AAAAA0000A1Z5',
        'state_of_supply' => 'Rajasthan',
        'fssai_no' => '2222333000456',
        'drug_license_20' => 'RAJ/20/123456',
        'drug_license_21' => 'RAJ/21/123456',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'udaipurpharma',
    ],
    [
        'store_code' => 'JPR002',
        'store_name' => 'Davahome Jaipur',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Active',
        'address_line_1' => 'Plot 45, MI Road, Opp Raj Mandir',
        'address_line_2' => 'C-Scheme',
        'city' => 'Jaipur',
        'state' => 'Rajasthan',
        'pincode' => '302001',
        'mobile' => '+91 90790 12346',
        'landline' => '0141-XXXXXX',
        'email' => 'jaipur@davahome.com',
        'gstin' => '08BBBBB0000B2Z6',
        'state_of_supply' => 'Rajasthan',
        'fssai_no' => '2222333000457',
        'drug_license_20' => 'RAJ/20/654321',
        'drug_license_21' => 'RAJ/21/654321',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'jaipurpharma',
    ],
    [
        'store_code' => 'AMD003',
        'store_name' => 'Davahome Ahmedabad',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Active',
        'address_line_1' => 'G-4, CG Road Plaza, Navrangpura',
        'address_line_2' => 'Near Law Garden',
        'city' => 'Ahmedabad',
        'state' => 'Gujarat',
        'pincode' => '380009',
        'mobile' => '+91 90790 12347',
        'landline' => '079-XXXXXX',
        'email' => 'ahmedabad@davahome.com',
        'gstin' => '24CCCCC0000C1Z7',
        'state_of_supply' => 'Gujarat',
        'fssai_no' => '2222333000458',
        'drug_license_20' => 'GUJ/20/987654',
        'drug_license_21' => 'GUJ/21/987654',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'ahmedabadpharma',
    ],
    [
        'store_code' => 'KOT004',
        'store_name' => 'Davahome Kota',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Active',
        'address_line_1' => 'Shop 12, Talwandi Main Market',
        'address_line_2' => 'Near City Mall',
        'city' => 'Kota',
        'state' => 'Rajasthan',
        'pincode' => '324005',
        'mobile' => '+91 90790 12348',
        'landline' => '0744-XXXXXX',
        'email' => 'kota@davahome.com',
        'gstin' => '08DDDDD0000D2Z8',
        'state_of_supply' => 'Rajasthan',
        'fssai_no' => '2222333000459',
        'drug_license_20' => 'RAJ/20/112233',
        'drug_license_21' => 'RAJ/21/112233',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'kotapharma',
    ],
    [
        'store_code' => 'BHI005',
        'store_name' => 'Davahome Bhiwadi',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Active',
        'address_line_1' => 'Shop 8, Alwar Bypass Road',
        'address_line_2' => 'Industrial Area Phase 1',
        'city' => 'Bhiwadi',
        'state' => 'Rajasthan',
        'pincode' => '301019',
        'mobile' => '+91 90790 12349',
        'landline' => '01493-XXXXXX',
        'email' => 'bhiwadi@davahome.com',
        'gstin' => '08EEEEE0000E2Z9',
        'state_of_supply' => 'Rajasthan',
        'fssai_no' => '2222333000460',
        'drug_license_20' => 'RAJ/20/445566',
        'drug_license_21' => 'RAJ/21/445566',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'bhiwadipharma',
    ],
    [
        'store_code' => 'JOD006',
        'store_name' => 'Davahome Jodhpur',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Inactive',
        'address_line_1' => 'Shop 18, Sardarpura B Road',
        'address_line_2' => 'Near Railway Station',
        'city' => 'Jodhpur',
        'state' => 'Rajasthan',
        'pincode' => '342001',
        'mobile' => '+91 90790 12350',
        'landline' => '0291-XXXXXX',
        'email' => 'jodhpur@davahome.com',
        'gstin' => '08FFFFF0000F2Z0',
        'state_of_supply' => 'Rajasthan',
        'fssai_no' => '2222333000461',
        'drug_license_20' => 'RAJ/20/778899',
        'drug_license_21' => 'RAJ/21/778899',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'jodhpurpharma',
    ],
    [
        'store_code' => 'BNS007',
        'store_name' => 'Davahome Banswara',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Active',
        'address_line_1' => 'Shop 5, Custom Road',
        'address_line_2' => 'Main Market',
        'city' => 'Banswara',
        'state' => 'Rajasthan',
        'pincode' => '327001',
        'mobile' => '+91 90790 12351',
        'landline' => '02962-XXXXXX',
        'email' => 'banswara@davahome.com',
        'gstin' => '08GGGGG0000G1Z3',
        'state_of_supply' => 'Rajasthan',
        'fssai_no' => '2222333000462',
        'drug_license_20' => 'RAJ/20/334455',
        'drug_license_21' => 'RAJ/21/334455',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'banswarapharma',
    ],
    [
        'store_code' => 'MRT008',
        'store_name' => 'Davahome Marwar',
        'store_type' => 'Retail Pharmacy',
        'status' => 'Active',
        'address_line_1' => 'Shop 10, Station Road',
        'address_line_2' => 'Marwar Junction',
        'city' => 'Pali',
        'state' => 'Rajasthan',
        'pincode' => '306101',
        'mobile' => '+91 90790 12352',
        'landline' => '02935-XXXXXX',
        'email' => 'marwar@davahome.com',
        'gstin' => '08HHHHH0000H1Z4',
        'state_of_supply' => 'Rajasthan',
        'fssai_no' => '2222333000463',
        'drug_license_20' => 'RAJ/20/667788',
        'drug_license_21' => 'RAJ/21/667788',
        'drug_license_20_valid_until' => '31 Dec 2027',
        'drug_license_21_valid_until' => '31 Dec 2027',
        'username' => 'marwarpharma',
    ],
];

foreach ($outlets as $data) {
    $uname = $data['username'];
    unset($data['username']);

    $outlet = Outlet::updateOrCreate(['store_code' => $data['store_code']], $data);

    // Create or update Pharmacist Login credentials for this outlet
    User::updateOrCreate(
        ['username' => $uname],
        [
            'name' => $data['store_name'] . ' Pharmacist',
            'email' => $data['email'],
            'password' => Hash::make('password123'),
            'role' => 'pharmacist',
            'phone' => $data['mobile'],
            'status' => strtolower($data['status']),
            'outlet_id' => $outlet->id,
        ]
    );

    // Seed 2 Staff members for each outlet
    Staff::updateOrCreate(
        ['outlet_id' => $outlet->id, 'employee_id' => $outlet->store_code . '-EMP01'],
        [
            'name' => 'Rahul Sharma (' . $outlet->city . ')',
            'phone' => $data['mobile'],
            'email' => 'rahul.' . strtolower($outlet->store_code) . '@davahome.com',
            'date_of_joining' => '2026-08-01',
            'role' => 'Pharmacist',
            'status' => 'ACTIVE',
        ]
    );

    Staff::updateOrCreate(
        ['outlet_id' => $outlet->id, 'employee_id' => $outlet->store_code . '-EMP02'],
        [
            'name' => 'Vikas Verma (' . $outlet->city . ')',
            'phone' => '+91 98290 ' . rand(10000, 99999),
            'email' => 'vikas.' . strtolower($outlet->store_code) . '@davahome.com',
            'date_of_joining' => '2026-08-15',
            'role' => 'Assistant',
            'status' => 'ACTIVE',
        ]
    );
}

echo "Successfully seeded " . count($outlets) . " outlets and associated Pharmacist accounts & staff records!\n";
