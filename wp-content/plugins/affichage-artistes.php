<?php
/**
 * @author Tristan
 * @version 1
 */
/*
Plugin Name: Affichage artistes
Plugin URI: http://wordpress.org/plugins/affichage-artistes/
Description: Une extention d'affichage des artistes inscrits dans la base de données.
Author: Tristan Rodriguez
Version: 1.7.2
Author URI: ?
Text Domain: affichage-artistes
*/


if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function afficher_liste_artistes_shortcode() {
    global $wpdb;

    // Active l'affichage des erreurs SQL uniquement pour le débogage
    $wpdb->show_errors();

    // Nom exact de ta table (sans $wpdb->prefix puisqu'elle s'appelle 'artistes')
    $nom_table = 'wp_artistes'; 

    $artistes = $wpdb->get_results( "SELECT id, name FROM $nom_table" );

    if ( empty( $artistes ) ) {
        return '<p>Aucun artiste trouvé dans la table "' . esc_html( $nom_table ) . '".</p>';
    }

    ob_start();
    ?>
    <div class="liste-artistes-container">
        <ul>
            <?php foreach ( $artistes as $artiste ) : ?>
                <li>
                    <strong>#<?php echo esc_html( $artiste->id ); ?></strong> - 
                    <?php echo esc_html( $artiste->name ); ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode( 'liste_artistes', 'afficher_liste_artistes_shortcode' );
