<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SPIRIT Academic</title>
</head>
<body>

<h1>Login SPIRIT Academic</h1>
<p>Sistem Pengelolaan Tugas Akhir</p>

<?php if (!empty($error)): ?>
    <div role="alert">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<form action="<?= BASE_URL ?>/login/authenticate" method="POST" autocomplete="on">
    <p>
        <label for="email">Email</label><br>
        <input
            type="email"
            id="email"
            name="email"
            placeholder="nama@email.com"
            required
            autofocus
        >
    </p>

    <p>
        <label for="password">Password</label><br>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Masukkan password"
            required
        >
    </p>

    <button type="submit">Masuk</button>
</form>

</body>
</html>