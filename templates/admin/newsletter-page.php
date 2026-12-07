<?php

if (! defined('ABSPATH')) {
    exit;
}

/** @var WP_Post[] $latest_articles */
/** @var array|null $event */
/** @var WP_Post[] $latest_hotels  */

$title = get_option(
    'epicurisme_newsletter_title',
    'Le Club Epicurisme'
);

$subtitle = get_option(
    'epicurisme_newsletter_subtitle',
    'Le City Guide chic des Epicuriens'
);

$intro_text = get_option(
    'epicurisme_newsletter_intro_text',
    ''
);

$instagram_url = get_option(
    'epicurisme_newsletter_instagram_url',
    ''
);

$status = isset($_GET['newsletter_status'])
    ? sanitize_key(wp_unslash($_GET['newsletter_status']))
    : '';

?>

<div class="wrap">
    <h1>Epicurisme Newsletter</h1>

    <?php if ('settings_saved' === $status) : ?>
        <div class="notice notice-success is-dismissible">
            <p>Newsletter settings saved.</p>
        </div>
    <?php endif; ?>

    <?php if ('email_sent' === $status) : ?>
        <div class="notice notice-success is-dismissible">
            <p>
                Test newsletter sent successfully.
            </p>
        </div>
    <?php endif; ?>

    <?php if ('email_failed' === $status) : ?>
        <div class="notice notice-error is-dismissible">
            <p>
                The test newsletter could not be sent.
            </p>
        </div>
    <?php endif; ?>

    <?php if ('invalid_email' === $status) : ?>
        <div class="notice notice-error is-dismissible">
            <p>Please enter a valid email address.</p>
        </div>
    <?php endif; ?>

    <?php if ('newsletter_ready' === $status) : ?>
        <div class="notice notice-info is-dismissible">
            <p>
                Newsletter sending handler is ready.
                Mailchimp campaign sending is not connected yet.
            </p>
        </div>
    <?php endif; ?>

    <?php if ('campaign_sent' === $status) : ?>
        <div class="notice notice-success is-dismissible">
            <p>
                Newsletter sent successfully via Mailchimp.
            </p>
        </div>
    <?php endif; ?>

    <h2>Newsletter settings</h2>

    <form
        method="post"
        action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input
            type="hidden"
            name="action"
            value="epicurisme_save_newsletter_settings">

        <?php
        wp_nonce_field(
            'epicurisme_save_newsletter_settings',
            'epicurisme_newsletter_settings_nonce'
        );
        ?>

        <table class="form-table">

            <tr>
                <th scope="row">
                    <label for="newsletter-title">
                        Title
                    </label>
                </th>

                <td>
                    <input
                        id="newsletter-title"
                        name="newsletter_title"
                        type="text"
                        class="regular-text"
                        value="<?php echo esc_attr($title); ?>">
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="newsletter-subtitle">
                        Subtitle
                    </label>
                </th>

                <td>
                    <input
                        id="newsletter-subtitle"
                        name="newsletter_subtitle"
                        type="text"
                        class="regular-text"
                        value="<?php echo esc_attr($subtitle); ?>">
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="newsletter-intro">
                        Intro text
                    </label>
                </th>

                <td>
                    <textarea
                        id="newsletter-intro"
                        name="newsletter_intro_text"
                        rows="5"
                        class="large-text"><?php echo esc_textarea($intro_text); ?></textarea>

                    <p class="description">
                        Optional text displayed before the latest articles.
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="newsletter-instagram">
                        Instagram URL
                    </label>
                </th>

                <td>
                    <input
                        id="newsletter-instagram"
                        name="newsletter_instagram_url"
                        type="url"
                        class="regular-text"
                        value="<?php echo esc_url($instagram_url); ?>">
                </td>
            </tr>

        </table>

        <?php submit_button('Save settings'); ?>
    </form>

    <hr>

    <h2>Send newsletter</h2>

    <p>
        The newsletter will be sent to subscribers
        from the Mailchimp audience.
    </p>

    <form
        method="post"
        action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

        <input
            type="hidden"
            name="action"
            value="epicurisme_send_newsletter">

        <?php
        wp_nonce_field(
            'epicurisme_send_newsletter',
            'epicurisme_send_newsletter_nonce'
        );
        ?>

        <table class="form-table">
            <tr>
                <th scope="row">
                    Audience
                </th>

                <td>
                    <strong>Newsletters</strong>
                </td>
            </tr>

            <tr>
                <th scope="row">Articles</th>

                <td>
                    <fieldset id="newsletter-articles">

                        <?php foreach ($latest_articles as $index => $article) : ?>
                            <label style="display:block; margin-bottom:12px;">
                                <input
                                    type="checkbox"
                                    name="newsletter_articles[]"
                                    value="<?php echo esc_attr($article->ID); ?>"
                                    class="newsletter-article-checkbox"
                                    <?php checked($index < 5); ?>>

                                <?php echo esc_html(get_the_title($article->ID)); ?>
                            </label>
                        <?php endforeach; ?>

                    </fieldset>

                    <p class="description">
                        <?php if (!empty($latest_hotels)) : ?>
                            Select up to 6 articles and hotels in total.
                        <?php else : ?>
                            Select up to 6 articles.
                        <?php endif; ?>

                        <strong>
                            <span id="newsletter-article-count">0</span>/6
                        </strong>
                    </p>
                </td>
            </tr>

            <?php if (!empty($latest_hotels)) : ?>

                <tr>
                    <th scope="row">Guide des hôtels</th>

                    <td>
                        <fieldset id="newsletter-hotels">

                            <?php foreach ($latest_hotels as $hotel) : ?>

                                <label style="display:block; margin-bottom:12px;">
                                    <input
                                        type="checkbox"
                                        name="newsletter_hotels[]"
                                        value="<?php echo esc_attr($hotel->ID); ?>"
                                        class="newsletter-hotel-checkbox">

                                    <?php echo esc_html(get_the_title($hotel->ID)); ?>
                                </label>

                            <?php endforeach; ?>

                        </fieldset>

                        <p class="description">
                            Hotels and articles share the same selection limit.
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            <tr>
                <th scope="row">
                    Event
                </th>

                <td>
                    <?php if (! empty($event)) : ?>

                        <label>
                            <input
                                type="checkbox"
                                name="include_event"
                                value="1"
                                checked>

                            Ajouter le dernier événement
                        </label>

                        <p>
                            <strong>
                                <?php echo esc_html($event['title']); ?>
                            </strong>

                            <?php if (! empty($event['date'])) : ?>
                                <br>

                                <?php
                                echo esc_html(
                                    date_i18n(
                                        'd/m/Y',
                                        strtotime($event['date'])
                                    )
                                );
                                ?>
                            <?php endif; ?>
                        </p>

                    <?php else : ?>

                        <span>No published event found.</span>

                    <?php endif; ?>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    Magazine
                </th>

                <td>
                    <label for="include_magazine">
                        <input
                            type="checkbox"
                            id="include_magazine"
                            name="include_magazine"
                            value="1">

                        Include Tome 2 – Christmas gift
                    </label>

                    <p class="description">
                        Display the magazine gift block in the newsletter.
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    From
                </th>

                <td>
                    Le Club Epicurisme
                    &lt;newsletter@epicurisme-mag.com&gt;
                </td>
            </tr>
        </table>
        <div style="display:flex; align-items:center; gap:12px; margin-top:20px;">

            <button
                type="submit"
                name="newsletter_preview"
                value="1"
                id="newsletter-preview-button"
                class="button button-secondary"
                formtarget="_blank">
                Preview newsletter
            </button>

            <button
                type="submit"
                id="newsletter-send-button"
                class="button button-primary"
                onclick="return confirm('Envoyer cette newsletter à tous les abonnés Mailchimp ?');">
                Send newsletter
            </button>

        </div>
    </form>

    <hr>

    <!-- <h2>Send test newsletter</h2>

        <form
            method="post"
            action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input
                type="hidden"
                name="action"
                value="epicurisme_send_test_newsletter">

            <?php
            wp_nonce_field(
                'epicurisme_send_test_newsletter',
                'epicurisme_newsletter_nonce'
            );
            ?>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="test-email">
                            Test email
                        </label>
                    </th>

                    <td>
                        <input
                            id="test-email"
                            name="test_email"
                            type="email"
                            class="regular-text"
                            required>
                    </td>
                </tr>
            </table>

            <?php submit_button('Send test email'); ?>
        </form> -->

    <script>
        document.addEventListener('DOMContentLoaded', () => {

            const MAX_SELECTION = 6;

            const checkboxes = [
                ...document.querySelectorAll(
                    '.newsletter-article-checkbox, .newsletter-hotel-checkbox'
                )
            ];

            const counter = document.getElementById(
                'newsletter-article-count'
            );

            const previewButton = document.getElementById(
                'newsletter-preview-button'
            );

            const sendButton = document.getElementById(
                'newsletter-send-button'
            );

            const updateSelection = () => {

                const selectedCount = checkboxes.filter(
                    checkbox => checkbox.checked
                ).length;

                counter.textContent = selectedCount;

                checkboxes.forEach(checkbox => {
                    checkbox.disabled = !checkbox.checked &&
                        selectedCount >= MAX_SELECTION;
                });

                const noContentSelected = selectedCount === 0;

                previewButton.disabled = noContentSelected;
                sendButton.disabled = noContentSelected;
            };

            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSelection);
            });

            updateSelection();
        });
    </script>
</div>