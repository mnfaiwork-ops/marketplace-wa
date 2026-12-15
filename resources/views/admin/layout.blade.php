<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Admin Katalog WA {{ brand_name() }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="{{ config('brand.key') }}">@yield('body')
<script>
// Every admin action is a full-page POST that redirects back; keep the scroll position so the row just edited stays in view.
addEventListener('submit', e => {
  const msg = e.target?.dataset?.confirm;
  if (msg && !confirm(msg)) { e.preventDefault(); return; }
  sessionStorage.setItem('adminY', scrollY);
});
const y = sessionStorage.getItem('adminY');
if (y !== null) { sessionStorage.removeItem('adminY'); scrollTo(0, +y); }
document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
  try { await navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'Tersalin'; }
  catch { const i = b.previousElementSibling; i.focus(); i.select(); b.textContent = 'Sudah dipilih'; }
  setTimeout(() => b.textContent = 'Salin', 2500);
}));
</script>
</body>
</html>
