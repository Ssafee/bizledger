<hr><h6>FBR details</h6>
<div class="row">
    <div class="col-md-4"><x-field name="hs_code" label="HS code" :value="$product->hs_code" placeholder="6302.2100" data-hs-code hint="8 digits with a dot" /></div>
    <div class="col-md-4"><x-field name="fbr_uom" label="FBR unit" :value="$product->fbr_uom" list="fbrUnits" hint="Suggestions appear after the HS code" /></div>
    <div class="col-md-4"><x-field name="fbr_sale_type" label="Sale type" :value="$product->fbr_sale_type" :options="array_combine(config('fbr.sale_types'), config('fbr.sale_types'))" /></div>
    <div class="col-md-4"><x-field name="fbr_sro_schedule" label="SRO or schedule no." :value="$product->fbr_sro_schedule" hint="For reduced, zero-rated or exempt goods" /></div>
    <div class="col-md-4"><x-field name="fbr_sro_item" label="SRO item serial no." :value="$product->fbr_sro_item" /></div>
</div>
<datalist id="fbrUnits" data-url="{{ route('app.fbr.units') }}"></datalist>
