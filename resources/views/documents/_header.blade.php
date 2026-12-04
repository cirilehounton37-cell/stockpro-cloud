<table style="width:100%; border-bottom:2px solid #101d35; padding-bottom:10px; margin-bottom:16px;">
    <tr>
        <td style="vertical-align:top; width:60%;">
            @if (!empty($company['logo_data_uri']))
                <img src="{{ $company['logo_data_uri'] }}" alt="Logo" style="max-height:48px; margin-bottom:6px;"><br>
            @endif
            <div style="font-size:17px; font-weight:bold; color:#101d35;">{{ $company['name'] }}</div>
            @if (!empty($company['address']))<div style="color:#475569; font-size:10px;">{{ $company['address'] }}</div>@endif
            @if (!empty($company['phone']) || !empty($company['email']))
                <div style="color:#475569; font-size:10px;">
                    @if (!empty($company['phone']))Tél : {{ $company['phone'] }}@endif
                    @if (!empty($company['phone']) && !empty($company['email'])) • @endif
                    @if (!empty($company['email'])){{ $company['email'] }}@endif
                </div>
            @endif
        </td>
        <td style="vertical-align:top; text-align:right; width:40%;">
            <div style="display:inline-block; background:#101d35; color:#fff; padding:5px 12px; font-weight:bold; font-size:12px; border-radius:4px;">
                {{ $docTitle }}
            </div>
            @if (!empty($docRef))
                <div style="margin-top:6px; font-weight:bold; font-size:12px; color:#101d35;">{{ $docRef }}</div>
            @endif
            @if (!empty($docDate))
                <div style="font-size:10px; color:#64748b;">Date : {{ $docDate }}</div>
            @endif
        </td>
    </tr>
</table>
