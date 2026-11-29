<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode Verifikasi OTP JageSambas</title>
</head>
<body style="margin:0;padding:24px;background-color:#F1F5F2;font-family:'Inter',Arial,sans-serif;color:#0F172A;">
    <div style="max-width:520px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;">
        <div style="background:#14492A;color:#FFFFFF;padding:20px 24px;">
            <p style="margin:0;font-size:16px;font-weight:700;letter-spacing:-0.01em;">JageSambas · Kabupaten Sambas</p>
            <p style="margin:4px 0 0;font-size:12px;color:#A7F3D0;">Sistem Informasi Geospasial & Peringatan Dini Banjir</p>
        </div>
        <div style="padding:24px;">
            <p style="margin:0 0 12px;font-size:14px;">Halo <strong>{{ $user->name }}</strong> ({{ $user->roleLabel() }}),</p>
            <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#334155;">
                Terima kasih telah mendaftarkan akun <strong>{{ $user->roleLabel() }}</strong> di JageSambas. Gunakan 6 digit kode verifikasi (OTP) berikut untuk mengaktifkan akun Anda:
            </p>
            <div style="background:#F8FAFC;border:1px solid #CBD5E1;border-radius:8px;padding:16px;text-align:center;margin:20px 0;">
                <span style="font-family:'Courier New',monospace;font-size:28px;font-weight:700;letter-spacing:8px;color:#14492A;">
                    {{ $otp }}
                </span>
            </div>

            @if($user->officer_id)
                <div style="background:#ECFDF5;border:1px solid #A7F3D0;border-radius:8px;padding:14px;margin:16px 0;">
                    <p style="margin:0;font-size:11px;font-weight:700;text-transform:uppercase;color:#14492A;">
                        ID Petugas Resmi Anda (Simpan untuk Login Tab Petugas):
                    </p>
                    <p style="margin:6px 0 0;font-family:'Courier New',monospace;font-size:18px;font-weight:700;color:#0F172A;">
                        {{ $user->officer_id }}
                    </p>
                </div>
            @endif

            <p style="margin:0 0 8px;font-size:12px;color:#64748B;">
                Kode OTP ini berlaku selama <strong>10 menit</strong>. Jangan bagikan kode ini kepada siapa pun.
            </p>
        </div>
        <div style="background:#F8FAFC;border-top:1px solid #E2E8F0;padding:14px 24px;font-size:11px;color:#64748B;">
            Pusdalops BPBD Kabupaten Sambas · Kalimantan Barat
        </div>
    </div>
</body>
</html>
