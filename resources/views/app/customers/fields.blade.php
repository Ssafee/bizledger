@php($customer ??= new \App\Models\Customer)
<div class="row">
    <div class="col-md-6"><x-field name="name" :id="($prefix ?? '').'name'" label="Customer or business name" :value="$customer->name" required /></div>
    <div class="col-md-6"><x-field name="contact_person" :id="($prefix ?? '').'contact_person'" label="Contact person" :value="$customer->contact_person" /></div>
    <div class="col-md-6"><x-field name="phone" :id="($prefix ?? '').'phone'" label="Phone or mobile" :value="$customer->phone" /></div>
    <div class="col-md-6"><x-field name="email" :id="($prefix ?? '').'email'" type="email" label="Email" :value="$customer->email" /></div>
    <div class="col-12"><x-field name="billing_address" :id="($prefix ?? '').'billing_address'" label="Billing address" :value="$customer->billing_address" /></div>
    <div class="col-md-6"><x-field name="city" :id="($prefix ?? '').'city'" label="City" :value="$customer->city" /></div>
    <div class="col-md-6"><x-field name="province" :id="($prefix ?? '').'province'" label="Province" :value="$customer->province" :options="array_combine(\App\Models\Company::PROVINCES, \App\Models\Company::PROVINCES)" placeholder="Not set" /></div>
    <div class="col-md-6"><x-field name="ntn" :id="($prefix ?? '').'ntn'" label="NTN" :value="$customer->ntn" /></div>
    <div class="col-md-6"><x-field name="strn" :id="($prefix ?? '').'strn'" label="STRN" :value="$customer->strn" /></div>
    @if ($company->fbr_allowed)
        <div class="col-md-6"><x-field name="fbr_registration_type" :id="($prefix ?? '').'fbr_registration_type'" label="Sales tax status" :value="$customer->fbr_registration_type" :options="['Registered' => 'Registered', 'Unregistered' => 'Unregistered']" placeholder="Not set" hint="Needed to send invoices to FBR." /></div>
        <div class="col-md-6"><x-field name="cnic" :id="($prefix ?? '').'cnic'" label="CNIC" :value="$customer->cnic" hint="If there is no NTN." /></div>
    @endif
</div>
