<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Page not found — {{ config('app.name') }}</title>
@vite(['resources/css/app.css'])
</head>
<body class="h-full bg-stone-50 text-stone-900 antialiased font-sans">

<div class="min-h-full grid place-items-center p-6">
    <div class="max-w-md text-center">
        <div class="mx-auto h-14 w-14 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 grid place-items-center text-white shadow-pop mb-6">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v7M14 20h4"/></svg>
        </div>
        <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Error 404</div>
        <h1 class="font-display text-4xl font-bold text-stone-900 mt-2">Page not found</h1>
        <p class="text-stone-600 mt-3">The restaurant menu or page you're looking for doesn't exist — it may have been removed, or the QR code might be pointing at an old URL.</p>
        <a href="{{ route('home') }}" class="mt-6 inline-flex items-center gap-2 h-11 px-5 rounded-lg bg-stone-900 hover:bg-stone-800 text-white font-semibold text-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Back to home
        </a>
    </div>
</div>

</body>
</html>
