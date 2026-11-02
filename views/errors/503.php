<!doctype html>
<html lang="id" class="h-full">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>503 - Layanan Tidak Tersedia | SPIRIT Academic</title>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
          },
          colors: {
            primary: '#6D28D9',
            primaryhover: '#5B21B6',
            secondary: '#F59E0B',
          }
        }
      }
    }
  </script>
</head>
<body class="h-full m-0 font-sans bg-slate-50 text-slate-800 antialiased selection:bg-purple-100 selection:text-primary">

  <main class="min-h-screen flex items-center justify-center p-6 text-center relative overflow-hidden">
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-purple-200/40 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-amber-100/50 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 max-w-lg mx-auto flex flex-col items-center">
      <h1 class="text-7xl sm:text-8xl md:text-9xl font-black tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-primaryhover via-primary to-purple-500 leading-none select-none">
        503
      </h1>

      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-800 mt-6 tracking-tight">
        Layanan Tidak Tersedia
      </h2>
      <p class="text-slate-500 text-sm sm:text-base mt-2.5 leading-relaxed max-w-md">
        Sistem sedang dalam pemeliharaan (maintenance). Silakan kembali beberapa saat lagi.
      </p>

      <div class="mt-8 flex flex-col sm:flex-row items-center gap-3">
        <a href="" onclick="window.location.reload(); return false;" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-6 py-3.5 rounded-xl shadow-sm hover:shadow transition-all duration-150">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.5 2.6-.08-.03a1.7 1.7 0 0 0-1.8.47l-.06.07h-3l-.03-.09a1.7 1.7 0 0 0-1.25-1.2l-.09-.02-2.6 1.5-.06-.06a1.7 1.7 0 0 0-1.88-.34l-.08.03-1.5-2.6.06-.06A1.7 1.7 0 0 0 6.4 15l-.09-.03v-3l.09-.03a1.7 1.7 0 0 0 1.2-1.25l.02-.09-1.5-2.6.06-.06a1.7 1.7 0 0 0 .34-1.88l-.03-.08 2.6-1.5.06.06a1.7 1.7 0 0 0 1.88.34l.08-.03h3l.03.09a1.7 1.7 0 0 0 1.25 1.2l.09.02 2.6-1.5.06.06a1.7 1.7 0 0 0 1.88.34l.08-.03 1.5 2.6-.06.06a1.7 1.7 0 0 0-.34 1.88l.03.08v3l-.09.03a1.7 1.7 0 0 0-1.2 1.25l-.02.09 1.5 2.6-.06.06a1.7 1.7 0 0 0-.34 1.88"></path>
          </svg>
          <span>Muat Ulang</span>
        </a>
      </div>
    </div>
  </main>

</body>
</html>
