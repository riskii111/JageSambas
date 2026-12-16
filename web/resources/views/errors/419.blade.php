<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="2;url={{ url('/') }}">
    <title>Sesi Diperbarui — JageSambas</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f8fafc;
            color: #0f172a;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 28px 24px;
            text-align: center;
            box-shadow: 0 10px 25px -10px rgba(15, 23, 42, 0.12);
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 18px;
            font-weight: 800;
            color: #1a1d2e;
        }
        p {
            margin: 0 0 20px;
            font-size: 13px;
            line-height: 1.55;
            color: #475569;
        }
        .actions {
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }
        .primary {
            background: #0f766e;
            color: #ffffff;
        }
        .secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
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
