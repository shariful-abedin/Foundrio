{{-- Label/value rows of a submission; labels stack above their values on narrow screens. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 26px;background-color:#f5f3ef;border-left:3px solid #b8996a;">
    @foreach ($details as $label => $value)
        @php($divider = $loop->last ? '' : 'border-bottom:1px solid #e9e5de;')
        <tr>
            <td class="detail-label" width="36%" style="width:36%;padding:14px 12px 13px 20px;{{ $divider }}vertical-align:top;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:11px;font-weight:600;line-height:1.6;letter-spacing:0.14em;text-transform:uppercase;color:#7a5f37;">{{ $label }}</td>
            <td class="detail-value" style="padding:12px 20px 12px 0;{{ $divider }}vertical-align:top;font-family:Inter, Segoe UI, Helvetica, Arial, sans-serif;font-size:15px;line-height:1.6;color:#0c0d0e;word-break:break-word;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
