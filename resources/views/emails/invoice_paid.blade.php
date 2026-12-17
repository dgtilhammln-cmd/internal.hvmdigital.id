<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pembayaran Berhasil - {{ $displayNo }}</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body style="margin:0;padding:36px 14px;background-color:#f4f6f9;font-family:'Plus Jakarta Sans','Montserrat',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#111827;-webkit-font-smoothing:antialiased;">
@php
    $paidAtStr = $invoice->paid_at ? date('d M Y, H:i', strtotime((string) $invoice->paid_at)) . ' WIB' : date('d M Y, H:i') . ' WIB';
    $methodLabel = strtoupper(str_replace('_', ' ', (string) ($invoice->payment_method ?: 'Pembayaran Instan')));
    $waConfirm = 'https://wa.me/6285179982373?text=' . rawurlencode("Halo HVM Digital, saya ingin konfirmasi / diskusi terkait Invoice {$displayNo} ({$invoice->client_name}).");
    $logoUrl = 'https://internal.hvmdigital.id/uploads/logohvm.png';
@endphp

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:480px;margin:0 auto;">
    <tr>
        <td style="background-color:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #eceff4;box-shadow:0 10px 30px rgba(15,23,42,0.05);">
            {{-- TOP AURORA HERO BANNER --}}
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#05070a;background-image:linear-gradient(156deg,#040608 38%,#0b2117 58%,#22632c 74%,#a3e635 88%,#f7fee7 96%,#ffffff 100%);">
                <tr>
                    <td align="center" style="padding:56px 28px 54px;">
                        <img src="{{ $logoUrl }}" alt="HVM Digital" style="height:36px;width:auto;display:block;margin:0 auto;border:0;">
                    </td>
                </tr>
            </table>

            {{-- LOWER CLEAN WHITE CARD --}}
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#ffffff;">
                <tr>
                    <td align="center" style="padding:36px 36px 34px;">
                        <h1 style="margin:0 0 12px;font-size:19px;font-weight:600;color:#111827;letter-spacing:-0.3px;line-height:1.3;">
                            Pembayaran Berhasil &#127881;
                        </h1>
                        <p style="margin:0 0 26px;font-size:13.5px;font-weight:400;line-height:1.65;color:#64748b;max-width:360px;">
                            Terima kasih {{ $invoice->client_name }}, pembayaran invoice {{ $displayNo }} sebesar Rp {{ number_format((float) $invoice->total, 0, ',', '.') }} ({{ $methodLabel }}) pada {{ $paidAtStr }} telah diterima. Invoice resmi berstatus Lunas terlampir pada email ini.
                        </p>

                        {{-- SINGLE FULL-WIDTH CTA BUTTON --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $waConfirm }}" target="_blank" rel="noopener"
                                       style="display:block;width:100%;box-sizing:border-box;background-color:#111318;color:#ffffff;text-decoration:none;font-size:13.5px;font-weight:600;padding:13px 20px;border-radius:9px;text-align:center;">
                                        Hubungi Tim HVM Digital
                                    </a>
                                </td>
                            </tr>
                        </table>

                        {{-- DASHED DIVIDER --}}
                        <div style="border-top:1px dashed #e5e7eb;margin:0 0 22px;"></div>

                        <p style="margin:0 0 16px;font-size:12.5px;font-weight:400;line-height:1.55;color:#64748b;">
                            Butuh bantuan? Hubungi <a href="mailto:bisnis@hvmdigital.id" style="color:#111827;font-weight:500;text-decoration:none;">bisnis@hvmdigital.id</a> atau balas email ini.
                        </p>

                <div style="font-size:12px;font-weight:400;color:#64748b;line-height:1.5;">
                    <a href="https://hvmdigital.id" target="_blank" rel="noopener"
                        style="color:#64748b;text-decoration:underline;">hvmdigital.id</a>
                    <span style="color:#94a3b8;">| Digital &amp; IT Solution Pengusaha Indonesia</span>
                </div>
            </td>
        </tr>
    </table>
    </td>
    </tr>
    </table>
</body>
</html>