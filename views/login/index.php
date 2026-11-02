<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SPIRIT Academic</title>
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-bg min-h-screen flex items-center justify-center p-4 sm:p-6 text-neutral-dark font-sans">

    <!-- Card Container -->
    <main class="bg-surface rounded-[2rem] p-4 sm:p-6 w-full max-w-[1000px] shadow-sm border border-gray-100">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-10">
            
            <!-- Kiri (Banner) -->
            <div class="bg-primary rounded-[1.5rem] p-8 sm:p-10 flex flex-col justify-between text-white">
                <h1 class="text-3xl sm:text-4xl font-bold leading-snug">
                    Ikan Sepat Ikan Lele,<br>
                    Semangat Laksanakan<br>
                    Sempro-Skripsi Lee
                </h1>
                
                <!-- Gambar/logo -->
                <div class="mt-10">
                    <img 
                        src="https://placehold.co/600x400/555555/ffffff?text=SPIRIT+Academic" 
                        alt="Ilustrasi Semangat" 
                        class="w-full h-auto rounded-xl object-cover aspect-[4/3]"
                    >
                </div>
            </div>

            <!-- Kanan (Form Login) -->
            <div class="flex flex-col justify-center px-2 sm:px-6 py-6 sm:py-8">
                <h2 class="text-3xl font-bold text-neutral-dark mb-2">SPIRIT Academic</h2>
                <p class="text-neutral-muted text-sm mb-8">Sistem Penilaian Sempro-Skripsi Terintegrasi</p>

                <?php if (!empty($error)): ?>
                    <div class="mb-6 p-4 rounded-lg bg-red-50 border border-semantic-danger/20 text-semantic-danger text-sm" role="alert">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/login/authenticate" class="space-y-5" method="POST" autocomplete="on">
                    <?= Auth::csrfField() ?>
                    <!-- Input Email -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-neutral-dark mb-2">Email</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            placeholder="nama@spirit.ac.id" 
                            required
                            autofocus
                            class="w-full bg-surface text-neutral-dark border border-gray-300 rounded-lg px-4 py-3 outline-none focus:border-primary focus:ring-2 focus:ring-primary-ring transition placeholder:text-neutral-muted text-sm"
                        >
                    </div>

                    <!-- Input Password -->
                    <div>
                        <label for="password" class="block text-sm font-semibold text-neutral-dark mb-2">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Masukkan password" 
                            required 
                            class="w-full bg-surface text-neutral-dark border border-gray-300 rounded-lg px-4 py-3 outline-none focus:border-primary focus:ring-2 focus:ring-primary-ring transition placeholder:text-neutral-muted text-sm"
                        >
                    </div>

                    <!-- Tombol Login -->
                    <button 
                        type="submit" 
                        class="w-full bg-primary hover:bg-primary-hover text-white font-semibold py-3.5 rounded-lg transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-ring focus:ring-offset-2 mt-2"
                    >
                        Login
                    </button>
                </form>

                <!-- Footer -->
                <div class="mt-12 flex justify-between text-xs text-neutral-muted">
                    <span>Jurusan Teknik Informatika &amp; Komputer PNJ</span>
                    <span>&copy; 2026</span>
                </div>
            </div>
            
        </div>
    </main>

</body>
</html>