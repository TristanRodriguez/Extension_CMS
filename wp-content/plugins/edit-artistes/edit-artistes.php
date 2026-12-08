<?php
/**
 * Plugin Name: Edit Artistes
 * Description: Interface d'administration (CRUD) pour ajouter, modifier et supprimer des artistes.
 * Version: 1.0
 * Author: Ton Nom
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Création de l'onglet "Artistes" dans le menu gauche du Back-Office
function edit_artistes_admin_menu() {
    add_menu_page(
        'Gestion des Artistes',     // Titre de la page
        'Artistes',                 // Texte du menu
        'manage_options',           // Droits requis (Admin)
        'edit-artistes-admin',      // Slug de la page
        'edit_artistes_admin_page', // Fonction d'affichage
        'dashicons-format-audio',   // Icône
        25                          // Position
    );
}
add_action( 'admin_menu', 'edit_artistes_admin_menu' );

// 2. Affichage et traitement du CRUD dans le Back-Office
function edit_artistes_admin_page() {
    global $wpdb;
    $nom_table = $wpdb->prefix . 'artistes';
    $message = '';

    // --- ACTION : SUPPRIMER ---
    if ( isset( $_GET['action'] ) && $_GET['action'] === 'delete' && isset( $_GET['id'] ) ) {
        $id_delete = intval( $_GET['id'] );
        
        if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( $_GET['_wpnonce'], 'delete_artiste_' . $id_delete ) ) {
            $wpdb->delete( $nom_table, array( 'id' => $id_delete ), array( '%d' ) );
            $message = '<div class="notice notice-success is-dismissible"><p>Artiste supprimé avec succès.</p></div>';
        }
    }

    // --- ACTION : AJOUTER OU MODIFIER ---
    if ( isset( $_POST['save_artiste'] ) ) {
        if ( ! isset( $_POST['artiste_nonce'] ) || ! wp_verify_nonce( $_POST['artiste_nonce'], 'save_artiste_action' ) ) {
            wp_die( 'Erreur de sécurité.' );
        }

        $id_edit   = isset( $_POST['artiste_id'] ) ? intval( $_POST['artiste_id'] ) : 0;
        $name      = sanitize_text_field( $_POST['artiste_name'] );
        $photo_url = sanitize_text_field( $_POST['existing_photo'] );

        if ( ! empty( $_FILES['artiste_photo']['name'] ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            require_once( ABSPATH . 'wp-admin/includes/image.php' );
            require_once( ABSPATH . 'wp-admin/includes/media.php' );

            $attachment_id = media_handle_upload( 'artiste_photo', 0 );
            if ( ! is_wp_error( $attachment_id ) ) {
                $photo_url = wp_get_attachment_url( $attachment_id );
            }
        }

        if ( ! empty( $name ) ) {
            if ( $id_edit > 0 ) {
                $wpdb->update(
                    $nom_table,
                    array( 'name' => $name, 'photo' => $photo_url ),
                    array( 'id' => $id_edit ),
                    array( '%s', '%s' ),
                    array( '%d' )
                );
                $message = '<div class="notice notice-success is-dismissible"><p>Artiste mis à jour !</p></div>';
            } else {
                $wpdb->insert(
                    $nom_table,
                    array( 'name' => $name, 'photo' => $photo_url ),
                    array( '%s', '%s' )
                );
                $message = '<div class="notice notice-success is-dismissible"><p>Nouvel artiste ajouté !</p></div>';
            }
        }
    }

    // --- RÉCUPÉRATION D'UN ARTISTE À MODIFIER ---
    $artiste_to_edit = null;
    if ( isset( $_GET['action'] ) && $_GET['action'] === 'edit' && isset( $_GET['id'] ) ) {
        $id_edit = intval( $_GET['id'] );
        $artiste_to_edit = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $nom_table WHERE id = %d", $id_edit ) );
    }

    // --- LISTE DE TOUS LES ARTISTES ---
    $artistes = $wpdb->get_results( "SELECT * FROM $nom_table ORDER BY id DESC" );
    ?>

    <div class="wrap">
        <h1 class="wp-heading-inline">Gestion des Artistes</h1>
        <hr class="wp-header-end">

        <?php echo $message; ?>

        <div style="display: flex; gap: 30px; margin-top: 20px; flex-wrap: wrap;">
            
            <!-- COLONNE GAUCHE : FORMULAIRE -->
            <div style="flex: 1; min-width: 300px; max-width: 400px; background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
                <h2><?php echo $artiste_to_edit ? 'Modifier l\'artiste' : 'Ajouter un nouvel artiste'; ?></h2>
                
                <form method="POST" enctype="multipart/form-data" action="?page=edit-artistes-admin">
                    <?php wp_nonce_field( 'save_artiste_action', 'artiste_nonce' ); ?>
                    
                    <input type="hidden" name="artiste_id" value="<?php echo $artiste_to_edit ? esc_attr( $artiste_to_edit->id ) : 0; ?>">
                    <input type="hidden" name="existing_photo" value="<?php echo $artiste_to_edit ? esc_attr( $artiste_to_edit->photo ) : ''; ?>">

                    <p>
                        <label for="artiste_name"><strong>Nom de l'artiste *</strong></label><br>
                        <input type="text" id="artiste_name" name="artiste_name" class="regular-text" style="width:100%;" required 
                               value="<?php echo $artiste_to_edit ? esc_attr( $artiste_to_edit->name ) : ''; ?>">
                    </p>

                    <p>
                        <label for="artiste_photo"><strong>Photo de l'artiste</strong></label><br>
                        <?php if ( $artiste_to_edit && ! empty( $artiste_to_edit->photo ) ) { ?>
                            <img src="<?php echo esc_url( $artiste_to_edit->photo ); ?>" style="width: 80px; height: 80px; object-fit: cover; display: block; margin: 8px 0; border-radius: 4px;">
                        <?php } ?>
                        <input type="file" id="artiste_photo" name="artiste_photo" accept="image/*">
                    </p>

                    <p>
                        <button type="submit" name="save_artiste" class="button button-primary">
                            <?php echo $artiste_to_edit ? 'Mettre à jour' : 'Ajouter l\'artiste'; ?>
                        </button>
                        <?php if ( $artiste_to_edit ) { ?>
                            <a href="?page=edit-artistes-admin" class="button">Annuler</a>
                        <?php } ?>
                    </p>
                </form>
            </div>

            <!-- COLONNE DROITE : TABLEAU -->
            <div style="flex: 2; min-width: 400px;">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th style="width: 80px;">Photo</th>
                            <th>Nom</th>
                            <th style="width: 180px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $artistes ) ) { ?>
                            <tr><td colspan="4">Aucun artiste trouvé.</td></tr>
                        <?php } else { ?>
                            <?php foreach ( $artistes as $artiste ) { 
                                $delete_url = wp_nonce_url( '?page=edit-artistes-admin&action=delete&id=' . $artiste->id, 'delete_artiste_' . $artiste->id );
                            ?>
                                <tr>
                                    <td><?php echo esc_html( $artiste->id ); ?></td>
                                    <td>
                                        <?php if ( ! empty( $artiste->photo ) ) { ?>
                                            <img src="<?php echo esc_url( $artiste->photo ); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                        <?php } else { ?>
                                            —
                                        <?php } ?>
                                    </td>
                                    <td><strong><?php echo esc_html( $artiste->name ); ?></strong></td>
                                    <td>
                                        <a href="?page=edit-artistes-admin&action=edit&id=<?php echo esc_attr( $artiste->id ); ?>" class="button button-small">Modifier</a>
                                        <a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('Supprimer cet artiste ?');">Supprimer</a>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
    <?php
}
