<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pembayaran Berhasil - {{ $displayNo }}</title>
</head>
<body style="margin:0;padding:32px 14px;background-color:#f3f5f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Montserrat',Arial,sans-serif;color:#111827;-webkit-font-smoothing:antialiased;">
@php
    $paidAtStr = $invoice->paid_at ? date('d M Y, H:i', strtotime((string) $invoice->paid_at)) . ' WIB' : date('d M Y, H:i') . ' WIB';
    $methodLabel = strtoupper(str_replace('_', ' ', (string) ($invoice->payment_method ?: 'Pembayaran Instan')));
    $waConfirm = 'https://wa.me/6285179982373?text=' . rawurlencode("Halo HVM Digital, saya ingin konfirmasi / diskusi terkait Invoice {$displayNo} ({$invoice->client_name}).");
    $logoFile = public_path('uploads/logohvm.png');
@endphp

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px;margin:0 auto;">
    <tr>
        <td style="background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;box-shadow:0 12px 32px rgba(15,23,42,0.06);">
            {{-- TOP DARK HERO BANNER (Saaspocket-inspired with HVM Dark + Neon Lime Glow) --}}
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#07090d;background-image:linear-gradient(180deg,#050608 0%,#0b1310 68%,#193312 92%,#b8f83b 100%);">
                <tr>
                    <td align="center" style="padding:40px 28px 34px;">
                        @if(isset($message) && file_exists($logoFile))
                            <img src="{{ $message->embed($logoFile) }}" alt="HVM Digital" style="height:40px;width:auto;display:block;margin:0 auto 14px;border:0;">
                        @else
                            <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital" style="height:40px;width:auto;display:block;margin:0 auto 14px;border:0;">
                        @endif
                        <div style="display:inline-block;padding:5px 14px;border-radius:999px;background-color:rgba(184,248,59,0.16);border:1px solid rgba(184,248,59,0.45);color:#b8f83b;font-size:11px;font-weight:800;letter-spacing:0.8px;text-transform:uppercase;">
                            {{ $displayNo }} &bull; LUNAS
                        </div>
                    </td>
                </tr>
            </table>

            {{-- LOWER CLEAN WHITE CARD --}}
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#ffffff;">
                <tr>
                    <td align="center" style="padding:36px 34px 32px;">
                        <h1 style="margin:0 0 12px;font-size:21px;font-weight:800;color:#0f172a;letter-spacing:-0.4px;line-height:1.3;">
                            Pembayaran Berhasil &#127881;
                        </h1>
                        <p style="margin:0 0 22px;font-size:14px;line-height:1.65;color:#475569;max-width:410px;">
                            Terima kasih <strong style="color:#0f172a;">{{ $invoice->client_name }}</strong>. Pembayaran tagihan sebesar <strong style="color:#0f172a;">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</strong> via <strong style="color:#0f172a;">{{ $methodLabel }}</strong> telah kami terima pada {{ $paidAtStr }}.
                        </p>

                        {{-- SUMMARY PILL --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                            <tr>
                                <td style="padding:12px 16px;font-size:12px;color:#475569;text-align:left;">
                                    <span style="color:#64748b;">Lampiran Resmi:</span><br>
                                    <strong style="color:#0f172a;">Invoice-{{ preg_replace('/[^A-Za-z0-9_-]/', '-', $displayNo) }}-LUNAS.pdf</strong>
                                </td>
                                <td align="right" style="padding:12px 16px;vertical-align:middle;">
                                    <span style="display:inline-block;padding:4px 10px;border-radius:999px;background-color:#dcfce7;color:#15803d;font-size:11px;font-weight:800;letter-spacing:0.4px;">
                                        PAID
                                    </span>
                                </td>
                            </tr>
                        </table>

                        {{-- FULL-WIDTH INTERACTIVE CTA BUTTON --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:28px;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $waConfirm }}" target="_blank" rel="noopener"
                                       style="display:block;width:100%;box-sizing:border-box;background-color:#111318;color:#b8f83b;text-decoration:none;font-size:14px;font-weight:800;padding:14px 22px;border-radius:10px;text-align:center;letter-spacing:0.1px;">
                                        Hubungi Tim HVM Digital &rarr;
                                    </a>
                                </td>
                            </tr>
                        </table>

                        {{-- DASHED DIVIDER --}}
                        <div style="border-top:1px dashed #e2e8f0;margin:0 0 22px;"></div>

                        <p style="margin:0 0 18px;font-size:12.5px;line-height:1.55;color:#64748b;">
                            Butuh bantuan atau informasi lanjutan? Balas email ini atau hubungi <a href="mailto:bisnis@hvmdigital.id" style="color:#0f172a;font-weight:700;text-decoration:none;">bisnis@hvmdigital.id</a>.
                        </p>

                        <a href="https://hvmdigital.id" target="_blank" rel="noopener" style="font-size:12.5px;color:#64748b;text-decoration:underline;font-weight:600;">
                            hvmdigital.id
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
