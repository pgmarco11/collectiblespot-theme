<?php
$owned_per_page = 10;
$owned_total_pages = max(1, (int) ceil(count($owned_records) / $owned_per_page));

$requested_owned_page = $_GET['owned_page'] ?? '';
$owned_page = is_string($requested_owned_page) && ctype_digit($requested_owned_page)
    ? (int) $requested_owned_page
    : 1;
$owned_page = max(1, min($owned_page, $owned_total_pages));

$owned_records = array_slice(
    $owned_records,
    ($owned_page - 1) * $owned_per_page,
    $owned_per_page,
    true
);

require __DIR__ . '/' . $owned_template;
?>

<?php if ($owned_total_pages > 1 && $owned_template === 'catalog-owned-series.php') : ?>
    <?php
    $base_url = remove_query_arg(['page', 'owned_page'], $my_issues_url);

    $page_url = static function (int $target) use ($base_url): string {
        return $target === 1
            ? $base_url
            : add_query_arg('owned_page', $target, $base_url);
    };

    $first_number = max(1, $owned_page - 2);
    $last_number  = min($owned_total_pages, $owned_page + 2);
    ?>

    <nav class="pagination-wrapper" aria-label="My Series pages">
        <p>
            <?php echo esc_html(sprintf('Page %d of %d', $owned_page, $owned_total_pages)); ?>
        </p>

        <?php if ($owned_page > 1) : ?>
            <a class="page-btn" href="<?php echo esc_url($page_url(1)); ?>">First</a>
            <a class="page-btn" href="<?php echo esc_url($page_url($owned_page - 1)); ?>">Previous</a>
        <?php endif; ?>

        <?php for ($number = $first_number; $number <= $last_number; $number++) : ?>
            <a
                class="page-btn<?php echo $number === $owned_page ? ' active' : ''; ?>"
                href="<?php echo esc_url($page_url($number)); ?>"
                <?php if ($number === $owned_page) : ?>aria-current="page"<?php endif; ?>
            ><?php echo esc_html((string) $number); ?></a>
        <?php endfor; ?>

        <?php if ($owned_page < $owned_total_pages) : ?>
            <a class="page-btn" href="<?php echo esc_url($page_url($owned_page + 1)); ?>">Next</a>
            <a class="page-btn" href="<?php echo esc_url($page_url($owned_total_pages)); ?>">Last</a>
        <?php endif; ?>
    </nav>

<?php elseif ($owned_total_pages > 1) : ?>
    
    <nav class="d-flex flex-wrap justify-content-center align-items-center gap-3 my-3"
         aria-label="Owned catalog pages">

         <?php if ($owned_page > 1) : ?>
            <a
                class="btn btn-outline-light"
                href="<?php
                echo esc_url(
                    add_query_arg(
                        'owned_page',
                        1,
                        $my_issues_url
                    )
                );
                ?>"
            >First</a>
        <?php endif; ?>

        <?php if ($owned_page > 1) : ?>
            <a class="btn btn-outline-light" href="<?php echo esc_url(
                add_query_arg('owned_page', $owned_page - 1, $my_issues_url)
            ); ?>">Previous</a>
        <?php endif; ?>

        <span><?php echo esc_html(sprintf('Page %d of %d', $owned_page, $owned_total_pages)); ?></span>

        <?php if ($owned_page < $owned_total_pages) : ?>
            <a class="btn btn-outline-light" href="<?php echo esc_url(
                add_query_arg('owned_page', $owned_page + 1, $my_issues_url)
            ); ?>">Next</a>
        <?php endif; ?>

        <?php if ($owned_page < $owned_total_pages) : ?>
            <a
                class="btn btn-outline-light"
                href="<?php
                echo esc_url(
                    add_query_arg(
                        'owned_page',
                        $owned_total_pages,
                        $my_issues_url
                    )
                );
                ?>"
            >Last</a>
        <?php endif; ?>

    </nav>
<?php endif; ?>