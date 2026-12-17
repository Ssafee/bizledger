@extends('layouts.app')
@section('title', 'FBR Connection Guide')
@section('breadcrumb')@can('manage-company')<li class="breadcrumb-item"><a href="{{ route('app.fbr.index') }}">FBR Integration</a></li>@endcan @endsection
@section('content')
@php
    $ip = config('fbr.server_ip');
    $steps = [
        ['BizLedger mein tayyari', 'Get BizLedger ready', [
            ['Company Profile mein naam, address, province, NTN aur STRN likhein. Naam aur NTN wahi hon jo FBR mein hain.', 'In Company Profile, enter your name, address, province, NTN and STRN. The name and NTN must match FBR.'],
            ['Settings mein "Registered for federal sales tax on goods" on karein, phir apna tax rate add karein. Rate apne tax adviser se confirm karein.', 'In Settings, turn on "Registered for federal sales tax on goods", then add your tax rate. Confirm the rate with your tax adviser.'],
            ['Agar unregistered buyers par further tax lagta hai to us ka rate bhi Settings mein "Further tax" type se add karein.', 'If further tax applies to your unregistered buyers, add that rate in Settings too, with the type "Further tax".'],
        ]],
        ['IRIS mein Digital Invoicing kholein', 'Open Digital Invoicing in IRIS', [
            ['iris.fbr.gov.pk par apne registration number aur password se login karein.', 'Sign in at iris.fbr.gov.pk with your registration number and password.'],
            ['Dashboard se "Digital Invoicing" kholein, phir "API Integration" chunein.', 'From the dashboard open "Digital Invoicing", then choose "API Integration".'],
            ['"Proceed with PRAL as Licensed Integrator" chun kar Submit karein. PRAL ki service muft hai, doosre integrators fees le sakte hain.', 'Choose "Proceed with PRAL as Licensed Integrator" and submit. PRAL is free of cost. Other integrators may charge a fee.'],
        ]],
        ['Technical details bharein', 'Fill in the technical details', [
            ['Contact person ka naam, mobile aur email likhein.', 'Enter a contact person, mobile number and email.'],
            ['ERP/System Provider: BizLedger. Software Type: Cloud. Version: 1.0.', 'ERP/System Provider: BizLedger. Software Type: Cloud. Version: 1.0.'],
            ['CRM User ID aur password banayein. FBR support ke liye yahi kaam aayega.', 'Create a CRM User ID and password. You will use these for FBR support.'],
            ['Apna Business Nature aur Sector chunein. Inhi se tay hota hai ke kaun se test scenarios karne hain.', 'Choose your Business Nature and Sector. These decide which test scenarios you must complete.'],
        ]],
        ['Server ka IP whitelist karwayein', 'Whitelist the server IP', [
            [$ip ? "IP Address mein yeh likhein: $ip" : 'BizLedger administrator se server ka public IP lein aur IP Address mein likhein.', $ip ? "Enter this IP address: $ip" : 'Ask the BizLedger administrator for the server public IP and enter it as the IP address.'],
            ['Hosting company ka naam aur country bhi administrator se poochh kar likhein, phir Submit karein.', 'Ask the administrator for the hosting company and country too, then submit.'],
            ['PRAL aam tor par 2 working hours mein jawab deta hai. Doosra integrator chuna hai to whitelisting wohi karega.', 'PRAL normally answers within 2 working hours. If you chose another integrator, they handle whitelisting.'],
        ]],
        ['Sandbox token lagayein', 'Add the sandbox token', [
            ['IRIS mein "Sandbox Environment" kholein aur security token copy karein.', 'In IRIS, open "Sandbox Environment" and copy the security token.'],
            ['BizLedger mein FBR Integration page par NTN likhein, Mode "Sandbox" rakhein, token paste karein, connection on karein aur "Save and test" dabayein.', 'In BizLedger, on the FBR Integration page, enter your NTN, keep the mode on "Sandbox", paste the token, turn the connection on and press "Save and test".'],
            ['"Connected" aaye to theek hai. Token refuse ho to token aur IP whitelisting dobara check karein.', 'If you see "Connected", it works. If the token is refused, check the token and the IP whitelisting.'],
        ]],
        ['Test scenarios pass karein', 'Pass the test scenarios', [
            ['IRIS mein dekhein ke aap ko kaun se scenarios mile hain. Har scenario kam az kam ek dafa pass hona zaroori hai.', 'See in IRIS which scenarios you were assigned. Each must pass at least once.'],
            ['FBR Integration page par scenario chunein, IRIS wala sample JSON paste karein aur "Send test" dabayein.', 'On the FBR Integration page, choose the scenario, paste the sample JSON from IRIS and press "Send test".'],
            ['Aam scenarios ke liye apni kisi draft invoice se bhi test bhej sakte hain: invoice kholein aur "Send sandbox test" dabayein.', 'For common scenarios you can also test with one of your own drafts: open the invoice and press "Send sandbox test".'],
        ]],
        ['Production mein jayein', 'Go live', [
            ['Sab scenarios pass hone par IRIS khud Production Token bana deta hai. "Production Environment" se copy karein.', 'When every scenario has passed, IRIS creates the Production Token by itself. Copy it from "Production Environment".'],
            ['BizLedger mein token "Production token" mein paste karein, Mode "Production" karein aur save karein.', 'In BizLedger, paste it into "Production token", change the mode to "Production" and save.'],
            ['Token 5 saal chalta hai. Expire hone par IRIS se naya token le kar yahan badal dein.', 'The token is valid for 5 years. When it expires, get a new one from IRIS and replace it here.'],
        ]],
        ['Rozana ka kaam', 'Daily use', [
            ['Products mein HS code, FBR unit aur sale type likh dein. Invoice mein khud aa jayenge.', 'Add the HS code, FBR unit and sale type to your products. They then fill in on invoices.'],
            ['Customer par Registered ya Unregistered chunein. Registered ke liye NTN ya CNIC lazmi hai.', 'Mark each customer as Registered or Unregistered. Registered customers need an NTN or CNIC.'],
            ['Sales Tax Invoice banayein. Save karte hi FBR ko jayegi, aur FBR number, logo aur QR code print par aa jayenge. Commercial Invoice FBR ko nahi jati.', 'Create a Sales Tax Invoice. It goes to FBR when you save it, and the FBR number, logo and QR code appear on the printout. Commercial Invoices are not sent.'],
        ]],
    ];
    $problems = [
        ['FBR ne invoice reject kar di', 'FBR rejected the invoice', 'Invoice page par wajah likhi hogi. HS code, unit ya customer ki detail theek karein aur "Send to FBR" dabayein. Agar raqam ya tax ghalat hai to invoice cancel kar ke nayi banayein.', 'The reason is on the invoice page. Correct the HS code, unit or customer details and press "Send to FBR". If an amount or the tax is wrong, cancel the invoice and make a new one.'],
        ['Jawab wazeh nahi aaya', 'The answer was unclear', 'Internet toot jaye to pata nahi chalta ke FBR ko invoice mili ya nahi. Pehle IRIS ke Invoice Dashboard mein dekhein. Wahan ho to us ka number BizLedger mein likh dein. Na ho to dobara bhejein.', 'If the connection drops, nobody can tell whether FBR got the invoice. Look in the IRIS Invoice Dashboard first. If it is there, enter its number in BizLedger. If not, send it again.'],
        ['Registered invoice cancel karni hai', 'You need to cancel a registered invoice', 'FBR ke mutabiq is ke liye debit ya credit note chahiye. BizLedger abhi yeh note nahi bhejta. Pehle IRIS mein ya apne tax adviser ke zariye karein, phir BizLedger mein cancel karein.', 'FBR requires a debit or credit note for this. BizLedger does not send those yet. Do it in IRIS or through your tax adviser first, then cancel in BizLedger.'],
        ['3rd Schedule, steel, cement, mobile waghera', '3rd Schedule, steel, cement, mobiles and similar', 'In ka tax alag formula se banta hai jo BizLedger nahi karta. Scenario test JSON se ho jayega, lekin asal invoices IRIS se banayein.', 'Their tax uses formulas BizLedger does not calculate. You can pass the scenario test with JSON, but make the real invoices in IRIS.'],
        ['FBR support', 'FBR support', 'dicrm.pral.com.pk par "DI-Support" se login karein aur New Case banayein.', 'Sign in at dicrm.pral.com.pk with "DI-Support" and create a New Case.'],
    ];
@endphp
<ul class="nav nav-pills mb-4" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#g-ur" type="button" role="tab">Roman Urdu</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#g-en" type="button" role="tab">English</button></li>
</ul>
<div class="tab-content p-0 bg-transparent shadow-none">
@foreach (['ur' => 0, 'en' => 1] as $lang => $n)
    <div class="tab-pane fade {{ $n === 0 ? 'show active' : '' }}" id="g-{{ $lang }}" role="tabpanel" @if ($lang === 'ur') lang="ur-Latn" @endif>
        <div class="card mb-6"><div class="card-body">
            <ol class="guide-steps mb-0">@foreach ($steps as $step)<li><h5 class="mb-2">{{ $step[$n] }}</h5><ul>@foreach ($step[2] as $line)<li class="mb-1">{{ $line[$n] }}</li>@endforeach</ul></li>@endforeach</ol>
        </div></div>
        <div class="card"><div class="card-body"><h5>{{ $n ? 'Common problems' : 'Aam masail' }}</h5>
            <dl class="mb-0">@foreach ($problems as $p)<dt>{{ $p[$n] }}</dt><dd class="mb-4">{{ $p[$n + 2] }}</dd>@endforeach</dl>
            <small class="text-body-secondary">{{ $n ? 'Based on the PRAL Digital Invoicing User Manual 1.5 and API specification 1.12. IRIS screens may change.' : 'Yeh guide PRAL ke Digital Invoicing User Manual 1.5 aur API specification 1.12 par mabni hai. IRIS ki screens badal sakti hain.' }}
                <a href="https://www.fbr.gov.pk/di-technical-assistance/173967/173970" target="_blank" rel="noopener">fbr.gov.pk</a></small>
        </div></div>
    </div>
@endforeach
</div>
@endsection
