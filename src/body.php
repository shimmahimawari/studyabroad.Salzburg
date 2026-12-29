<?php
function render_body(string $body): string {
    $html = htmlspecialchars($body, ENT_QUOTES, 'UTF-8');
    $html = preg_replace('#\[b\](.*?)\[/b\]#s', '<strong>$1</strong>', $html);
    $html = preg_replace('#\[size:([2345])\]#', '<font size="$1">', $html);
    $html = str_replace('[/size]', '</font>', $html);

    return preg_replace_callback(
        '#\[img:(uploadimages/[a-f0-9]{16}\.(?:jpg|png|webp))(?:\|(\d{1,3}))?\]#',
        function (array $m): string {
            $style = isset($m[2]) ? ' style="width:' . min(100, (int) $m[2]) . '%"' : '';
            return '<img src="' . $m[1] . '" data-path="' . $m[1] . '" alt=""'
                 . $style . ' class="block max-w-full my-3 rounded-lg">';
        },
        $html
    );
}