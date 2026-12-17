<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice Lunas {{ $displayNo }}</title>
</head>
<body style="margin:0;padding:24px 12px;background-color:#111111;font-family:'Montserrat',Arial,Helvetica,sans-serif;color:#ffffff;">
@php
    $sub    = (float) $invoice->subtotal;
    $ppnPct = (float) $invoice->ppn;
    $pphPct = (float) $invoice->pph;
    $ppnVal = round($sub * ($ppnPct / 100));
    $pphVal = round($sub * ($pphPct / 100));
    $dpPct  = ($invoice->dp1_pct > 0 && $invoice->dp1_pct <= 100) ? (int) $invoice->dp1_pct : 50;
    $dp1Val = round((float) $invoice->total * ($dpPct / 100));
    $dp2Val = (float) $invoice->total - $dp1Val;
    $payTypeLabel = $invoice->pay_type === 'DP' ? "2x (DP {$dpPct}%)" : ($invoice->pay_type === 'Lunas' ? 'Lunas (Full Payment)' : ($invoice->pay_type ?: 'Lunas'));
    $paidAtStr = $invoice->paid_at ? date('d M Y, H:i', strtotime((string) $invoice->paid_at)) . ' WIB' : date('d M Y, H:i') . ' WIB';
    $methodLabel = strtoupper(str_replace('_', ' ', (string) ($invoice->payment_method ?: 'Pembayaran Instan')));
@endphp

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:680px;margin:0 auto;">
    <tr>
        <td style="padding-bottom:14px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#0b1f13;border:1px solid #166534;border-radius:10px;">
                <tr>
                    <td style="padding:14px 18px;font-size:13px;line-height:1.5;color:#dcfce7;">
                        <strong style="color:#4ade80;font-size:14px;">Pembayaran Berhasil Diterima</strong><br>
                        Terima kasih, pembayaran untuk invoice <strong>{{ $displayNo }}</strong> telah kami terima pada <strong>{{ $paidAtStr }}</strong> ({{ $methodLabel }}). Status invoice Anda kini <strong>LUNAS</strong>.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="background-color:#000000;border:1px solid #222222;border-radius:12px;padding:32px 30px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:14px;">
                <tr>
                    <td align="left" valign="middle">
                        <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital" style="height:30px;width:auto;display:block;border:0;">
                    </td>
                    <td align="right" valign="middle" style="font-size:13px;font-weight:700;color:#ffffff;">
                        {{ $displayNo }}
                    </td>
                </tr>
            </table>

            <div style="font-size:34px;font-weight:800;color:#ffffff;letter-spacing:-1.5px;line-height:1;margin-bottom:10px;">INVOICE</div>
            <div style="display:inline-block;padding:4px 12px;border-radius:20px;background-color:#0f2e1a;border:1px solid #166534;color:#4ade80;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;margin-bottom:22px;">
                LUNAS
            </div>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:22px;">
                <tr>
                    <td width="35%" valign="top" style="padding-right:10px;">
                        <div style="font-size:10px;color:#666666;text-transform:uppercase;letter-spacing:1px;font-weight:700;margin-bottom:4px;">FROM</div>
                        <div style="font-size:13px;font-weight:700;color:#ffffff;margin-bottom:4px;">HVM Digital</div>
                        @if($invoice->hvm_npwp)
                            <div style="font-size:11px;color:#888888;margin-bottom:2px;">NPWP: {{ $invoice->hvm_npwp }}</div>
                        @endif
                        <div style="font-size:11px;color:#888888;line-height:1.45;">
                            {{ $invoice->email ?: 'bisnis@hvmdigital.id' }}<br>
                            {{ $invoice->contact ?: '0851-6261-2373' }}
                        </div>
                    </td>
                    <td width="35%" valign="top" style="padding-right:10px;">
                        <div style="font-size:10px;color:#666666;text-transform:uppercase;letter-spacing:1px;font-weight:700;margin-bottom:4px;">BILL TO</div>
                        <div style="font-size:13px;font-weight:700;color:#ffffff;margin-bottom:4px;">{{ $invoice->client_name }}</div>
                        @if($invoice->npwp)
                            <div style="font-size:11px;color:#888888;">NPWP: {{ $invoice->npwp }}</div>
                        @endif
                    </td>
                    <td width="30%" valign="top" align="right">
                        <div style="font-size:10px;color:#666666;text-transform:uppercase;letter-spacing:1px;font-weight:700;margin-bottom:4px;">ISSUED</div>
                        <div style="font-size:13px;font-weight:700;color:#ffffff;margin-bottom:10px;">{{ $invoice->inv_date ? date('d M Y', strtotime($invoice->inv_date)) : '-' }}</div>
                        <div style="font-size:10px;color:#666666;text-transform:uppercase;letter-spacing:1px;font-weight:700;margin-bottom:4px;">PAID AT</div>
                        <div style="font-size:12px;font-weight:700;color:#4ade80;">{{ $paidAtStr }}</div>
                    </td>
                </tr>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;margin-bottom:18px;">
                <thead>
                    <tr>
                        <th align="left" style="padding:8px 0;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#666666;border-bottom:1px solid #222222;">DESCRIPTION</th>
                        <th align="right" style="padding:8px 0;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#666666;border-bottom:1px solid #222222;">QTY</th>
                        <th align="right" style="padding:8px 0;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#666666;border-bottom:1px solid #222222;">RATE</th>
                        <th align="right" style="padding:8px 0;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#666666;border-bottom:1px solid #222222;">AMOUNT</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($items as $it)
                    @php
                        $q = (float) ($it['qty'] ?? 1);
                        $p = (float) ($it['price'] ?? 0);
                        $name = $it['desc'] ?? ($it['name'] ?? ($invoice->service_label ?: 'Layanan Digital'));
                        $subs = $it['subs'] ?? '';
                    @endphp
                    <tr>
                        <td valign="top" style="padding:10px 8px 10px 0;font-size:12px;color:#ffffff;border-bottom:1px solid #1a1a1a;">
                            <strong>{{ $name }}</strong>
                            @if($subs)
                                <div style="font-size:11px;color:#777777;margin-top:4px;line-height:1.45;">{!! nl2br(e($subs)) !!}</div>
                            @endif
                        </td>
                        <td align="right" valign="top" style="padding:10px 0;font-size:12px;color:#cccccc;border-bottom:1px solid #1a1a1a;">{{ $q }}</td>
                        <td align="right" valign="top" style="padding:10px 0;font-size:12px;color:#cccccc;border-bottom:1px solid #1a1a1a;">Rp {{ number_format($p, 0, ',', '.') }}</td>
                        <td align="right" valign="top" style="padding:10px 0;font-size:12px;color:#ffffff;font-weight:700;border-bottom:1px solid #1a1a1a;">Rp {{ number_format($q * $p, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td valign="top" style="padding:10px 0;font-size:12px;color:#ffffff;border-bottom:1px solid #1a1a1a;">{{ $invoice->service_label ?: 'Layanan Digital' }}</td>
                        <td align="right" valign="top" style="padding:10px 0;font-size:12px;color:#cccccc;border-bottom:1px solid #1a1a1a;">1</td>
                        <td align="right" valign="top" style="padding:10px 0;font-size:12px;color:#cccccc;border-bottom:1px solid #1a1a1a;">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                        <td align="right" valign="top" style="padding:10px 0;font-size:12px;color:#ffffff;font-weight:700;border-bottom:1px solid #1a1a1a;">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:22px;">
                <tr>
                    <td align="right">
                        <table role="presentation" width="260" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="font-size:12px;color:#888888;padding:3px 0;">Subtotal</td>
                                <td align="right" style="font-size:12px;color:#888888;padding:3px 0;">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                            </tr>
                            @if($ppnPct > 0)
                                <tr>
                                    <td style="font-size:12px;color:#888888;padding:3px 0;">PPN ({{ $ppnPct }}%)</td>
                                    <td align="right" style="font-size:12px;color:#888888;padding:3px 0;">{{ $invoice->ppn_bearer === 'client' ? '+' : '-' }} Rp {{ number_format($ppnVal, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            @if($pphPct > 0)
                                <tr>
                                    <td style="font-size:12px;color:#888888;padding:3px 0;">PPh ({{ $pphPct }}%)</td>
                                    <td align="right" style="font-size:12px;color:#888888;padding:3px 0;">{{ $invoice->pph_bearer === 'client' ? '+' : '-' }} Rp {{ number_format($pphVal, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="2" style="border-top:1px solid #333333;padding-top:8px;"></td>
                            </tr>
                            <tr>
                                <td style="font-size:16px;font-weight:800;color:#ffffff;">Total</td>
                                <td align="right" style="font-size:16px;font-weight:800;color:#4ade80;">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</td>
                            </tr>
                            @if($invoice->pay_type === 'DP')
                                <tr>
                                    <td style="font-size:11px;color:#999999;padding-top:6px;">DP 1 ({{ $dpPct }}%)</td>
                                    <td align="right" style="font-size:11px;color:#999999;padding-top:6px;">Rp {{ number_format($dp1Val, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size:11px;color:#999999;padding-top:2px;">Pelunasan ({{ 100 - $dpPct }}%)</td>
                                    <td align="right" style="font-size:11px;color:#999999;padding-top:2px;">Rp {{ number_format($dp2Val, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                        </table>
                    </td>
                </tr>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid #222222;padding-top:16px;">
                <tr>
                    <td valign="top" width="60%">
                        <div style="font-size:10px;text-transform:uppercase;letter-spacing:1px;color:#666666;font-weight:700;margin-bottom:6px;">PAYMENT DETAILS</div>
                        <div style="font-size:11px;color:#888888;line-height:1.5;">
                            Jenis Pembayaran: <strong style="color:#ffffff;">{{ $payTypeLabel }}</strong><br>
                            Metode: <strong style="color:#4ade80;">{{ $methodLabel }}</strong><br>
                            Bank: {{ $invoice->bank ?: '-' }}<br>
                            Account: {{ $invoice->rekening ?: '-' }}<br>
                            A/N: {{ $invoice->atas_nama ?: '-' }}
                        </div>
                        @if($invoice->note)
                            <div style="font-size:11px;color:#777777;margin-top:10px;">Note: {{ $invoice->note }}</div>
                        @endif
                    </td>
                    <td valign="bottom" align="right" width="40%">
                        <div style="font-size:11px;color:#ffffff;font-weight:700;">{{ $invoice->sig_name ?: 'HIVIA' }} <span style="color:#888888;font-weight:400;">| {{ $invoice->sig_role ?: 'Public Relations' }}</span></div>
                        <div style="font-size:10px;color:#888888;margin-top:2px;">{{ $invoice->contact ?: '0851-6261-2373' }} | {{ $invoice->email ?: 'bisnis@hvmdigital.id' }}</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
