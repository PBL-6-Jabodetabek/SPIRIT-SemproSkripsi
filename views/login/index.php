<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SPIRIT Academic</title>
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <style>
        .dino-stage {
            position: relative;
            width: min(88%, 452px);
            margin: auto auto 0;
            line-height: 0;
        }
        .dino-body {
            display: block;
            width: 100%;
            height: auto;
        }
        .dino-eye {
            position: absolute;
            z-index: 1;
            width: 30px;
            height: 30px;
            border-radius: 9999px;
            background: #fff;
            overflow: hidden;
            transform: translate(-50%, -50%);
        }
        .dino-eye-left { top: 12.5%; left: 60%; }
        .dino-eye-right { top: 9%; left: 72.7%; }
        .dino-pupil-anchor {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        .dino-pupil {
            width: 20px;
            height: 20px;
            border-radius: 9999px;
            background: #000;
            transition: transform 75ms linear;
        }
        @media (max-width: 767px) {
            .dino-stage { width: min(78%, 360px); }
        }
    </style>
</head>
<body class="bg-bg min-h-screen flex items-center justify-center p-4 sm:p-6 text-neutral-dark font-sans">

    <!-- Card Container -->
    <main class="bg-surface rounded-[2rem] p-4 sm:p-6 w-full max-w-[1000px] shadow-sm border border-gray-100">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-10">

            <!-- Area maskot, tanpa kartu ungu -->
            <section class="rounded-[1.5rem] p-8 sm:p-10 flex flex-col justify-between text-neutral-dark">
                <h1 class="text-2xl sm:text-3xl font-bold leading-snug text-center">
                    Selamat Melaksanakan<br>
                    Sempro Skripsi!
                </h1>

                <div id="dino-head" class="dino-stage">
                    <img
                        src="<?= BASE_URL ?>/assets/img/dino-body.svg"
                        alt="Maskot Dino SPIRIT Academic"
                        class="dino-body"
                    >
                    <div class="dino-eye dino-eye-left" aria-hidden="true">
                        <div class="dino-pupil-anchor"><div class="dino-pupil"></div></div>
                    </div>
                    <div class="dino-eye dino-eye-right" aria-hidden="true">
                        <div class="dino-pupil-anchor"><div class="dino-pupil"></div></div>
                    </div>
                </div>
            </section>

            <!-- Form Login tetap putih -->
            <section class="flex flex-col justify-center px-2 sm:px-6 py-6 sm:py-8">
                <h2 class="text-3xl font-bold text-neutral-dark mb-2">SPIRIT Academic</h2>
                <p class="text-neutral-muted text-sm mb-8">Sistem Penilaian Sempro-Skripsi Terintegrasi</p>

                <?php if (!empty($error)): ?>
                    <div class="mb-6 p-4 rounded-lg bg-red-50 border border-semantic-danger/20 text-semantic-danger text-sm" role="alert">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/login/authenticate" class="space-y-5" method="POST" autocomplete="on">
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

                    <button
                        type="submit"
                        class="w-full bg-primary hover:bg-primary-hover text-white font-semibold py-3.5 rounded-lg transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-ring focus:ring-offset-2 mt-2"
                    >
                        Login
                    </button>
                </form>

                <footer class="mt-12 flex justify-between text-xs text-neutral-muted">
                    <span>Jurusan Teknik Informatika &amp; Komputer PNJ</span>
                    <span>&copy; 2026</span>
                </footer>
            </section>
        </div>
    </main>

    <script>
        (() => {
            const eyes = document.querySelectorAll('#dino-head .dino-eye');
            const maxOffset = 6;

            document.addEventListener('mousemove', (event) => {
                eyes.forEach((eye) => {
                    const rect = eye.getBoundingClientRect();
                    const dx = event.clientX - (rect.left + rect.width / 2);
                    const dy = event.clientY - (rect.top + rect.height / 2);
                    const distance = Math.hypot(dx, dy);
                    const offset = Math.min(maxOffset, distance);
                    const x = distance ? (dx / distance) * offset : 0;
                    const y = distance ? (dy / distance) * offset : 0;

                    eye.querySelector('.dino-pupil').style.transform = `translate(${x}px, ${y}px)`;
                });
            });
        })();
    </script>
</body>
</html>
