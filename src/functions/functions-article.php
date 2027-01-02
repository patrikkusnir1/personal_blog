<?php
declare(strict_types=1);

/**
 * Validate article input data when creating and editing an article.
 *
 * Trims string values, validates article fields, filters tag IDs
 * against the list of valid tag IDs, and collects validation errors.
 *
 * @param array $input Raw article input data
 * @param array $valid_tag_ids List of valid tag IDs
 * @return array {
 *          data: array,
 *          errors: array<int, string>
 * }
 * An array containing validated data and validation
 * errors.
 */

function validate_article_input(array $input, array $valid_tag_ids): array
{
    $data = [
        'title'     => is_string($input['title'] ?? '') ? trim($input['title']) : '',
        'badge'     => is_string($input['badge'] ?? '') ? trim($input['badge']) : '',
        'author'    => is_string($input['author'] ?? '') ? trim($input['author']) : '',
        'image'     => is_string($input['image'] ?? '') ? trim($input['image']) : '',
        'full_text' => is_string($input['full_text'] ?? '') ? trim($input['full_text']) : '',
    ];

    $raw_tags = is_array($input['tags'] ?? null) ? $input['tags'] : [];

    // array_map converts tags into integers
    // array_intersect only keeps tags that are in valid_tag_ids
    // array_values resets the array indexes
    $data['tags'] = array_values(array_intersect(
        array_map('intval', $raw_tags),
        $valid_tag_ids,
    ));

    $errors = [];

    if ($data['title'] === '') {
        $errors[] = 'Article title is required';
    }

    if ($data['full_text'] === '') {
        $errors[] = 'Content is required';
    } elseif (strlen($data['full_text']) > MAX_CONTENT_BYTES) {
        $errors[] = 'Content is too long.';
    }

    $fields = [
        'Title'      => $data['title'],
        'Badge'      => $data['badge'],
        'Author'     => $data['author'],
        'Image path' => $data['image'],
    ];


    foreach ($fields as $label => $value) {
        if (mb_strlen($value) > MAX_FIELD_LENGTH) {
            $errors[] = "$label must be " . MAX_FIELD_LENGTH . " characters or fewer";
        }
    }

    return [
        'data'   => $data,
        'errors' => $errors,
    ];
}
// generates a clean URL
function article_url()
{

}
