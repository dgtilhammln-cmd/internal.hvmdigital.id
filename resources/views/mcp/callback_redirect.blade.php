<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="0;url={{ $target }}">
<title>Mengalihkan... | HVM Digital</title>
<style>
body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:#07090d; color:#f8fafc; font-family:system-ui,sans-serif; padding:20px; text-align:center; }
a { display:inline-block; margin-top:14px; padding:10px 18px; border-radius:999px; background:#b8f83b; color:#0f172a; font-weight:700; text-decoration:none; font-size:14px; }
</style>
</head>
<body>
<div>
    <div>Otorisasi berhasil! Mengalihkan kembali ke aplikasi MCP...</div>
    <a href="{{ $target }}">Klik di sini jika tidak otomatis beralih</a>
</div>
<script>window.location.replace(@json($target));</script>
</body>
</html>
