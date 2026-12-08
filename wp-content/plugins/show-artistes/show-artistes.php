<?php
/**
 * @author Tristan
 * @version 1
 */
/*
Plugin Name: Show artistes
Plugin URI: http://wordpress.org/plugins/show-artistes/
Description: Une extention d'affichage des artistes inscrits dans la base de données.
Author: Tristan Rodriguez
Version: 1.7.2
Author URI: ?
Text Domain: show-artistes
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Chargement de la feuille de style CSS du plugin
function show_artistes_enqueue_styles() {
    wp_enqueue_style( 
        'show-artistes-style', 
        plugin_dir_url( __FILE__ ) . 'style.css' 
    );
}
add_action( 'wp_enqueue_scripts', 'show_artistes_enqueue_styles' );

// 2. Shortcode [show_artistes] pour la mise en page
function show_artistes_shortcode() {
    global $wpdb;
    $nom_table = $wpdb->prefix . 'artistes';

    $artistes = $wpdb->get_results( "SELECT id, name, photo FROM $nom_table" );

    if ( empty( $artistes ) ) {
        return '<p>Aucun artiste à afficher.</p>';
    }

    ob_start();
    ?>
    <div class="artistes-grid">
        <?php foreach ( $artistes as $artiste ) : ?>
            <div class="artiste-card">
                <div class="artiste-photo-wrapper">
                    <?php if ( ! empty( $artiste->photo ) ) : ?>
                        <img src="<?php echo esc_url( $artiste->photo ); ?>" alt="<?php echo esc_attr( $artiste->name ); ?>">
                    <?php else : ?>
                        <img src="https://placeholder.com" alt="Sans photo">
                    <?php endif; ?>
                </div>
                <div class="artiste-info">
                    <h3 class="artiste-name"><?php echo esc_html( $artiste->name ); ?></h3>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'show_artistes', 'show_artistes_shortcode' );

// 3. Shortcode [form_artiste] pour ajouter un artiste en BDD
function show_artistes_form_shortcode() {
    global $wpdb;
    $nom_table = $wpdb->prefix . 'artistes';
    $message = '';

    // Traitement du formulaire lors de la soumission
    if ( isset( $_POST['submit_artiste'] ) ) {

        // Vérification de sécurité (Nonce WordPress)
        if ( ! isset( $_POST['artiste_nonce'] ) || ! wp_verify_nonce( $_POST['artiste_nonce'], 'ajouter_artiste_action' ) ) {
            return '<p style="color:red;">Erreur de sécurité. Veuillez réessayer.</p>';
        }

        // Nettoyage du nom saisi
        $name = sanitize_text_field( $_POST['artiste_name'] );
        $photo_url = '';

        // Gestion de l'upload de la photo vers la bibliothèque WordPress
        if ( ! empty( $_FILES['artiste_photo']['name'] ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );

            // Upload le fichier et l'ajoute aux médias WordPress
            $attachment_id = media_handle_upload( 'artiste_photo', 0 );

            if ( is_wp_error( $attachment_id ) ) {
                $message = '<p class="form-msg error">Erreur lors de l\'envoi de l\'image : ' . esc_html( $attachment_id->get_error_message() ) . '</p>';
            } else {
                // Récupère l'URL publique de l'image uploadée
                $photo_url = wp_get_attachment_url( $attachment_id );
            }
        }

        // Insertion en base de données si le nom n'est pas vide et qu'il n'y a pas d'erreur d'image
        if ( ! empty( $name ) && empty( $message ) ) {
            $resultat = $wpdb->insert(
                $nom_table,
                array(
                    'name'  => $name,
                    'photo' => $photo_url,
                ),
                array( '%s', '%s' ) // Format des données : %s = string (chaîne de caractères)
            );

            if ( $resultat !== false ) {
                $message = '<p class="form-msg success">L\'artiste <strong>' . esc_html( $name ) . '</strong> a bien été ajouté !</p>';
            } else {
                $message = '<p class="form-msg error">Erreur lors de l\'enregistrement en base de données.</p>';
            }
        } elseif ( empty( $name ) ) {
            $message = '<p class="form-msg error">Le nom de l\'artiste est obligatoire.</p>';
        }
    }

    // Affichage du formulaire HTML
    ob_start();
    ?>
    <div class="artiste-form-wrapper">
        <?php echo $message; ?>

        <!-- enctype="multipart/form-data" est OBLIGATOIRE pour envoyer un fichier -->
        <form method="POST" enctype="multipart/form-data" class="artiste-form">
            <?php wp_nonce_field( 'ajouter_artiste_action', 'artiste_nonce' ); ?>

            <div class="form-group">
                <label for="artiste_name">Nom de l'artiste *</label>
                <input type="text" id="artiste_name" name="artiste_name" required placeholder="Ex: Stromae">
            </div>

            <div class="form-group">
                <label for="artiste_photo">Photo de l'artiste</label>
                <input type="file" id="artiste_photo" name="artiste_photo" accept="image/*">
            </div>

            <button type="submit" name="submit_artiste" class="btn-submit">Enregistrer l'artiste</button>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'form_artiste', 'show_artistes_form_shortcode' );


