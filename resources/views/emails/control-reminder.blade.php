<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $faskes['nama'] }} — Pengingat Kontrol</title>
</head>
{{-- Gaya ditulis inline dan tata letak memakai tabel, karena banyak aplikasi email mengabaikan CSS lain. --}}
{{-- Warna mengikuti halaman login PULIH. background-color menjadi cadangan bila gradasi tidak didukung. --}}
<body style="margin:0; padding:0; background-color:#F7F9FC; font-family:Arial, Helvetica, sans-serif; color:#15233D;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F7F9FC;">
        <tr>
            <td align="center" style="padding:16px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    {{-- Panel biru --}}
                    <tr>
                        <td style="padding:32px 32px 36px; background-color:#2A59AF; background-image:linear-gradient(150deg, #21479D 0%, #3873CA 100%); border-radius:24px; color:#FFFFFF;">
                            <div style="font-size:26px; font-weight:bold;">PULIH</div>
                            <div style="margin-top:32px; font-size:28px; font-weight:bold; line-height:1.3;">Pengingat jadwal kontrol Anda.</div>
                            <div style="margin-top:12px; font-size:16px; line-height:1.5;">{{ $faskes['nama'] }}</div>
                        </td>
                    </tr>

                    {{-- Isi pesan --}}
                    <tr>
                        <td style="padding:32px 20px 24px; font-size:18px; line-height:1.6;">
                            <p style="margin:0 0 16px;">Pengingat untuk <strong>Bapak/Ibu {{ $patientName }}</strong></p>

                            <p style="margin:0 0 24px; color:#495669;">{!! nl2br(e($messageText)) !!}</p>

                            @if ($scheduleDate)
                                <div style="margin:0 0 8px; font-size:16px; font-weight:bold;">Jadwal kontrol Anda</div>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px; background-color:#FFFFFF; border:2px solid #C5D0DD; border-radius:16px; border-collapse:separate;">
                                    <tr>
                                        <td style="padding:16px 20px; color:#15233D;">
                                            <div style="font-size:22px; font-weight:bold;">{{ $scheduleDate }}</div>
                                            <div style="font-size:18px; color:#21469B; font-weight:bold;">Pukul {{ $scheduleTime }} WIB</div>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="background-color:#2A59AF; background-image:linear-gradient(90deg, #21489D 0%, #3772C9 100%); border-radius:14px;">
                                        <a href="{{ $portalUrl }}" style="display:block; padding:18px 24px; color:#FFFFFF; font-size:18px; font-weight:bold; text-decoration:none;">Lihat jadwal di PULIH</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:12px 0 0; font-size:15px; color:#495669;">Masuk cukup dengan Nama Lengkap dan Tanggal Lahir.</p>
                        </td>
                    </tr>

                    {{-- Info faskes --}}
                    <tr>
                        <td style="padding:20px 20px 24px; border-top:1px solid #C5D0DD; font-size:15px; line-height:1.6; color:#495669;">
                            <strong style="color:#21469B;">{{ $faskes['nama'] }}</strong>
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