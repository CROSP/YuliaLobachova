<?php get_header(); ?>

    <section class="section-done not-found">
        <div class="container">
            <div class="done">
                <h1 class="h">404</h1>
                <div class="p">
                    The requested page was not found, please visit <a href="<?php echo home_url(); ?>">our main page</a>
                    to discover luxury wedding dresses!
                </div>
                <div class="button-wrapp">
                    <a href="<?php echo home_url(); ?>"
                       class="button button--dark-filled"><span>Home Page</span></a>
                </div>
            </div>
        </div>
    </section>

<?php get_footer(); ?>