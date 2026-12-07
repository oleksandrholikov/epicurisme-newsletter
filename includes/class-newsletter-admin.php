<?php

if (!defined('ABSPATH')) {
    exit;
}

class Epicurisme_Newsletter_Admin
{
    public function __construct()
    {
        add_action(
            'admin_menu',
            array($this, 'register_admin_menu')
        );

        add_action(
            'admin_post_epicurisme_send_test_newsletter',
            array($this, 'handle_send_test_newsletter')
        );

        add_action(
            'admin_post_epicurisme_send_newsletter',
            array($this, 'handle_send_newsletter')
        );

        add_action(
            'admin_post_epicurisme_save_newsletter_settings',
            array($this, 'handle_save_newsletter_settings')
        );
    }

    public function register_admin_menu()
    {
        add_menu_page(
            'Epicurisme Newsletter',
            'Newsletter',
            'manage_options',
            'epicurisme-newsletter',
            array($this, 'render_admin_page'),
            'dashicons-email-alt',
            30
        );
    }

    public function render_admin_page()
    {
        $posts_service = new Epicurisme_Newsletter_Posts();

        $latest_articles = $posts_service->get_latest_posts(10)->posts;

        $latest_hotels = post_type_exists('hotel')
            ? $posts_service->get_latest_hotels(5)->posts
            : [];

        $event = $posts_service->get_newsletter_event();

        require EPICURISME_NEWSLETTER_PATH
            . 'templates/admin/newsletter-page.php';
    }

    public function handle_send_test_newsletter()
    {

        if (! current_user_can('manage_options')) {
            wp_die('You are not allowed to perform this action.');
        }

        check_admin_referer(
            'epicurisme_send_test_newsletter',
            'epicurisme_newsletter_nonce'
        );

        $email = isset($_POST['test_email'])
            ? sanitize_email(wp_unslash($_POST['test_email']))
            : '';

        if (! is_email($email)) {
            wp_safe_redirect(
                add_query_arg(
                    'newsletter_status',
                    'invalid_email',
                    admin_url('admin.php?page=epicurisme-newsletter')
                )
            );

            exit;
        }

        $posts_service = new Epicurisme_Newsletter_Posts();

        $newsletter_posts = $posts_service->get_newsletter_posts(5);

        $event = $posts_service->get_newsletter_event();

        $mailer = new Epicurisme_Newsletter_Mailer();

        $sent = $mailer->send_test(
            $email,
            $newsletter_posts,
            $event
        );

        $status = $sent
            ? 'email_sent'
            : 'email_failed';

        wp_safe_redirect(
            add_query_arg(
                'newsletter_status',
                $status,
                admin_url('admin.php?page=epicurisme-newsletter')
            )
        );

        exit;
    }

    public function handle_save_newsletter_settings()
    {

        if (! current_user_can('manage_options')) {
            wp_die('You are not allowed to perform this action.');
        }

        check_admin_referer(
            'epicurisme_save_newsletter_settings',
            'epicurisme_newsletter_settings_nonce'
        );

        $title = isset($_POST['newsletter_title'])
            ? sanitize_text_field(
                wp_unslash($_POST['newsletter_title'])
            )
            : '';

        $subtitle = isset($_POST['newsletter_subtitle'])
            ? sanitize_text_field(
                wp_unslash($_POST['newsletter_subtitle'])
            )
            : '';

        $intro_text = isset($_POST['newsletter_intro_text'])
            ? sanitize_textarea_field(
                wp_unslash($_POST['newsletter_intro_text'])
            )
            : '';

        $instagram_url = isset($_POST['newsletter_instagram_url'])
            ? esc_url_raw(
                wp_unslash($_POST['newsletter_instagram_url'])
            )
            : '';

        update_option(
            'epicurisme_newsletter_title',
            $title
        );

        update_option(
            'epicurisme_newsletter_subtitle',
            $subtitle
        );

        update_option(
            'epicurisme_newsletter_intro_text',
            $intro_text
        );

        update_option(
            'epicurisme_newsletter_instagram_url',
            $instagram_url
        );

        wp_safe_redirect(
            add_query_arg(
                'newsletter_status',
                'settings_saved',
                admin_url('admin.php?page=epicurisme-newsletter')
            )
        );

        exit;
    }

    public function handle_send_newsletter()
    {

        if (! current_user_can('manage_options')) {
            wp_die('You are not allowed to perform this action.');
        }

        check_admin_referer(
            'epicurisme_send_newsletter',
            'epicurisme_send_newsletter_nonce'
        );

        $posts_service = new Epicurisme_Newsletter_Posts();

        // Selected articles
        $article_ids = isset($_POST['newsletter_articles'])
            && is_array($_POST['newsletter_articles'])
            ? array_map(
                'absint',
                wp_unslash($_POST['newsletter_articles'])
            )
            : array();

        // Selected hotels
        $hotel_ids = isset($_POST['newsletter_hotels'])
            && is_array($_POST['newsletter_hotels'])
            ? array_map(
                'absint',
                wp_unslash($_POST['newsletter_hotels'])
            )
            : array();

        // Shared selection limit
        $total_selected = count($article_ids) + count($hotel_ids);

        if (
            $total_selected < 1 ||
            $total_selected > 6 ||
            count($hotel_ids) > 5 ||
            count(array_unique($article_ids)) !== count($article_ids) ||
            count(array_unique($hotel_ids)) !== count($hotel_ids)
        ) {
            wp_die('Please select between 1 and 6 unique articles and hotels in total.');
        }

        // Prepare articles
        $newsletter_posts = $posts_service->get_newsletter_posts_by_ids(
            $article_ids
        );

        if (count($newsletter_posts) !== count($article_ids)) {
            wp_die('Invalid article selection. Please reload the page.');
        }

        // Prepare hotels
        $newsletter_hotels = $posts_service->get_newsletter_hotels_by_ids(
            $hotel_ids
        );

        if (count($newsletter_hotels) !== count($hotel_ids)) {
            wp_die('Invalid hotel selection. Please reload the page.');
        }

        $include_event = isset($_POST['include_event']);

        $include_magazine = isset($_POST['include_magazine']);

        $event = $include_event
            ? $posts_service->get_newsletter_event()
            : array();

        $mailer = new Epicurisme_Newsletter_Mailer();

        $html = $mailer->render_template(
            $newsletter_posts,
            $event,
            $newsletter_hotels,
            $include_magazine
        );

        if (isset($_POST['newsletter_preview'])) {
            nocache_headers();

            header(
                'Content-Type: text/html; charset=' .
                    get_bloginfo('charset')
            );

            echo $html;
            exit;
        }

        $mailchimp = new Epicurisme_Mailchimp_Service();

        $campaign_title = 'Epicurisme Mag — Les derniers articles';
        $campaign_preview = 'Découvrez les dernières actualités Epicurisme Mag.';

        if (!empty($newsletter_hotels)) {
            if (!empty($newsletter_posts)) {
                $campaign_title = 'Epicurisme Mag — Articles et Guide des hôtels';
                $campaign_preview = 'Découvrez nos derniers articles et notre sélection d’hôtels.';
            } else {
                $campaign_title = 'Epicurisme Mag — Le Guide des hôtels';
                $campaign_preview = 'Découvrez notre sélection d’hôtels.';
            }
        }

        $campaign = $mailchimp->create_campaign(
            $campaign_title,
            $campaign_preview
        );

        if (is_wp_error($campaign)) {
            wp_die(
                esc_html(
                    $campaign->get_error_message()
                )
            );
        }

        $campaign_id = $campaign['id'] ?? '';

        if (empty($campaign_id)) {
            wp_die('Mailchimp campaign ID is missing.');
        }

        $content = $mailchimp->set_campaign_content(
            $campaign_id,
            $html
        );

        if (is_wp_error($content)) {
            wp_die(
                esc_html(
                    $content->get_error_message()
                )
            );
        }

        $send = $mailchimp->send_campaign($campaign_id);

        if (is_wp_error($send)) {
            wp_die(
                esc_html(
                    $send->get_error_message()
                )
            );
        }

        wp_safe_redirect(
            add_query_arg(
                array(
                    'newsletter_status' => 'campaign_sent',
                    'campaign_id'       => sanitize_text_field($campaign_id),
                ),
                admin_url('admin.php?page=epicurisme-newsletter')
            )
        );

        exit;
    }
}
