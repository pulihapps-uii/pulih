<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $faskes['nama'] }} — Pengingat Kontrol</title>
</head>
{{-- Gaya ditulis inline dan tata letak memakai tabel, karena banyak aplikasi email mengabaikan CSS lain. --}}
<body style="margin:0; padding:0; background-color:#F4F7FF; font-family:Arial, Helvetica, sans-serif; color:#1A1D3B;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F4F7FF;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background-color:#FFFFFF; border-radius:20px;">
                    <tr>
                        <td style="padding:20px 24px; background-color:#4F46E5; border-radius:20px 20px 0 0; color:#FFFFFF;">
                            <div style="font-size:24px; font-weight:bold;">PULIH</div>
                            <div style="font-size:16px;">{{ $faskes['nama'] }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px; font-size:18px; line-height:1.6;">
                            <p style="margin:0 0 16px;">Pengingat untuk <strong>Bapak/Ibu {{ $patientName }}</strong></p>

                            <p style="margin:0 0 20px;">{!! nl2br(e($messageText)) !!}</p>

                            @if ($scheduleDate)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#EEF2FF; border-radius:14px; margin:0 0 20px;">
                                    <tr>
                                        <td style="padding:16px 20px;">
                                            <div style="font-size:16px; color:#475569;">Jadwal kontrol Anda</div>
                                            <div style="font-size:22px; font-weight:bold;">{{ $scheduleDate }}</div>
                                            <div style="font-size:22px; font-weight:bold;">Pukul {{ $scheduleTime }} WIB</div>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background-color:#4F46E5; border-radius:14px;">
                                        <a href="{{ $portalUrl }}" style="display:inline-block; padding:14px 28px; color:#FFFFFF; font-size:18px; font-weight:bold; text-decoration:none;">Lihat jadwal di PULIH</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:12px 0 0; font-size:16px; color:#475569;">Masuk cukup dengan Nama Lengkap dan Tanggal Lahir.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 24px 24px; border-top:1px solid #E0E7FF; font-size:16px; line-height:1.6; color:#475569;">
                            <strong style="color:#1A1D3B;">{{ $faskes['nama'] }}</strong>
                            @if ($faskes['alamat'])
                                <br>{{ $faskes['alamat'] }}
                            @endif
                            @if ($faskes['telepon'])
                                <br>Telepon: {{ $faskes['telepon'] }}
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
