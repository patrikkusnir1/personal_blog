<?php
declare(strict_types=1);
/**
 * Render an arrow pagination link.
 *
 * Generates and outputs an HTML link for navigating
 * to another page of the current directory.
 *
 * @param string $category Category name.
 * @param int    $page     Target pagination page.
 * @param string $ariaLabel Accessible label for the link.
 * @param string $iconName  Name of the Ionicons icon.
 * @return void
 *
 */
function render_arrow_link(
    string $category,
    int $page,
    string $ariaLabel,
    string $iconName
): void
{
    $href = e('?' . Article::buildCategoryUrl($category, page: $page) . '#recent');

    echo '<a href="' . $href . '" class="pagination-btn" aria-label="' . e($ariaLabel) . '">';
    echo '<ion-icon name="' . e($iconName) . '" aria-hidden="true"></ion-icon></a>';
}

/**
 * Render a numbered pagination link.
 *
 * Generates and outputs an HTML link to a specific page
 * of the current directory.
 *
 * @param string $category Category name.
 * @param int    $page     Target pagination page.
 * @param bool   $isActive Whether this is the current page
 * @return void
 */
function render_number_link(
    string $category,
    int $page,
    bool $isActive = false
): void
{

    $href = e('?' . Article::buildCategoryUrl($category, page: $page) . '#recent');
    $activeClass = $isActive ? 'active' : '';
    $ariaCurrent = $isActive ? 'aria-current="page"' : '';

    echo '<a href="' . $href . '" class="pagination-btn ' . $activeClass . '"' . $ariaCurrent . '>'
    . e((string) $page) . '</a>';
}
