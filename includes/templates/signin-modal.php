<?php
defined('ABSPATH') || exit;
if (is_user_logged_in()) {
    return;
}
?>
<div class="modal fade tcs-signin-modal" id="tcs-signin-modal" tabindex="-1" aria-labelledby="tcs-signin-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="tcs-signin-title">Sign In</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close sign-in window"></button>
            </div>
            <div class="modal-body">
                <p class="tcs-signin-intro">Sign in to manage your collection and wishlist.</p>
                <form name="tcs-signin-form" id="tcs-signin-form"
                    action="<?php echo esc_url(home_url('/login/')); ?>" method="post">

                    <p class="login-username">
                        <label for="tcs-signin-username">Username or registered email address</label>
                        <input type="text" name="log" id="tcs-signin-username"
                            class="input" size="20" autocomplete="username"
                            autocapitalize="none" spellcheck="false" required>
                    </p>

                    <p class="login-password">
                        <label for="tcs-signin-password">Password</label>
                        <input type="password" name="pwd" id="tcs-signin-password"
                            class="input" size="20" autocomplete="current-password" required>
                    </p>

                    <p class="login-remember">
                        <label for="tcs-signin-remember">
                            <input name="rememberme" type="checkbox"
                                id="tcs-signin-remember" value="forever">
                            Remember me
                        </label>
                    </p>

                    <p class="login-submit">
                        <input type="submit" name="wp-submit" id="tcs-signin-submit"
                            class="button button-primary" value="Sign In">
                        <input type="hidden" name="redirect_to"
                            value="<?php echo esc_url(home_url('/my-collection/')); ?>">
                        <?php wp_nonce_field('tcs_login_page', 'tcs_login_nonce', false); ?>
                    </p>
                </form>
                <div class="tcs-signin-links">
                    <a href="<?php echo esc_url(wp_lostpassword_url()); ?>">Forgot your password?</a>
                    <a href="<?php echo esc_url(home_url('/register/')); ?>">Create an account</a>
                    <a href="<?php echo esc_url(home_url('/register/')); ?>">Resend verification email</a>
                </div>
            </div>
        </div>
    </div>
</div>
