<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/admin/inc
 */

/**
 * Fired during plugin run.
 *
 * This class defines KCG form table overview.
 *
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/admin/inc
 * @author    Kings Crest Global <info@kingscrestglobal.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Load the parent class if it doesn't exist.
if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Create Table
 */
if ( ! class_exists( 'kcgform_table_overview' ) ) :
    class kcgform_table_overview extends WP_List_Table {

        /**
        * The number of forms to show per page of this plugin.
        *
        * @since    1.2.5
        * @access   private
        * @var      string    $per_page    The number of forms to show per page of this plugin.
        */
        public $per_page;


        /**
        * Initialize the class and set its properties.
        *
        * @since    1.2.5
        */
        public function __construct() {

            // Utilize the parent constructor to build the main class properties.
            parent::__construct(
                array(
                    'singular' => 'kcgform',
                    'plural'   => 'kcgforms',
                    'ajax'     => true,
                )
            );

            // Default number of forms to show per page.
            $this->per_page = (int) apply_filters( 'kcgform_overview_per_page', 20 );
        }

        /**
         * Retrieve the table columns.
         *
         * @since 1.2.5
         *
         * @return array $columns Array of all the list table columns.
         */
        public function get_columns() {

            $columns = array(
                'cb'            => '<input type="checkbox" />',
                'form_status'   => esc_html__( 'Status', 'kcgform' ),
                'form_name'     => esc_html__( 'Name', 'kcgform' ),
                'form_id'       => esc_html__( 'ID', 'kcgform' ),
                'shortcode'     => esc_html__( 'Shortcode', 'kcgform' ),
                'created'       => esc_html__( 'Created', 'kcgform' ),
            );

            $columns = apply_filters( 'kcgform_overview_table_columns', $columns );

            return $columns;
        }

        /**
         * Get hidden columns
         *
         * @since 1.2.5
         *
         * @param WP_Post $form Form.
         *
         * @return string
         */
        public function get_hidden_columns() {
            // Setup Hidden columns and return them
            return array();
        }

        /**
         * Render the checkbox column.
         *
         * @since 1.2.5
         *
         * @param WP_Post $form Form.
         *
         * @return string
         */
        public function column_cb( $form ) {
            ?>
            <label class="screen-reader-text" for="cb-select-<?php echo esc_attr( $form['ID'] ); ?>"><?php _e( 'Select form' ); ?></label>
            <input type="checkbox" id="cb-select-<?php echo esc_attr( $form['ID'] ); ?>" name="post[]" value="<?php echo esc_attr( $form['ID']); ?>" />
            <?php
        }

        /**
         * Render the columns.
         *
         * @since 1.2.5
         *
         * @param WP_Post $form        Form.
         * @param string  $column_name Column Name.
         *
         * @return string
         */
        public function column_default( $form, $column_name ) {
            switch ( $column_name ) {
                case 'id':
                    $value = $form['ID'];
                    break;
                case 'form_status':
                    $status = get_post_status($form['ID']);
                    $checked = ($status == 'publish') ? esc_html('checked') : '';
                    $activation = '<div class="kcgform-make-publish-wrapper">';
                        $activation .= '<div class="kcgform-publish-button">';
                            $activation .= '<input type="checkbox" id="kcgform-make-publish-'.esc_html($form['ID']).'" name="kcgform-make-publish" value="publish" '.$checked.'>';
                            $activation .= '<label>Publish</label>';
                        $activation .= '</div>';
                    $activation .= '</div>';
                    $value  = $activation;
                    break;
                case 'form_id':
                    $value = esc_html($form['ID']);
                    break;

                case 'shortcode':
                    $value = '[kcgform id="' . $form['ID'] . '"]';
                    break;

                case 'created':
                    $value = get_the_date( get_option( 'date_format' ), $form['ID'] );
                    break;

                case 'modified':
                    $value = get_post_modified_time( get_option( 'date_format' ), false, $form );
                    break;

                case 'author':
                    $author = get_userdata( $form['post_author'] );
                    $value  = $author['display_name'];
                    break;

                default:
                    $value = '';
            }

            return apply_filters( 'kcgform_overview_table_column_value', $value, $form, $column_name );
        }

        /**
         * Render the form name column with action links.
         *
         * @since 1.2.5
         *
         * @param WP_Post $form Form.
         *
         * @return string
         */
        public function column_form_name( $form ) {
            // Build the row action links and return the value.
            return $this->get_column_form_name_title( $form ) . $this->get_column_form_name_row_actions( $form );
        }


        /**
         * Columns to make sortable. 
         *
         * @since 1.2.5
         *
         * @return array
         */
        public function get_sortable_columns() {
            $sortable_columns = array(
                'form_name' => array( 'post_title', true ),
                'created'   => array( 'post_date', true ),
            );
            return $sortable_columns;
        }

        /**
         * Get the form name HTML for the form name column.
         *
         * @since 1.2.5
         *
         * @param WP_Post $form Form object.
         *
         * @return string
         */
        protected function get_column_form_name_title( $form ) {

            $title = ! empty( $form['post_title'] ) ? $form['post_title'] : $form['post_name'];
            $name  = sprintf(
                '<span><strong>%s</strong></span>',
                esc_html( $title )
            );

            $name = sprintf(
                '<a href="%s" title="%s"><strong>%s</strong></a>',
                esc_url(
                    add_query_arg(
                        array(
                            'view'    => 'list',
                            'form_id' => $form['ID'],
                        ),
                        admin_url( 'admin.php?page=kcgform-entries' )
                    )
                ),
                esc_attr__( 'View entries', 'kcgform' ),
                esc_html( $title )
            );
            $name = sprintf(
                '<a href="%s" title="%s"><strong>%s</strong></a>',
                esc_url(
                    add_query_arg(
                        array(
                            'view'    => 'fields',
                            'form_id' => $form['ID'],
                        ),
                        admin_url( 'admin.php?page=kcgform-edit' )
                    )
                ),
                esc_attr__( 'Edit This Form', 'kcgform' ),
                esc_html( $title )
            );

            return $name;
        }

        /**
         * Get the row actions HTML for the form name column.
         *
         * @since 1.2.5
         *
         * @param WP_Post $form Form object.
         *
         * @return string
         */
        protected function get_column_form_name_row_actions( $form ) {

            // Build all of the row action links.
            $row_actions = array();

            // Edit.
            $row_actions['edit'] = sprintf(
                '<a href="%s" title="%s">%s</a>',
                esc_url(
                    add_query_arg(
                        array(
                            'view'    => 'fields',
                            'form_id' => $form['ID'],
                        ),
                        admin_url( 'admin.php?page=kcgform-edit' )
                    )
                ),
                esc_attr__( 'Edit This Form', 'kcgform' ),
                esc_html__( 'Edit', 'kcgform' )
            );
            

            $row_actions['settings'] = sprintf(
                '<a href="%s" title="%s">%s</a>',
                esc_url(
                    add_query_arg(
                        array(
                            'view'    => 'settings',
                            'form_id' => $form['ID'],
                        ),
                        admin_url( 'admin.php?page=kcgform-edit' )
                    )
                ),
                esc_attr__( 'Settings', 'kcgform' ),
                esc_html__( 'Settings', 'kcgform' )
            );

            // Entries.
            $row_actions['entries'] = sprintf(
                '<a href="%s" title="%s">%s</a>',
                esc_url(
                    add_query_arg(
                        array(
                            'view'    => 'list',
                            'form_id' => $form['ID'],
                        ),
                        admin_url( 'admin.php?page=kcgform-entries' )
                    )
                ),
                esc_attr__( 'View entries', 'kcgform' ),
                esc_html__( 'Entries', 'kcgform' )
            );

            $status = get_post_status($form['ID']);
            if(($status == 'publish')) {
                // Draft.
                $row_actions['draft'] = sprintf(
                    '<a href="%s" title="%s">%s</a>',
                    esc_url(
                        wp_nonce_url(
                            add_query_arg(
                                array(
                                    'action'  => 'draft',
                                    'form_id' => $form['ID'],
                                    'action2'   => 'single_action',
                                ),
                                admin_url( 'admin.php?page=kcgform' )
                            ),
                            'kcgform_draft_form_nonce'
                        )
                    ),
                    esc_attr__( 'Draft this form', 'kcgform' ),
                    esc_html__( 'Draft', 'kcgform' )
                );
            } else {
                // Publish.
                $row_actions['publish'] = sprintf(
                    '<a href="%s" title="%s">%s</a>',
                    esc_url(
                        wp_nonce_url(
                            add_query_arg(
                                array(
                                    'action'  => 'publish',
                                    'form_id' => $form['ID'],
                                    'action2'   => 'single_action',
                                ),
                                admin_url( 'admin.php?page=kcgform' )
                            ),
                            'kcgform_publish_form_nonce'
                        )
                    ),
                    esc_attr__( 'Publish this form', 'kcgform' ),
                    esc_html__( 'Publish', 'kcgform' )
                );
            }

            // Trash.
            if(($status != 'trash')) {
                $row_actions['trash'] = sprintf(
                    '<a href="%s" title="%s">%s</a>',
                    esc_url(
                        wp_nonce_url(
                            add_query_arg(
                                array(
                                    'action'  => 'trash',
                                    'form_id' => $form['ID'],
                                    'action2'   => 'single_action',
                                ),
                                admin_url( 'admin.php?page=kcgform' )
                            ),
                            'kcgform_trash_form_nonce'
                        )
                    ),
                    esc_attr__( 'Trash this form', 'kcgform' ),
                    esc_html__( 'Trash', 'kcgform' )
                );
            }

            // Delete.
            $row_actions['delete'] = sprintf(
                '<a href="%s" title="%s">%s</a>',
                esc_url(
                    wp_nonce_url(
                        add_query_arg(
                            array(
                                'action'    => 'delete',
                                'form_id'   => $form['ID'],
                                'action2'   => 'single_action',
                            ),
                            admin_url( 'admin.php?page=kcgform' )
                        ),
                        'kcgform_delete_form_nonce'
                    )
                ),
                esc_attr__( 'Delete this form', 'kcgform' ),
                esc_html__( 'Delete', 'kcgform' )
            );

            return $this->row_actions( apply_filters( 'kcgform_overview_row_actions', $row_actions, $form ) );
        }


        /**
         * Define bulk actions available for our table listing.
         *
         * @since 1.2.5
         *
         * @return array
         */
        public function get_bulk_actions() {
            $actions = array(
                'draft' => esc_html__( 'Draft', 'kcgform' ),
                'delete' => esc_html__( 'Permanently Delete Entries', 'kcgform' ),
                'trash' => esc_html__( 'Move to trash', 'kcgform' ),
            );
            return $actions;
        }

        /**
         * Message to be displayed when there are no forms.
         *
         * @since 1.2.5
         */
        public function no_items() {

            printf(
                wp_kses(
                    __( 'Whoops, you haven\'t created a form yet. Want to <a href="%s">give it a go</a>?', 'kcgform' ),
                    array(
                        'a' => array(
                            'href' => array(),
                        ),
                    )
                ),
                esc_url( admin_url( 'admin.php?page=add-new-kcgform' ) )
            );
        }

        function extra_tablenav( $which ) {
            if ( $which !== 'top' ) {
                return;
            }
            wp_nonce_field( 'kcgform_update_forms', 'kcgform_update_forms' );
        }

        // KCG forms bulk actions
        public function kcgform_process_bulk_action() {
            // Draft when a draft action is being triggered...
            $action = isset($_REQUEST['action2']) ? $_REQUEST['action2'] : '';
            if ( ! ( $action ) ) {
                return;
            }

            if($action == 'single_action') {

                // Publish when a publish action is being triggered...
                if('publish' === $this->current_action()) {
                    // In our file that handles the request, verify the nonce.
                    $nonce = esc_attr($_REQUEST['_wpnonce']);
                    if (!wp_verify_nonce(sanitize_key($nonce), 'kcgform_publish_form_nonce')) {
                        die('wrong nonce');
                    } else {
                        self::kcgform_publish(absint($_GET['form_id']), $this->current_action());
                        $redirect = esc_url(admin_url('admin.php?page=kcgform'));
                        wp_redirect($redirect);
                        exit();
                    }
                }

                if('draft' === $this->current_action()) {
                    // In our file that handles the request, verify the nonce.
                    $nonce = esc_attr($_REQUEST['_wpnonce']);
                    if (!wp_verify_nonce(sanitize_key($nonce), 'kcgform_draft_form_nonce')) {
                        die('wrong nonce');
                    } else {
                        self::kcgform_draft(absint($_GET['form_id']), $this->current_action());
                        $redirect = esc_url(admin_url('admin.php?page=kcgform'));
                        wp_redirect($redirect);
                        exit();
                    }
                }

                // Trash when a trash action is being triggered...
                if('trash' === $this->current_action()) {
                    // In our file that handles the request, verify the nonce.
                    $nonce = esc_attr($_REQUEST['_wpnonce']);
                    if (!wp_verify_nonce(sanitize_key($nonce), 'kcgform_trash_form_nonce')) {
                        die('wrong nonce');
                    } else {
                        self::kcgform_trash(absint($_GET['form_id']), $this->current_action());
                        $redirect = esc_url(admin_url('admin.php?page=kcgform'));
                        wp_redirect($redirect);
                        exit();
                    }
                }

                // Detect when a bulk action is being triggered...
                if('delete' === $this->current_action()) {
                    // In our file that handles the request, verify the nonce.
                    $nonce = esc_attr($_REQUEST['_wpnonce']);
                    if (!wp_verify_nonce(sanitize_key($nonce), 'kcgform_delete_form_nonce')) {
                        die('wrong nonce');
                    } else {
                        self::kcgform_delete(absint($_GET['form_id']));
                        $redirect = esc_url(admin_url('admin.php?page=kcgform'));
                        wp_redirect($redirect);
                        exit();
                    }
                }

            } else {
                check_admin_referer( 'kcgform_update_forms', 'kcgform_update_forms' );
                if('draft' === $this->current_action()) {
                    $formIds = $_REQUEST['post'];
                    if(!empty($formIds)) {
                        foreach ( $formIds as $form_id ) {
                            self::kcgform_draft($form_id, $this->current_action());
                        }
                    }
                    $redirect = esc_url($_REQUEST['_wp_http_referer']);
                    wp_redirect($redirect);
                    exit();
                }

                // Trash when a trash action is being triggered...
                if('trash' === $this->current_action()) {
                    $formIds = $_REQUEST['post'];
                    if(!empty($formIds)) {
                        foreach ( $formIds as $form_id ) {
                            self::kcgform_trash($form_id, $this->current_action());
                        }
                    }
                    $redirect = esc_url($_REQUEST['_wp_http_referer']);
                    wp_redirect($redirect);
                    exit();
                }

                // Detect when a bulk action is being triggered...
                if('delete' === $this->current_action()) {
                    $formIds = $_REQUEST['post'];
                    if(!empty($formIds)) {
                        foreach ( $formIds as $form_id ) {
                            self::kcgform_delete($form_id);
                        }
                    }
                    $redirect = esc_url($_REQUEST['_wp_http_referer']);
                    wp_redirect($redirect);
                    exit();
                }
            }

        }


        /** 
        * Publish a form. 
        * * @param int $id form ID 
        */
        public static function kcgform_publish($id, $status) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'posts';
            $wpdb->update($table_name, ['post_status' => $status], ['id' => $id], ['%s', '%d']);
        }


        /** 
        * Draft a form. 
        * * @param int $id form ID 
        */
        public static function kcgform_draft($id, $status) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'posts';
            $wpdb->update($table_name, ['post_status' => $status], ['id' => $id], ['%s', '%d']);
        }


        /** 
        * Trash a form. 
        * * @param int $id form ID 
        */
        public static function kcgform_trash($id, $status) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'posts';
            $wpdb->update($table_name, ['post_status' => $status], ['id' => $id], ['%s', '%d']);
        }


        /** 
        * Delete a form. 
        * * @param int $id form ID 
        */
        public static function kcgform_delete($id) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'posts';
            $wpdb->delete($table_name, ['id' => $id], ['%d']);
        }

        /**
         * Fetch and setup the final data for the table.
         *
         * @since 1.2.5
         */
        public function prepare_items() {
            global $wpdb;
            $table_name = $wpdb->prefix . 'posts';
            
            // Setup the columns.
            $columns = $this->get_columns();

            // Hidden columns (none).
            $hidden = $this->get_hidden_columns();

            // Define which columns can be sorted - form name, date.
            $sortable = $this->get_sortable_columns();

            // Set column headers.
            $this->_column_headers = array( $columns, $hidden, $sortable );

            /** Process bulk action */
            $this->kcgform_process_bulk_action();

            // Get forms.
            $total = $wpdb->get_var("SELECT COUNT(id) FROM $table_name where post_type = 'kcgforms'");
            $per_page = $this->get_items_per_page( 'kcgform_forms_per_page', $this->per_page );
            $current_page = $this->get_pagenum();

            $formStatus = isset($_REQUEST['post_status']) ? esc_html($_REQUEST['post_status']) : '';
            $status = array();
            if(!empty($formStatus)) {
                $status[] = $formStatus;
            } else {
                array_push($status, 'publish', 'draft');
            }
            $newStatus = "'".implode("','", $status)."'";
            $data = self::kcgform_get_records($newStatus, $per_page, $current_page );

            // Finalize pagination.
            $this->set_pagination_args(
                array(
                    'total_items' => $total,
                    'per_page'    => $per_page,
                    'total_pages' => ceil( $total / $per_page ),
                )
            );

            // Giddy up.
            $this->items = $data;
        }

        /** 
         * Retrieve KCG forms from the database
         * * @param int $per_page
         * @param int $page_number
         * * @return mixed
        */
        public static function kcgform_get_records($status, $per_page = 10, $page_number = 1) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'posts';
            $sql = "select * from $table_name where post_type = 'kcgforms' AND post_status in ($status)";
            if (!empty($_REQUEST['orderby'])) {
                $sql.= ' ORDER BY ' . esc_sql($_REQUEST['orderby']);
                $sql.= !empty($_REQUEST['order']) ? ' ' . esc_sql($_REQUEST['order']) : ' ASC';
            }
            $sql.= " LIMIT $per_page";
            $sql.= ' OFFSET ' . ($page_number - 1) * $per_page;
            $result = $wpdb->get_results($sql, 'ARRAY_A');
            return $result;
        }

    }
endif;