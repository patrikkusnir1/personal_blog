<?php
function slugify() {

}

function format_paragraphs(string $text): string {
    // Trim & guard against empty text
    if (($text = trim($text)) === '' ) {
        return '';
    }

    // Standardize line endings
    $text = str_replace(["\r\n", "\r"], "\n", $text);

    // Escape text before inserting it into HTML
    $text = e($text);

    // Split into paragraphs
    $paragraphs = preg_split('/\n{2,}/', $text);

    $formatted_paragraphs = [];

    foreach ($paragraphs as $p) {
        $p = trim($p);

        if ($p === '') {
            continue;
        }

        $formatted_paragraphs[] = '<p>' . $p . '</p>';
    }

    return implode("\n", $formatted_paragraphs);
}
