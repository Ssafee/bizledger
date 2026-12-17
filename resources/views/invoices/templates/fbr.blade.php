@if ($fbr)
<table class="fbr"><tr>
    <td style="width:1.15in"><img src="{{ $fbr['qr'] }}" alt="FBR QR code" style="width:1in;height:1in"></td>
    <td style="width:1in"><img src="{{ $fbr['logo'] }}" alt="FBR Digital Invoicing System" style="width:.8in"></td>
    <td><div class="label">FBR invoice number</div><div class="b">{{ $fbr['number'] }}</div></td>
</tr></table>
@endif
