<!doctype html>
<html lang="id" class="h-full">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>404 - Halaman Tidak Ditemukan | SPIRIT Academic</title>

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
      
      <!-- Angka 404 Besar dengan Efek Gradient Ungu -->
      <h1 class="text-7xl sm:text-8xl md:text-9xl font-black tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-primaryhover via-primary to-purple-500 leading-none select-none">
        404
      </h1>

      <!-- Judul & Deskripsi -->
      <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-800 mt-6 tracking-tight">
        Halaman Tidak Ditemukan
      </h2>
      <p class="text-slate-500 text-sm sm:text-base mt-2.5 leading-relaxed max-w-md">
        Maaf, halaman yang Anda cari mungkin telah dihapus, dipindahkan, atau tidak pernah ada.
      </p>

      <!-- Tombol Aksi: Kembali ke Dashboard -->
      <div class="mt-8 flex flex-col sm:flex-row items-center gap-3">
        <a href="<?= defined('BASE_URL') ? BASE_URL . '/dashboard' : '/dashboard' ?>" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-6 py-3.5 rounded-xl shadow-sm hover:shadow transition-all duration-150">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
          <span>Kembali ke Dashboard</span>
        </a>
      </div>
    </div>
  </main>

</body>
</html>
