<?php

/*
| FBR / PRAL Digital Invoicing. Addresses and sale types are from the PRAL
| "Technical Specification for DI API", version 1.12 (24 July 2025).
*/
return [
    'base_url' => env('FBR_BASE_URL', 'https://gw.fbr.gov.pk'),

    // This server's public IP. Companies enter it in IRIS for whitelisting.
    'server_ip' => env('FBR_SERVER_IP'),

    'timeout' => 30,

    // Sale types whose tax is simply rate x value. Others (3rd Schedule, steel,
    // cement and so on) use different formulas that BizLedger does not calculate.
    'sale_types' => [
        'Goods at standard rate (default)',
        'Goods at Reduced Rate',
        'Goods at zero-rate',
        'Exempt Goods',
        'Services',
    ],

    // Section 9 of the specification: scenario => [description, sale type].
    'scenarios' => [
        'SN001' => ['Goods at standard rate to registered buyers', 'Goods at Standard Rate (default)'],
        'SN002' => ['Goods at standard rate to unregistered buyers', 'Goods at Standard Rate (default)'],
        'SN003' => ['Sale of steel (melted and re-rolled)', 'Steel Melting and re-rolling'],
        'SN004' => ['Sale by ship breakers', 'Ship breaking'],
        'SN005' => ['Reduced rate sale', 'Goods at Reduced Rate'],
        'SN006' => ['Exempt goods sale', 'Exempt Goods'],
        'SN007' => ['Zero rated sale', 'Goods at zero-rate'],
        'SN008' => ['Sale of 3rd Schedule goods', '3rd Schedule Goods'],
        'SN009' => ['Cotton spinners purchase from cotton ginners', 'Cotton Ginners'],
        'SN010' => ['Telecom services', 'Telecommunication services'],
        'SN011' => ['Toll manufacturing sale by steel sector', 'Toll Manufacturing'],
        'SN012' => ['Sale of petroleum products', 'Petroleum Products'],
        'SN013' => ['Electricity supply to retailers', 'Electricity Supply to Retailers'],
        'SN014' => ['Sale of gas to CNG stations', 'Gas to CNG stations'],
        'SN015' => ['Sale of mobile phones', 'Mobile Phones'],
        'SN016' => ['Processing or conversion of goods', 'Processing/ Conversion of Goods'],
        'SN017' => ['Goods where FED is charged in ST mode', 'Goods (FED in ST Mode)'],
        'SN018' => ['Services where FED is charged in ST mode', 'Services (FED in ST Mode)'],
        'SN019' => ['Services rendered or provided', 'Services'],
        'SN020' => ['Sale of electric vehicles', 'Electric Vehicle'],
        'SN021' => ['Sale of cement or concrete block', 'Cement /Concrete Block'],
        'SN022' => ['Sale of potassium chlorate', 'Potassium Chlorate'],
        'SN023' => ['Sale of CNG', 'CNG Sales'],
        'SN024' => ['Goods listed in SRO 297(1)/2023', 'Goods as per SRO.297(|)/2023'],
        'SN025' => ['Drugs at fixed rate, serial 81 of Eighth Schedule Table 1', 'Non-Adjustable Supplies'],
        'SN026' => ['Retailer to end consumer, standard rate', 'Goods at Standard Rate (default)'],
        'SN027' => ['Retailer to end consumer, 3rd Schedule', '3rd Schedule Goods'],
        'SN028' => ['Retailer to end consumer, reduced rate', 'Goods at Reduced Rate'],
    ],
];
