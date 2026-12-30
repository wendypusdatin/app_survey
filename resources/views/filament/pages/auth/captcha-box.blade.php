@php
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < 5; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    session(['custom_captcha_code' => strtolower($code)]);

    $baseWidth = 115;
    $baseHeight = 32;
    $baseImg = imagecreatetruecolor($baseWidth, $baseHeight);
    $bg = imagecolorallocate($baseImg, 248, 250, 252);
    imagefill($baseImg, 0, 0, $bg);

    for ($i = 0; $i < 4; $i++) {
        $lineColor = imagecolorallocate($baseImg, random_int(170, 215), random_int(170, 215), random_int(170, 215));
        imageline($baseImg, random_int(0, $baseWidth), random_int(0, $baseHeight), random_int(0, $baseWidth), random_int(0, $baseHeight), $lineColor);
    }

    for ($i = 0; $i < 50; $i++) {
        $dotColor = imagecolorallocate($baseImg, random_int(140, 200), random_int(140, 200), random_int(140, 200));
        imagesetpixel($baseImg, random_int(0, $baseWidth), random_int(0, $baseHeight), $dotColor);
    }

    for ($i = 0; $i < strlen($code); $i++) {
        $textColor = imagecolorallocate($baseImg, random_int(15, 70), random_int(40, 100), random_int(90, 150));
        $x = 12 + ($i * 19);
        $y = random_int(6, 11);
        imagestring($baseImg, 5, $x, $y, $code[$i], $textColor);
    }

    $scaledImg = imagescale($baseImg, 230, 64, IMG_BICUBIC);
    imagedestroy($baseImg);

    ob_start();
    imagepng($scaledImg);
    $imgData = base64_encode(ob_get_clean());
    imagedestroy($scaledImg);
@endphp

<div class="flex items-center justify-between gap-2 p-1.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
    <div class="overflow-hidden rounded bg-white border border-gray-200 shadow-inner">
        <img 
            src="data:image/png;base64,{{ $imgData }}" 
            alt="Captcha" 
            class="h-14 w-auto block"
        >
    </div>
    <button
        type="button"
        wire:click="$refresh"
        class="px-3 py-2 text-xs font-semibold text-primary-600 hover:text-primary-500 bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm transition"
    >
        Refresh
    </button>
</div>
