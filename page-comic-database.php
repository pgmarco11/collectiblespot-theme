<?php
/*
Template Name: Comic Database
*/
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'ComicRenderer' ) ) {
    wp_die( '<p>Error: ComicRenderer class not found. Please activate the plugin.</p>' );
}

/* -----------------------------------------------------------------
 *  Input
 * ----------------------------------------------------------------- */

$per_page = 10;
$page = max(
    1,
    absint(
        get_query_var(
            'catalog_page',
            1
        )
    )
);
$letter = sanitize_text_field(get_query_var('letter', 'all'));
$letter = urldecode($letter);
$letter = $letter ?: 'all';

$search = sanitize_text_field(get_query_var('search', ''));
$selected_publisher = isset($_GET['publisher_id'])
    ? absint(wp_unslash($_GET['publisher_id']))
    : 0;
$is_series_view = $selected_publisher > 0;
$type = $is_series_view
        ? 'books'
        : 'publishers';

$requested_view = $_GET['publisher_view'] ?? '';

$show_my_series = $is_series_view
    && is_user_logged_in()
    && is_string($requested_view)
    && wp_unslash($requested_view) === 'owned';

/* -----------------------------------------------------------------
 * Renderer
 * ----------------------------------------------------------------- */

 $comic_renderer = new ComicRenderer();

/* -----------------------------------------------------------------
* Fetch data
* ----------------------------------------------------------------- */
 
if ($show_my_series) {
    $data = ['items' => [], 'total' => 0];
} elseif ($is_series_view) {
    $data = $comic_renderer->get_series(
         $selected_publisher,
         $page,
         $per_page,
         $search,
         $letter
     );
     
 } else {

    /*
    * Used by the publisher dropdown.
    */
    $dropdown_data = $comic_renderer->get_publishers(
        '',
        1,
        PHP_INT_MAX,
        'all'
    );
    $dropdown_publishers = $dropdown_data['items'] ?? [];

    $data = $comic_renderer->get_publishers(
        $search,
        $page,
        10,
        $letter,
        false
    );

 }

 // Avoid retaining the initial loading page in a full-page cache.
    if (
        !$is_series_view &&
        empty($data['ready'])
    ) {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }

        nocache_headers();
    }
    
 /* -----------------------------------------------------------------
  * Initial render data
  * ----------------------------------------------------------------- */
 
 $initial_data = [
     'items'            => $data['items'] ?? [],
     'total'            => (int) ($data['total'] ?? 0),
     'type'             => $is_series_view ? 'books' : 'publishers',
     'page'             => $page,
     'per_page'         => (int) ($data['per_page'] ?? $per_page),
     'letter'           => $letter,
     'publisher_id'     => $is_series_view ? $selected_publisher : 0,
     'search'           => $search,
     'is_total_exact'   => $data['is_total_exact'] ?? true,
     'scan_complete'    => $data['scan_complete'] ?? true,
 ];
 
 /*
  * Only request publisher details when a real publisher is selected.
  */
    $publisher_info = [];

    if ($is_series_view) {
        $repository = tcs_inventory_repository();
        $publisher_info = $repository->local_publisher_info(
            $selected_publisher
        );    

        $fresh = $comic_renderer->get_publisher_info(
                $selected_publisher
        );
    
       if (
                is_array($fresh)
                && empty($fresh['error'])
                && (int) ($fresh['id'] ?? 0) === $selected_publisher
                && is_string($fresh['name'] ?? null)
                && trim($fresh['name']) !== ''
        ) {
            $publisher_info = $fresh;
    
            $repository->remember_publisher_identity(
                    $selected_publisher,
                    $fresh['name']
            );
        }   
    }
 
    $publisher_description =
        $comic_renderer->normalize_publisher_description(
            $publisher_info['desc'] ?? ''
        );
    
        $owned_series = [];
        $has_owned_series = false;

    if ($show_my_series && function_exists('tcs_inventory_repository')) {
        $publisher_name = (string) ($publisher_info['name'] ?? '');
        $owned_issues = tcs_inventory_repository()
                ->owned_publisher_records($publisher_name);
        
                $catalog_series_by_id = array_column(
                    $initial_data['items'],
                    null,
                    'series_id'
                );
                
                foreach ($owned_issues as $record) {
                    $series_id = (int) $record['series_id'];
                
                    if ($series_id <= 0) {
                        continue;
                    }
                
                    if (!isset($owned_series[$series_id])) {
                        $catalog_series = $catalog_series_by_id[$series_id] ?? [];
                        $cached_series = get_transient("metron:series:{$series_id}");
                        $cached_series = is_array($cached_series) ? $cached_series : [];
                
                        $owned_series[$series_id] = $record;
                        $owned_series[$series_id]['owned_count'] = 0;
                        $owned_series[$series_id]['year_began'] =
                            $cached_series['year_began'] ?? $catalog_series['year_began'] ?? '';
                        $owned_series[$series_id]['volume'] =
                            $cached_series['volume']
                            ?? $catalog_series['volume']
                            ?? $record['volume']
                            ?? '';
                    }
                
                    ++$owned_series[$series_id]['owned_count'];
                
                    if ($owned_series[$series_id]['cover'] === '' && $record['cover'] !== '') {
                        $owned_series[$series_id]['cover'] = $record['cover'];
                    }
                }
    }   
    
    if (
        $is_series_view
        && !$show_my_series
        && function_exists('tcs_inventory_repository')
    ) {
        $has_owned_series = tcs_inventory_repository()
            ->has_owned_publisher_records(
                (string) ($publisher_info['name'] ?? '')
            );
    }
        
    $series_args = ['publisher_id' => $selected_publisher];

    if ($page > 1) {
        $series_args['page'] = $page;
    }
            
    if ($letter !== '' && $letter !== 'all') {
        $series_args['letter'] = rawurlencode($letter);
    }
            
    if ($search !== '') {
        $series_args['search'] = $search;
    }
            
    $series_url = add_query_arg($series_args, get_permalink());
    $my_issues_url = add_query_arg('publisher_view', 'owned', $series_url);
    
    /*
     * Decode any encoded HTML.
    */
    $publisher_description = html_entity_decode(
        $publisher_description,
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );
    
    /*
     * Insert readable separators before removing HTML.
     */
    $publisher_description = preg_replace(
        [
            '#<br\s*/?>#i',
            '#</p\s*>#i',
            '#</h[1-6]\s*>#i',
            '#</li\s*>#i',
            '#</(?:div|ul|ol)\s*>#i',
        ],
        [
            ' ',
            ' ',
            ': ',
            ' ',
            ' ',
        ],
        $publisher_description
    );
    
    /*
     * Remove all remaining markup.
     */
    $publisher_description = wp_strip_all_tags(
        $publisher_description,
        true
    );
    
    /*
     * Normalize whitespace and remove a trailing separator.
     */
    $publisher_description = preg_replace(
        '/\s+/u',
        ' ',
        $publisher_description
    );
    
    $publisher_description = trim(
        $publisher_description
    );
    
    $publisher_description = rtrim(
        $publisher_description,
        " ;"
    );
    
    if ($publisher_description === '') {
        $publisher_description =
            'No description available.';
    }

/* -----------------------------------------------------------------
 *  Output
 * ----------------------------------------------------------------- */
get_header();
?>

<div class="d-flex flex-column flex-md-row w-100">
    <main class="site-main flex-fill">
        <section id="body-content" class="page-section text-center">

            <!-- BREADCRUMBS -->
            <header class="page-header">
                <nav class="category-breadcrumbs">
                <a href="<?php echo esc_url(get_permalink()); ?>">Publishers</a>
                    <?php if ( ! empty( $publisher_info['name'] ?? '' ) ) : ?>
                        <span class="separator">➤</span>
                        <span class="current-category"><?php echo esc_html( $publisher_info['name'] ); ?></span>
                    <?php endif; ?>
                </nav>
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 w-100">
                    <h1 class="page-title d-flex justify-content-start mb-0">
                        <span><?php the_title(); ?></span>
                    </h1>

                    <?php if (!$show_my_series) : ?>
                        <div class="search-wrapper d-flex justify-content-end ms-md-auto">
                            <input
                                type="text"
                                id="comic-search"
                                value="<?php echo esc_attr($search); ?>"
                                placeholder="<?php echo $is_series_view ? 'Search titles...' : 'Search publishers...'; ?>"
                                aria-label="Search">
                        </div>
                    <?php endif; ?>
                </div>
            </header>

        <?php         
        if ($owned_series || $has_owned_series || $show_my_series) : ?>
            <nav class="nav nav-tabs mb-3" aria-label="Publisher views">
                <a
                    class="nav-link<?php echo $show_my_series ? '' : ' active'; ?>"
                    href="<?php echo esc_url($series_url); ?>"
                    <?php if (!$show_my_series) : ?>aria-current="page"<?php endif; ?>
                >
                    Series
                </a>
                <a
                    class="nav-link<?php echo $show_my_series ? ' active' : ''; ?>"
                    href="<?php echo esc_url($my_issues_url); ?>"
                    data-owned-view-param="publisher_view"
                    <?php if ($show_my_series) : ?>aria-current="page"<?php endif; ?>
                >
                    My Series
                </a>
            </nav>
        <?php
        endif;         

        ?>

            <!-- FILTERS -->
            <div class="page-filters">
                <?php if(!$is_series_view): ?>
                    <select name="publisher_id" id="publisher-select" aria-label="Select Publisher">
                        <option value="">Select a publisher</option>
                        <?php foreach ( $dropdown_publishers as $pub ) : ?>
                            <?php if ( empty( $pub['id'] ) || empty( $pub['name'] ) ) continue; ?>
                            <option value="<?php echo esc_attr( $pub['id'] ); ?>" <?php selected( $selected_publisher, $pub['id'] ); ?>>
                                <?php echo esc_html( $pub['name'] ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <!-- PUBLISHER INFO -->
            <?php if ( $selected_publisher && !empty( $publisher_info ) ) : ?>
                <div class="publisher-info">
                    <div class="publisher-details">
                        <?php if ( ! empty( $publisher_info['image'] ) ) : ?>
                            <img src="<?php echo esc_url( $publisher_info['image'] ); ?>"
                                 alt="<?php echo esc_attr( $publisher_info['name'] ); ?> Logo"
                                 class="publisher-image" loading="lazy">
                        <?php endif; ?>
                        <div class="publisher-description">
                            <h2><?php echo esc_html( $publisher_info['name'] ); ?></h2>
                            <p><strong>Founded:</strong> <?php echo esc_html( $publisher_info['founded'] ?? 'N/A' ); ?></p>
                            <p>
                                <strong>Description:</strong>
                                <?php echo esc_html(
                                    $publisher_description
                                ); ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php
                $letter_url_args = [];

                if ($is_series_view) {
                    $letter_url_args['publisher_id'] = $selected_publisher;
                }

                if ($show_my_series) {
                    $letter_url_args['publisher_view'] = 'owned';
                } else {
                    $letter_url_args['page'] = 1;
                }

                $series_letters = ($is_series_view && !$show_my_series)
                    ? $comic_renderer->get_series_letters($selected_publisher)
                    : ['complete' => false, 'letters' => []];
                ?>
                  
            <!-- LETTER FILTER -->
            <div 
                id="letter-buttons" 
                class="filters letter-filter" 
                style="display: flex;"
                data-publisher-id="<?php echo esc_attr($selected_publisher); ?>"
                data-series-letters="<?php echo esc_attr(wp_json_encode($series_letters)); ?>"  
            >
                    <a                        
                        href="<?php
                            echo esc_url(
                                add_query_arg(
                                    array_merge(
                                        $letter_url_args,
                                        ['letter' => 'all']
                                    ),
                                    get_permalink()
                                )
                            );
                        ?>"
                        class="letter-btn <?php echo $letter === 'all' ? 'active' : ''; ?>"
                        data-letter="all"   
                    >
                        All
                    </a>
                    <?php foreach (range('A', 'Z') as $l) : ?>
                        <a
                            href="<?php
                                echo esc_url(
                                    add_query_arg(
                                        array_merge(
                                            $letter_url_args,
                                            ['letter' => $l]
                                        ),
                                        get_permalink()
                                    )
                                );
                            ?>"
                            class="letter-btn <?php echo $letter === $l ? 'active' : ''; ?>"
                            data-letter="<?php echo esc_attr($l); ?>"
                            <?php if (
                                $is_series_view &&
                                !empty($series_letters['complete']) &&
                                !in_array($l, $series_letters['letters'], true)
                            ) : ?>
                                style="display: none;"
                            <?php endif; ?>
                            >
                            <?php echo esc_html($l); ?>
                        </a>
                    <?php endforeach; ?>
                    <a
                        href="<?php
                            echo esc_url(
                                add_query_arg(
                                    array_merge(
                                        $letter_url_args,
                                        ['letter' => '%23']
                                    ),
                                    get_permalink()
                                )
                            );
                        ?>"
                        class="letter-btn <?php echo $letter === '#' ? 'active' : ''; ?>"
                        data-letter="#"
                        <?php if (
                            $is_series_view &&
                            !empty($series_letters['complete']) &&
                            !in_array('#', $series_letters['letters'], true)
                        ) : ?>
                            style="display: none;"
                        <?php endif; ?>
                        >
                        #
                    </a>
                </div>

            <?php

        if ($show_my_series) :
            $owned_records = $owned_series;
            $selected_letter = strtoupper($letter);
            
                if ($selected_letter !== 'ALL') {
                    $owned_records = array_filter(
                        $owned_records,
                        static function (array $record) use ($selected_letter): bool {
                            $title = trim((string) ($record['title'] ?? ''));
                            $title = preg_replace('/^(The|A|An)\s+/i', '', $title);
                            $first = strtoupper(mb_substr($title, 0, 1));
            
                            if ($selected_letter === '#') {
                                return !ctype_alpha($first);
                            }
            
                            return $first === $selected_letter;
                        }
                    );
                }
            
                $owned_template = 'catalog-owned-series.php';
                
                if ($owned_records) {
                    require __DIR__ . '/parts/catalog-owned-page.php';
                } else {
                    $message = empty($publisher_info['name'])
                        ? 'Publisher details are unavailable locally. Open the Series tab once when the comic service is available to save the publisher mapping.'
                        : 'You have no series from this publisher in your collection.';
                
                    if ($owned_series && !$owned_records && $selected_letter !== 'ALL') {
                        $message = sprintf(
                                'None of your series from this publisher match the “%s” filter.',
                                $selected_letter
                        );
                    }

                    echo '<div id="catalog-owned-issues">'
                        . '<p class="no-results">'
                        . esc_html($message)
                        . '</p></div>';
                }
            ?>
            <?php else: ?>
            
                <!-- RENDER LIST -->
                <?php $comic_renderer->render_template( $initial_data ); ?>

        <?php endif; ?>
        </section>
    </main>
</div>

<?php get_footer(); ?>