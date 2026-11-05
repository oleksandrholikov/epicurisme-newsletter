<?php
if (!defined('ABSPATH')) {
    exit;
}

class Epicurisme_Newsletter_Posts
{
    public function get_latest_posts($limit = 5)
    {
        return new WP_Query(
            array(
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => $limit,
                'orderby' => 'date',
                'order' => 'DESC',
            )
        );
    }

    public function get_latest_event($limit = 1)
    {
        return new WP_Query(
            array(
                'post_type'      => 'event',
                'posts_per_page' => $limit,
                'post_status'    => 'publish',
                'meta_key'       => '_event_date',
                'orderby'        => 'meta_value',
                'order'          => 'DESC',
            )
        );
    }

    private function get_post_category($post_id)
    {
        $categories = get_the_category($post_id);

        if (empty($categories)) {
            return '';
        }

        foreach ($categories as $category) {
            if (0 !== (int)$category->parent) {
                return $category->name;
            }
        }
        return $categories[0]->name;
    }

    public function get_newsletter_posts($limit = 5)
    {
        $query = $this->get_latest_posts($limit);

        return $this->format_newsletter_posts($query->posts);
    }

    public function get_newsletter_posts_by_ids($ids)
    {
        $ids = array_values(array_unique(array_map('absint', $ids)));

        if (empty($ids) || count($ids) > 5) {
            return array();
        }

        $allowed_query = $this->get_latest_posts(10);

        $allowed_ids = array_map(
            'intval',
            wp_list_pluck($allowed_query->posts, 'ID')
        );

        foreach ($ids as $id) {
            if (!in_array($id, $allowed_ids, true)) {
                return array();
            }
        }

        $posts = get_posts(array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'post__in'       => $ids,
            'orderby'        => 'post__in',
            'posts_per_page' => 5,
        ));

        if (count($posts) !== count($ids)) {
            return array();
        }

        return $this->format_newsletter_posts($posts);
    }

    private function format_newsletter_posts($posts)
    {
        $formatted = array();

        foreach ($posts as $post) {
            $image = get_the_post_thumbnail_url($post->ID, 'large');

            if (!$image) {
                $image = EPICURISME_NEWSLETTER_URL
                    . 'assets/images/default-article.webp';
            }

            $formatted[] = array(
                'title' => html_entity_decode(
                    get_the_title($post->ID),
                    ENT_QUOTES,
                    'UTF-8'
                ),
                'url'      => get_permalink($post->ID),
                'image'    => $image,
                'category' => $this->get_post_category($post->ID),
            );
        }

        return $formatted;
    }

    public function get_newsletter_event()
    {
        $query = $this->get_latest_event(1);

        if (empty($query->posts)) {
            return array();
        }

        $post = $query->posts[0];

        $image = get_the_post_thumbnail_url($post->ID, 'large');

        if (! $image) {
            $image = EPICURISME_NEWSLETTER_URL
                . 'assets/images/default-article.webp';
        }

        return array(
            'title' => html_entity_decode(
                get_the_title($post->ID),
                ENT_QUOTES,
                'UTF-8'
            ),
            'url'   => get_permalink($post->ID),
            'image' => $image,
            'date'  => get_post_meta($post->ID, '_event_date', true),
        );
    }
}
