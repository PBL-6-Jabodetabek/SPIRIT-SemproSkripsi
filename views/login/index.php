<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SPIRIT Academic</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#f4f6fb] min-h-screen flex items-center justify-center p-4 sm:p-6">

<?php if (!empty($error)): ?>
    <div role="alert">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

    <!-- Card Container -->
    <main class="bg-white rounded-[2rem] p-4 sm:p-6 w-full max-w-[1000px] shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-10">
            
            <!-- Kiri -->
            <div class="bg-[#6a1dc6] rounded-[1.5rem] p-8 sm:p-10 flex flex-col justify-between">
                <h1 class="text-white text-3xl sm:text-4xl font-bold leading-snug">
                    Ikan Sepat Ikan Lele,<br>
                    Semangat Laksanakan<br>
                    Sempro-Skripsi Lee
                </h1>
                
                <!-- Gambar/logo -->
                <div class="mt-10">
                    <img 
                        src="https://placehold.co/600x400/555555/ffffff?text=Ucup+Gemink" 
                        alt="Ilustrasi Semangat" 
                        class="w-full h-auto rounded-xl object-cover aspect-[4/3]"
                    >
                </div>
            </div>

            <!-- Kanan (Form Login) -->
            <div class="flex flex-col justify-center px-2 sm:px-6 py-6 sm:py-8">
                <h2 class="text-3xl font-bold text-black mb-10">SPIRIT Academic</h2>
                <form action="<?= BASE_URL ?>/login/authenticate" class="space-y-6" method="POST" autocomplete="on">
                    <!-- Input Email -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-black mb-2">Email</label>
                        <input 
                            type="text" 
                            id="email" 
                            name="email" 
                            placeholder="Masukkan Email" 
                            required
                            autofocus
                            class="w-full bg-[#f3e8ff] text-slate-800 rounded-lg px-4 py-3.5 outline-none focus:ring-2 focus:ring-[#6a1dc6] transition placeholder:text-purple-300"
                        >
                    </div>

                    <!-- Input Password -->
                    <div>
                        <label for="password" class="block text-sm font-semibold text-black mb-2">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Masukkan password" 
                            required 
                            class="w-full bg-[#f3e8ff] text-slate-800 rounded-lg px-4 py-3.5 outline-none focus:ring-2 focus:ring-[#6a1dc6] transition placeholder:text-purple-300"
                        >
                    </div>

                    <!-- Tombol Login -->
                    <button 
                        type="submit" 
                        class="w-full bg-[#fcd34d] text-white font-semibold py-3.5 rounded-lg hover:bg-yellow-500 transition-colors mt-4"
                    >
                        Login
                    </button>
                </form>

                <!-- Footer -->
                <div class="mt-16 flex justify-between text-xs text-gray-400">
                    <span>Jurusan Teknik Informatika &amp; Komputer PNJ</span>
                    <span>&copy; 2026</span>
                </div>
            </div>
            
        </div>
    </main>

</body>
</html>