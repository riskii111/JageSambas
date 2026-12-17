<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="refresh" content="2;url={{ url('/') }}">
    <meta name="theme-color" content="#F8F9FB">
    <title>Sesi Diperbarui — JageSambas</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: max(24px, env(safe-area-inset-top, 24px)) 16px max(24px, env(safe-area-inset-bottom, 24px));
            background: #F8F9FB;
            color: #162A45;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border: 1px solid #E5E9F0;
            border-radius: 24px;
            padding: 28px 24px;
            text-align: center;
            box-shadow: 0 20px 45px -16px rgba(22, 42, 69, 0.14);
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 9999px;
            background: #FFF3E8;
            color: #C2410C;
            border: 1px solid rgba(253, 186, 116, 0.7);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.02em;
            margin-bottom: 14px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 18px;
            font-weight: 800;
            color: #162A45;
        }
        p {
            margin: 0 0 22px;
            font-size: 13px;
            line-height: 1.55;
            color: #5A6B82;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .primary {
            background: #F26513;
            color: #FFFFFF;
        }
        .primary:hover {
            background: #D9530A;
        }
        .secondary {
            background: #FFFFFF;
            color: #162A45;
            border: 1px solid #DCE3EC;
        }
        .secondary:hover {
            background: #F5F7FA;
        }
        @media (max-width: 420px) {
            .actions a {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">JageSambas · Sesi Diperbarui</span>
        <h1>Sesi halaman telah diperbarui</h1>
        <p>Halaman terlalu lama tidak aktif sehingga token keamanan diperbarui otomatis. Anda akan diarahkan kembali dalam 2 detik.</p>
        <div class="actions">
            <a class="primary" href="{{ url('/') }}">Kembali ke Beranda</a>
            <a class="secondary" href="{{ route('login') }}">Halaman Masuk</a>
        </div>
    </div>
</body>
</html>
