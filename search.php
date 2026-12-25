<?php get_header(); ?>

<div class="d-flex flex-column flex-md-row w-100">

    <main class="site-main flex-fill">
        <section id="body-content" class="body-section search-results-layout">
            <header class="page-header">
                <h1 class="page-title">
                    Search results for:
                    <span>
                        <?php echo esc_html(get_search_query(false)); ?>
                    </span>
                </h1>
            </header>

            <header class="search-section-header">
                <h2 class="search-section-heading">
                    CollectibleSpot Listings
                </h2>

                <span class="search-result-count">
                    <?php echo esc_html(
                        number_format_i18n($wp_query->found_posts)
                    ); ?>
                    <?php echo $wp_query->found_posts == 1
                        ? 'result'
                        : 'results'; ?>
                </span>
            </header>

            <?php if (have_posts()) : ?>
                <div class="search-posts">
                    <?php while (have_posts()) : the_post(); 
                        
                        $ebay_price = get_post_meta(get_the_ID(), 'ebay_price', true);
                        $buy_now_price = get_post_meta(get_the_ID(), 'ebay_buy_now_price', true);   
                        
                        $is_buy_it_now = filter_var(
                            get_post_meta(get_the_ID(), 'is_buy_it_now', true),
                            FILTER_VALIDATE_BOOLEAN
                        );
                        
                        $has_listing_type = metadata_exists(
                            'post',
                            get_the_ID(),
                            'is_buy_it_now'
                        );
        
                        if($buy_now_price || $ebay_price) {
                            $url = get_post_meta(get_the_ID(), 'ebay_url', true);
                        } else {
                            $discogs_price = get_post_meta(get_the_ID(), 'discogs_price', true);                
                            $url = get_post_meta(get_the_ID(), 'discogs_url', true);
                        }
        
        
                    ?>
                        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                            <div class="entry-wrapper">
                                <?php if (has_post_thumbnail()) : ?>
                                    <div class="entry-thumbnail">
                                        <a href="<?php the_permalink(); ?>">
                                            <?php the_post_thumbnail('medium'); ?>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <div class="entry-content">
                                    <header class="entry-header">
                                        <?php the_title('<h2 class="entry-title"><a href="' . esc_url(get_permalink()) . '" rel="bookmark">', '</a></h2>'); ?>
                                    </header>

                                    <div class="entry-summary">
                                        <?php the_excerpt(); ?>                                   
                                    </div>
                   
                                    <?php if ($url): ?>
                                    <div class="entry-actions">
                                        <a href="<?= esc_url($url) ?>" class="btn btn-primary comic-bubble" target="_blank">
                                            <?php 
                                                if ($buy_now_price || $ebay_price) {
                                                    if (!$has_listing_type) {
                                                        echo 'View on eBay';
                                                    } elseif ($is_buy_it_now) {
                                                        echo 'Buy on eBay';
                                                    } else {
                                                        echo 'Bid Now';
                                                    }
                                                } else {
                                                    echo 'Buy on Discogs';
                                                }
                                            ?>
                                        </a>
                                        <a href="<?= the_permalink(); ?>" class="btn btn-secondary">View Details</a>
                                    </div>
                                    <?php endif; ?>  
                                </div>                              
                            </div>
                        </article>
                    <?php endwhile; ?>
                    
                    <?php if ($wp_query->max_num_pages > 1) : ?>

                        <div class="nav text-center justify-content-center py-4">
                            <?php
                            collectibles_posts_pagination([
                                'mid_size'           => 2,
                                'prev_text'          => __('« Previous'),
                                'next_text'          => __('Next »'),
                                'screen_reader_text' => __('Posts navigation'),
                                'aria_label'         => __('Posts'),
                                'class'              => 'pagination',
                            ]);
                            ?>
                        </div>

                    <?php endif; ?>                  
                </div>
            <?php else : ?>
                <article class="no-results not-found">

                    <div class="no-results-icon" aria-hidden="true">
                        <i class="bi bi-search"></i>
                    </div>

                    <h3>No matching CollectibleSpot listings</h3>

                    <p>
                        Try another keyword<?php if (
                            shortcode_exists('ebay_item_form') &&
                            mb_strlen(trim(get_search_query(false))) >= 3
                        ) : ?> or explore the live eBay listings below<?php endif; ?>.
                    </p>

                    <?php get_search_form(); ?>

                </article>
            <?php endif; ?>   
            
            <?php if (
                shortcode_exists('ebay_item_form') &&
                mb_strlen(trim(get_search_query(false))) >= 3
            ) : ?>

                <div class="marketplace-search-results">
                    <?php echo do_shortcode(
                        '[ebay_item_form mode="search"]'
                    ); ?>
                </div>

            <?php endif; ?>
        </section>    
    </main>

</div>

<?php get_footer(); ?>
