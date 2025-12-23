<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Maintenance Mode</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="<?= base_url('public/assets/js/tailwind.js') ?>"></script>
</head>
<body class="min-h-screen bg-[#0f3d1e] text-white flex items-center justify-center p-4">
    <div class="text-center max-w-md">
        <div class="w-20 h-20 bg-white/10 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="text-4xl">⚠️</span>
        </div>
        <h1 class="text-3xl font-bold mb-3">Under Maintenance</h1>
        <p class="text-white/60 mb-8">
            The system is currently undergoing scheduled maintenance. 
            Access is temporarily restricted.
        </p>
        <a href="login.php" class="text-sm text-green-400 hover:text-green-300 underline">Try Logging In</a>
    </div>
</body>
</html>
