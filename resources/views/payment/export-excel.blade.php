<html>
<head><meta charset="utf-8"></head>
<body>
<table border="1" style="border-collapse:collapse; font-family:Arial, sans-serif; font-size:12px;">
@if(!empty($rows))
    <tr>
        @foreach($cols as $c)
            <th style="background-color:#1a1a1a; color:#ffffff; font-weight:bold; padding:10px; text-transform:uppercase; text-align:left; border:1px solid #dddddd;">{{ $c }}</th>
        @endforeach
    </tr>
    @foreach($rows as $r)
        <tr>
            @foreach($r as $k => $v)
                @if($k === 'Nominal')
                    <td style="padding:8px; text-align:right; border:1px solid #dddddd;">{{ number_format((float)$v, 0, ',', '.') }}</td>
                @elseif($k === 'Date')
                    <td style="padding:8px; text-align:center; border:1px solid #dddddd;">{{ $v ? date('d/m/Y', strtotime($v)) : '-' }}</td>
                @else
                    <td style="padding:8px; border:1px solid #dddddd;">{{ (string)$v }}</td>
                @endif
            @endforeach
        </tr>
    @endforeach
    <tr>
        <td colspan="{{ max(1, count($cols) - 1) }}" style="padding:10px; text-align:right; font-weight:bold; background-color:#f5f5f5; border:1px solid #dddddd;">TOTAL</td>
        <td style="padding:10px; text-align:right; font-weight:bold; background-color:#f5f5f5; border:1px solid #dddddd;">{{ number_format($totalSum, 0, ',', '.') }}</td>
    </tr>
@endif
</table>
</body>
</html>
