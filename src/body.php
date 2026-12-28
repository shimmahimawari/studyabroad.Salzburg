<?php
function render_body(string $body): string {
    return preg_replace(
        '#\[img:(uploadimages/[a-f0-9]{16}\.(?:jpg|png|webp))\]#',
        '<img src="$1" data-path="$1" alt="" class="block max-w-full my-3 rounded-lg">',
        htmlspecialchars($body, ENT_QUOTES, 'UTF-8')
    );
}