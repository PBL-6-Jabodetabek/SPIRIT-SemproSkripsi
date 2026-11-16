<!doctype html>
<html lang="id" class="h-full">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>500 - Kesalahan Server | SPIRIT Academic</title>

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

  <!-- Clean Center Layout Wrapper -->
  <main class="min-h-screen flex items-center justify-center p-6 text-center relative overflow-hidden">

    <!-- Soft Decorative Background Elements -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-purple-200/40 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-amber-100/50 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative z-10 max-w-lg mx-auto flex flex-col items-center">

      <!-- Angka 500 Besar dengan Efek Gradient Ungu -->
      <h1 class="text-7xl sm:text-8xl md:text-9xl font-black tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-primaryhover via-primary to-purple-500 leading-none select-none">
        500
      </h1>

      <!-- Judul & Deskripsi -->
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-800 mt-6 tracking-tight">
        Kesalahan Server
      </h2>
      <p class="text-slate-500 text-sm sm:text-base mt-2.5 leading-relaxed max-w-md">
        Terjadi kesalahan internal pada server kami. Tim teknis kami sedang menanganinya. Silakan coba beberapa saat lagi.
      </p>

      <!-- Tombol Aksi: Kembali ke Dashboard -->
      <div class="mt-8 flex flex-col sm:flex-row items-center gap-3">
        <a href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/dashboard', ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-6 py-3.5 rounded-xl shadow-sm hover:shadow transition-all duration-150">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="2" y="3" width="20" height="8" rx="2"></rect>
            <rect x="2" y="13" width="20" height="8" rx="2"></rect>
            <path d="M6 7h.01M6 17h.01M10 7h8M10 17h8"></path>
            <path d="m16 7 1 1-1 1M16 17l1 1-1 1"></path>
          </svg>
          <span>Kembali ke Dashboard</span>
        </a>
      </div>
    </div>
  </main>

</body>
</html>
