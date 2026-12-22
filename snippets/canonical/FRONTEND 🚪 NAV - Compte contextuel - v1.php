<?php
/*
 * FRONTEND 🚪 NAV - Compte contextuel - v1
 * Menus secondaire et mobile : connecté → Déconnexion, déconnecté → Connexion / Inscription / Devenir premium.
 * Masque aussi l’entrée « Futur site » (/?future_site=1) aux visiteurs non connectés.
 */

if (!defined('ABSPATH')) exit;

add_filter('wp_nav_menu_objects', static function ($items, $args) {
    if (!is_array($items)) {
        return $items;
    }

    $location = '';
    if (is_object($args)) {
        if (!empty($args->theme_location)) {
            $location = (string) $args->theme_location;
        } elseif (!empty($args->menu)) {
            if ($args->menu instanceof WP_Term) {
                $location = (string) $args->menu->slug;
            } elseif (is_string($args->menu)) {
                $location = $args->menu;
            }
        }
    }

    $logged_in = is_user_logged_in();

    // Le futur site est réservé aux visiteurs connectés (admin, premium ou paywall).
    if (!$logged_in && in_array($location, array('primary', 'mobile'), true)) {
        $out = array();
        foreach ($items as $item) {
            $url = isset($item->url) ? (string) $item->url : '';
            if (strpos($url, 'future_site=1') !== false) {
                continue;
            }
            $out[] = $item;
        }
        return array_values($out);
    }

    // Visiteur connecté : remplacer Connexion / Inscription / Devenir premium par Déconnexion.
    if ($logged_in && in_array($location, array('secondary', 'mobile'), true)) {
        $login_item = null;
        $remove_ids = array();

        foreach ($items as $item) {
            $title = isset($item->title) ? trim(wp_strip_all_tags((string) $item->title)) : '';
            $url = isset($item->url) ? trim((string) $item->url) : '';
            $is_login = strpos($url, 'wp-login.php') !== false
                && strpos($url, 'action=register') === false
                && strpos($url, 'action=logout') === false;
            $is_register = strpos($url, 'wp-login.php') !== false
                && strpos($url, 'action=register') !== false;
            $is_premium = stripos($title, 'Devenir') !== false
                && (strpos($url, 'ko-fi.com') !== false || strpos($url, 'abonnement') !== false);
            $is_door = ($title === '🚪' && $url === '');

            if ($is_login && $login_item === null) {
                $login_item = $item;
                continue;
            }
            if ($is_login || $is_register || $is_premium || $is_door) {
                $remove_ids[] = (int) $item->ID;
            }
        }

        if ($login_item !== null) {
            $login_item->title = '🚪 Déconnexion';
            $login_item->url = wp_logout_url(home_url('/'));
            $login_item->attr_title = 'Déconnexion';
            $login_item->menu_item_parent = 0;
            $classes = isset($login_item->classes) && is_array($login_item->classes) ? $login_item->classes : array();
            $classes = array_values(array_filter($classes, static function ($class) {
                return $class !== 'menu-item-has-children';
            }));
            $classes[] = 'pkp-account-logout';
            $login_item->classes = array_values(array_unique($classes));
            $login_item->current = false;
            $login_item->current_item_ancestor = false;
            $login_item->current_item_parent = false;
        }

        $out = array();
        foreach ($items as $item) {
            $id = (int) $item->ID;
            if ($login_item !== null && $id === (int) $login_item->ID) {
                $out[] = $login_item;
                continue;
            }
            if (in_array($id, $remove_ids, true)) {
                continue;
            }
            $out[] = $item;
        }
        return array_values($out);
    }

    return $items;
}, 20, 2);
