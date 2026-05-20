<?php
function rate_limit($key, $maxRequests = 5, $seconds = 60) {

    $file = sys_get_temp_dir() . "/rate_" . md5($key) . ".json";

    $data = [
        'count' => 0,
        'time'  => time()
    ];

    if (file_exists($file)) {
        $decoded = json_decode(file_get_contents($file), true);
        if (is_array($decoded)) $data = $decoded;
    }

    // Reset window
    if (time() - ($data['time'] ?? 0) > $seconds) {
        $data = [
            'count' => 1,
            'time'  => time()
        ];
    } else {
        $data['count'] = (int)($data['count'] ?? 0) + 1;
    }

    file_put_contents($file, json_encode($data));

    if ($data['count'] > $maxRequests) {
        $remaining = max(0, $seconds - (time() - (int)$data['time']));

        http_response_code(429); // proper "Too Many Requests"
        header('Content-Type: text/html; charset=utf-8');

        echo '
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Too Many Requests</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-900 via-blue-600 to-blue-800 p-6">
  <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl p-8 text-center">
    <div class="w-16 h-16 mx-auto rounded-full bg-red-100 flex items-center justify-center mb-4">
      <span class="text-3xl">⛔</span>
    </div>

    <h1 class="text-2xl font-bold text-gray-800 mb-2">Too Many Requests</h1>
    <p class="text-gray-600 mb-6">
      You\'re doing that too fast. Please wait <span id="sec" class="font-semibold text-gray-800">' . (int)$remaining . '</span> seconds and try again.
    </p>

    <div class="flex gap-3 justify-center">
      <button onclick="history.back()"
        class="px-5 py-2.5 rounded-lg bg-gray-200 text-gray-800 font-semibold hover:bg-gray-300 transition">
        Go Back
      </button>

      <a href="login.php"
        class="px-5 py-2.5 rounded-lg bg-blue-700 text-white font-semibold hover:bg-blue-800 transition">
        Back to Login
      </a>
    </div>

    <p class="text-xs text-gray-400 mt-6">
      Error 429 • Rate limit: ' . (int)$maxRequests . ' requests / ' . (int)$seconds . 's
    </p>
  </div>

  <script>
    let s = ' . (int)$remaining . ';
    const el = document.getElementById("sec");
    const t = setInterval(() => {
      s--;
      if (s <= 0) { s = 0; clearInterval(t); }
      el.textContent = s;
    }, 1000);
  </script>
</body>
</html>';

        exit;
    }
}
