<?php
// Options page
if( function_exists('acf_add_options_page') ) {
    // add parent
   $parent = acf_add_options_page(array(
       'page_title' 	=> 'Theme General Settings',
       'menu_title' 	=> 'Theme Settings',
       'redirect' 		=> false,
       'position'		=> 2,
       'icon_url'		=> 'dashicons-admin-generic',
       'show_in_graphql' => true
   ));
}


// Add Custom User Registration Mutation
add_action('graphql_register_types', function () {
   // Register custom fields for User type
   register_graphql_field('User', 'organisation', [
       'type' => 'String',
       'description' => 'The organisation of the user',
       'resolve' => function($user) {
           return get_user_meta($user->ID, 'organisation', true);
       }
   ]);

   register_graphql_field('User', 'organisationRole', [
       'type' => 'String',
       'description' => 'The role of the user within the organisation',
       'resolve' => function($user) {
           return get_user_meta($user->ID, 'organisationRole', true); // Assuming 'role' is a user meta
       }
   ]);

   // Combine organisation and role into a custom field
   register_graphql_field('User', 'userOrganisationAndRole', [
       'type' => 'UserOrganisationAndRole', // Custom Type that includes both fields
       'description' => 'User organisation and role',
       'resolve' => function($user) {
           return [
               'organisation' => get_user_meta($user->ID, 'organisation', true),
               'organisationRole' => get_user_meta($user->ID, 'organisation_role', true),
           ];
       }
   ]);

   // Register the custom type for the 'userOrganisationAndRole' field
   register_graphql_object_type('UserOrganisationAndRole', [
       'description' => 'A type that contains the organisation and role of a user',
       'fields' => [
           'organisation' => [
               'type' => 'String',
               'description' => 'The organisation the user belongs to',
           ],
           'organisationRole' => [
               'type' => 'String',
               'description' => 'The role of the user in the organisation',
           ],
       ]
   ]);

   // Register the mutation to create the user (already present in your code)
   register_graphql_mutation('registerUserWithoutPassword', [
       'inputFields' => [
           'username' => [
               'type' => 'String',
               'description' => 'Username for the user',
           ],
           'email' => [
               'type' => 'String',
               'description' => 'Email for the user',
           ],
           'firstName' => [
               'type' => 'String',
               'description' => 'First name of the user',
           ],
           'lastName' => [
               'type' => 'String',
               'description' => 'Last name of the user',
           ],
           'organisation' => [
               'type' => 'String',
               'description' => 'Organisation of the user',
           ],
           'organisationRole' => [
               'type' => 'String',
               'description' => 'Role of the user',
           ],
       ],
       'outputFields' => [
           'user' => [
               'type' => 'User',
               'description' => 'The created user',
           ],
           'message' => [
               'type' => 'String',
               'description' => 'A message confirming user creation',
           ],
       ],
       'mutateAndGetPayload' => function ($input) {
           $username = sanitize_text_field($input['username']);
           $email = sanitize_email($input['email']);
           $first_name = sanitize_text_field($input['firstName']);
           $last_name = sanitize_text_field($input['lastName']);
           $organisation = sanitize_text_field($input['organisation']);
           $organisationRole = sanitize_text_field($input['organisationRole']);

           if (username_exists($username) || email_exists($email)) {
               return [
                   'message' => 'Email already exists',
               ];
           }

           // Create the user
           $user_id = wp_insert_user([
               'user_login' => $username,
               'user_email' => $email,
               'user_pass' => wp_generate_password(), // Temporary password
               'role' => 'subscriber', // Default role
               'first_name' => $first_name,
               'last_name' => $last_name,
           ]);

           if (is_wp_error($user_id)) {
               return [
                   'message' => 'Error creating user',
               ];
           }

           // Save the custom fields (organisation and role) for the user
           update_user_meta($user_id, 'organisation', $organisation);
           update_user_meta($user_id, 'organisation_role', $organisationRole);
           update_user_meta($user_id, 'user_status', 'pending');

           return [
               'user' => get_user_by('id', $user_id),
               'message' => 'User created successfully',
           ];
       }
   ]);
});


function add_cors_http_header() {
   $origin = get_http_origin();
   $allowed_origins = [
       'http://localhost:3000',
       'https://ose-six.vercel.app',
       'https://ose-evildonkeyuk.vercel.app'
   ];

   if (in_array($origin, $allowed_origins)) {
       header("Access-Control-Allow-Origin: $origin");
       header("Access-Control-Allow-Credentials: true");
       header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
       header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
   }
}
add_action('init', 'add_cors_http_header');

// allow subscribers to login with jwt
add_filter( 'jwt_auth_whitelist', function( $whitelist ) {
   $whitelist[] = 'wp-json/wp/v2/users/me';
   return $whitelist;
});

// portfolio custom post type
add_post_type_support( 'portfolio', 'thumbnail' );
add_action( 'init', function() {
  register_post_type( 'portfolio', [
     'show_ui' => true,
     'labels'  => [
         'name' => __( 'Portfolio', 'your-textdomain' ),
         'singular_name' => __( 'Portfolio', 'your-textdomain' ),
       'menu_name' => __( 'Portfolio', 'your-textdomain' ),
     ],
     'hierarchical' => true,
     'show_in_graphql' => true,
     'graphql_single_name' => 'portfolio',
     'graphql_plural_name' => 'portfolio',
     'public' => true,
     'publicly_queryable' => true,
      'menu_icon' => 'dashicons-portfolio'
  ] );
} );

// portfolio categories
add_action('init', function() {
 register_taxonomy( 'portfolio-category', 'portfolio', [
   'labels'  => [
       'name' => __( 'Portfolio Categories', 'your-textdomain' ),
         'singular_name' => __( 'Portfolio Categories', 'your-textdomain' ),
     'menu_name' => __( 'Portfolio Categories', 'your-textdomain' ),
   ],
    'hierarchical' => true,
   'show_in_graphql' => true,
   'graphql_single_name' => 'portfolioCategory',
   'graphql_plural_name' => 'portfolioCategories',
 ]);
});

// portfolio stage
add_action('init', function() {
 register_taxonomy( 'portfolio-stage', 'portfolio', [
   'labels'  => [
       'name' => __( 'Stage', 'your-textdomain' ),
     'menu_name' => __( 'Portfolio Stage', 'your-textdomain' ),
   ],
    'hierarchical' => true,
   'show_in_graphql' => true,
   'graphql_single_name' => 'portfolioStage',
   'graphql_plural_name' => 'portfolioStages',
 ]);
});


// stories custom post type — kept registered for GraphQL / legacy relationships;
// hidden from the admin menu (editors use unified News posts instead).
add_post_type_support( 'stories', 'thumbnail' );
add_action( 'init', function() {
  register_post_type( 'stories', [
     'show_ui' => true,
     'show_in_menu' => false,
     'labels'  => [
         'name' => __( 'Stories', 'your-textdomain' ),
         'singular_name' => __( 'Stories', 'your-textdomain' ),
       'menu_name' => __( 'Stories', 'your-textdomain' ),
     ],
     'supports' => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
     'hierarchical' => true,
     'show_in_graphql' => true,
     'graphql_single_name' => 'story',
     'graphql_plural_name' => 'stories',
     'graphql_sortable_fields' => ['menuOrder'],
     'public' => true,
     'publicly_queryable' => true,
      'menu_icon' => 'dashicons-portfolio'
  ] );
} );
// stories types
add_action('init', function() {
 register_taxonomy( 'stories-type', 'stories', [
   'labels'  => [
       'name' => __( 'Stories Types', 'your-textdomain' ),
         'singular_name' => __( 'Stories Types', 'your-textdomain' ),
     'menu_name' => __( 'Stories Types', 'your-textdomain' ),
   ],
    'hierarchical' => true,
   'show_ui' => false,
   'show_in_graphql' => true,
   'graphql_single_name' => 'storiesType',
   'graphql_plural_name' => 'storiesTypes',
 ]);
});
// stories sectors
add_action('init', function() {
 register_taxonomy( 'stories-sector', 'stories', [
   'labels'  => [
       'name' => __( 'Stories Sector', 'your-textdomain' ),
         'singular_name' => __( 'Stories Sector', 'your-textdomain' ),
     'menu_name' => __( 'Stories Sector', 'your-textdomain' ),
   ],
    'hierarchical' => true,
   'show_ui' => false,
   'show_in_graphql' => true,
   'graphql_single_name' => 'storiesSector',
   'graphql_plural_name' => 'storiesSectors',
 ]);
});

// team custom post type
add_post_type_support( 'team', 'thumbnail' );
add_action( 'init', function() {
  register_post_type( 'team', [
     'show_ui' => true,
     'labels'  => [
         'name' => __( 'Team', 'your-textdomain' ),
         'singular_name' => __( 'Team', 'your-textdomain' ),
       'menu_name' => __( 'Team', 'your-textdomain' ),
     ],
      'supports' => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
     'hierarchical' => true,
     'show_in_graphql' => true,
     'graphql_single_name' => 'team',
     'graphql_plural_name' => 'allTeam',
      'graphql_sortable_fields' => ['menuOrder'],
     'public' => true,
     'publicly_queryable' => true,
      'menu_icon' => 'dashicons-admin-users'
  ] );
} );
add_action('init', function() {
 register_taxonomy( 'team-category', 'team', [
   'labels'  => [
     'menu_name' => __( 'Team Categories', 'your-textdomain' ),
   ],
    'hierarchical' => true,
   'show_in_graphql' => true,
   'graphql_single_name' => 'teamCategory',
   'graphql_plural_name' => 'teamCategories',
 ]);
});
// Add custom column for team-category taxonomy
add_filter('manage_team_posts_columns', function($columns) {
   // Insert the new column after the title column
   $new_columns = [];
   foreach ($columns as $key => $label) {
       $new_columns[$key] = $label;
       if ($key === 'title') {
           $new_columns['team_category'] = __('Team Categories', 'your-textdomain');
       }
   }
   return $new_columns;
});

// Populate the team-category column
add_action('manage_team_posts_custom_column', function($column, $post_id) {
   if ($column === 'team_category') {
       $terms = get_the_terms($post_id, 'team-category');
       if (!empty($terms) && !is_wp_error($terms)) {
           echo implode(', ', wp_list_pluck($terms, 'name'));
       } else {
           echo '—';
       }
   }
}, 10, 2);


// founders custom post type
add_post_type_support( 'founders', 'thumbnail' );
add_action( 'init', function() {
  register_post_type( 'founders', [
     'show_ui' => true,
     'labels'  => [
         'name' => __( 'Founders', 'your-textdomain' ),
         'singular_name' => __( 'Founder', 'your-textdomain' ),
       'menu_name' => __( 'Founders', 'your-textdomain' ),
     ],
      'supports' => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
     'hierarchical' => true,
     'show_in_graphql' => true,
     'graphql_single_name' => 'founders',
     'graphql_plural_name' => 'allFounders',
      'graphql_sortable_fields' => ['menuOrder'],
     'public' => true,
     'publicly_queryable' => true,
      'menu_icon' => 'dashicons-admin-users'
  ] );
} );
add_action('init', function() {
 register_taxonomy( 'founders-category', 'founders', [
   'labels'  => [
     'menu_name' => __( 'Founders Categories', 'your-textdomain' ),
   ],
    'hierarchical' => true,
   'show_in_graphql' => true,
   'graphql_single_name' => 'foundersCategory',
   'graphql_plural_name' => 'foundersCategories',
 ]);
});
// Add custom column for founders-category taxonomy
add_filter('manage_founders_posts_columns', function($columns) {
   // Insert the new column after the title column
   $new_columns = [];
   foreach ($columns as $key => $label) {
       $new_columns[$key] = $label;
       if ($key === 'title') {
           $new_columns['founders_category'] = __('Founders Categories', 'your-textdomain');
       }
   }
   return $new_columns;
});

// Populate the team-category column
add_action('manage_founders_posts_custom_column', function($column, $post_id) {
   if ($column === 'founders_category') {
       $terms = get_the_terms($post_id, 'founders-category');
       if (!empty($terms) && !is_wp_error($terms)) {
           echo implode(', ', wp_list_pluck($terms, 'name'));
       } else {
           echo '—';
       }
   }
}, 10, 2);


// Add the field in the Edit Term screen - Portfolio Stage
add_action('portfolio-stage_edit_form_fields', function($term) {
   $value = get_term_meta($term->term_id, 'custom_order', true);
   ?>
   <tr class="form-field">
       <th scope="row"><label for="custom_order">Custom Order</label></th>
       <td>
           <input name="custom_order" id="custom_order" type="number" value="<?php echo esc_attr($value); ?>" />
           <p class="description">Set a numeric value for custom order.</p>
       </td>
   </tr>
   <?php
});

// Save the value
add_action('edited_portfolio-stage', function($term_id) {
   if (isset($_POST['custom_order'])) {
       update_term_meta($term_id, 'custom_order', intval($_POST['custom_order']));
   }
});

add_action( 'graphql_register_types', function() {
 register_graphql_field( 'PortfolioStage', 'customOrder', [
   'type' => 'Int',
   'description' => 'Custom order value of the term.',
   'resolve' => function( $term ) {
     return (int) get_term_meta( $term->term_id, 'custom_order', true );
   }
 ]);
});


// Stories Type custom order (GraphQL only; taxonomy UI is hidden)
add_action( 'graphql_register_types', function() {
 register_graphql_field( 'storiesType', 'customOrder', [
   'type' => 'Int',
   'description' => 'Custom order value of the term.',
   'resolve' => function( $term ) {
     return (int) get_term_meta( $term->term_id, 'stories_custom_order', true );
   }
 ]);
});


// Add the field in the Edit Term screen - Team category
add_action('team-category_edit_form_fields', function($term) {
   $value = get_term_meta($term->term_id, 'team_custom_order', true);
   ?>
   <tr class="form-field">
       <th scope="row"><label for="team_custom_order">Custom Order</label></th>
       <td>
           <input name="team_custom_order" id="team_custom_order" type="number" value="<?php echo esc_attr($value); ?>" />
           <p class="description">Set a numeric value for custom order.</p>
       </td>
   </tr>
   <?php
});
// Save the value
add_action('edited_team-category', function($term_id) {
   if (isset($_POST['team_custom_order'])) {
       update_term_meta($term_id, 'team_custom_order', intval($_POST['team_custom_order']));
   }
});
add_action( 'graphql_register_types', function() {
 register_graphql_field( 'teamCategory', 'customOrder', [
   'type' => 'Int',
   'description' => 'Custom order value of the term.',
   'resolve' => function( $term ) {
     return (int) get_term_meta( $term->term_id, 'team_custom_order', true );
   }
 ]);
});


// Add the field in the Edit Term screen - Founders category
add_action('founders-category_edit_form_fields', function($term) {
   $value = get_term_meta($term->term_id, 'founders_custom_order', true);
   ?>
   <tr class="form-field">
       <th scope="row"><label for="founders_custom_order">Custom Order</label></th>
       <td>
           <input name="founders_custom_order" id="founders_custom_order" type="number" value="<?php echo esc_attr($value); ?>" />
           <p class="description">Set a numeric value for custom order.</p>
       </td>
   </tr>
   <?php
});
// Save the value
add_action('edited_founders-category', function($term_id) {
   if (isset($_POST['founders_custom_order'])) {
       update_term_meta($term_id, 'founders_custom_order', intval($_POST['founders_custom_order']));
   }
});
add_action( 'graphql_register_types', function() {
 register_graphql_field( 'foundersCategory', 'customOrder', [
   'type' => 'Int',
   'description' => 'Custom order value of the term.',
   'resolve' => function( $term ) {
     return (int) get_term_meta( $term->term_id, 'founders_custom_order', true );
   }
 ]);
});








// Add custom column to the Portfolio post type
add_filter('manage_edit-portfolio_columns', function($columns) {
   $columns['portfolio_title'] = __('Portfolio Title');
   return $columns;
});

// Show the field value in the column
add_action('manage_portfolio_posts_custom_column', function($column, $post_id) {
   if ($column === 'portfolio_title') {
       echo esc_html(get_field('portfolio_title', $post_id));
   }
}, 10, 2);
// Add the quick edit field to the form
add_action('quick_edit_custom_box', function($column_name, $post_type) {
   if ($column_name !== 'portfolio_title' || $post_type !== 'portfolio') return;
   ?>
   <fieldset class="inline-edit-col-right">
       <div class="inline-edit-col">
           <label>
               <span class="title"><?php _e('Portfolio Title'); ?></span>
               <span class="input-text-wrap">
                   <input type="text" name="portfolio_title" class="portfolio_title" value="">
               </span>
           </label>
       </div>
   </fieldset>
   <?php
}, 10, 2);
// Add JavaScript to populate the quick edit field
add_action('admin_footer', function() {
   global $post_type;
   if ($post_type !== 'portfolio') return;

   ?>
   <script>
   jQuery(function($) {
       $('body').on('click', '.editinline', function() {
           var post_id = $(this).closest('tr').attr('id').replace('post-', '');
           var title = $('#portfolio_title_' + post_id).text();
           $('input.portfolio_title', '.inline-edit-row').val(title);
       });
   });
   </script>
   <?php
});
add_action('manage_portfolio_posts_custom_column', function($column, $post_id) {
   if ($column === 'portfolio_title') {
       echo '<span id="portfolio_title_' . $post_id . '">' . esc_html(get_field('portfolio_title', $post_id)) . '</span>';
   }
}, 10, 2);
add_action('save_post_portfolio', function($post_id) {
   if (!current_user_can('edit_post', $post_id)) return;
   if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
   if (isset($_POST['portfolio_title'])) {
       update_field('field_6810d53d82aee', sanitize_text_field($_POST['portfolio_title']), $post_id);
   }
});


// Portfolio News CPT — registered for GraphQL / legacy data; hidden from admin menu.
add_action( 'init', function() {
  register_post_type( 'portfolio-news', [
     'show_ui' => true,
     'show_in_menu' => false,
     'labels'  => [
         'name' => __( 'Portfolio News', 'your-textdomain' ),
         'singular_name' => __( 'Portfolio News', 'your-textdomain' ),
       'menu_name' => __( 'Portfolio News', 'your-textdomain' ),
     ],
     'hierarchical' => true,
     'show_in_graphql' => true,
     'graphql_single_name' => 'portfolioNewsItem',
     'graphql_plural_name' => 'portfolioNews',
     'public' => true,
     'publicly_queryable' => true,
	  'menu_position' => 5
  ] );
} );

add_action('init', function() {
 register_taxonomy( 'portfolio-news-category', 'portfolio-news', [
   'labels'  => [
       'name' => __( 'Portfolio News Categories', 'your-textdomain' ),
         'singular_name' => __( 'Portfolio News Categories', 'your-textdomain' ),
     'menu_name' => __( 'Portfolio News Categories', 'your-textdomain' ),
   ],
    'hierarchical' => true,
   'show_ui' => false,
   'show_in_graphql' => true,
   'graphql_single_name' => 'portfolioNewsCategory',
   'graphql_plural_name' => 'portfolioNewsCategories',
 ]);
});


// Add custom columns to the Team post type
add_filter('manage_edit-team_columns', function($columns) {
   $columns['featured_image_status'] = __('Featured (grid)');
   $columns['hero_desktop_image'] = __('Hero Desktop Image');
   $columns['hero_mobile_image'] = __('Hero Mobile Image');
   return $columns;
});

// Show the field values in the columns
add_action('manage_team_posts_custom_column', function($column, $post_id) {
   if ($column === 'featured_image_status') {
       $thumb_id = (int) get_post_thumbnail_id( $post_id );
       if ( $thumb_id > 0 && get_post_type( $thumb_id ) === 'attachment' ) {
           $url = wp_get_attachment_image_url( $thumb_id, 'thumbnail' );
           if ( $url ) {
               echo '<img src="' . esc_url( $url ) . '" alt="" style="max-width: 50px; height: auto;">';
           } else {
               echo '<span style="color:#b32d2e;">Broken ID ' . esc_html( (string) $thumb_id ) . '</span>';
           }
       } else {
           echo '<span style="color:#b32d2e;font-weight:600;">Missing</span>';
       }
       return;
   }

   if ($column === 'hero_desktop_image') {
       $image = get_field('field_6899d3922fd7a', $post_id);
       $image_id = '';
       
       if ($image && is_array($image) && isset($image['url'])) {
           echo '<img src="' . esc_url($image['url']) . '" alt="' . esc_attr($image['alt']) . '" style="max-width: 50px; height: auto;">';
           $image_id = $image['ID'];
       } elseif ($image && is_numeric($image)) {
           $image_url = wp_get_attachment_image_url($image, 'thumbnail');
           if ($image_url) {
               echo '<img src="' . esc_url($image_url) . '" alt="" style="max-width: 50px; height: auto;">';
           }
           $image_id = $image;
       } elseif ($image && is_string($image)) {
           // Handle case where field returns URL string
           echo '<img src="' . esc_url($image) . '" alt="" style="max-width: 50px; height: auto;">';
           $image_id = attachment_url_to_postid($image);
       }
       
       echo '<span id="hero_desktop_image_' . $post_id . '" style="display: none;">' . esc_html($image_id) . '</span>';
   }
   
   if ($column === 'hero_mobile_image') {
       $image = get_field('field_6899c61546384', $post_id);
       $image_id = '';
       
       if ($image && is_array($image) && isset($image['url'])) {
           echo '<img src="' . esc_url($image['url']) . '" alt="' . esc_attr($image['alt']) . '" style="max-width: 50px; height: auto;">';
           $image_id = $image['ID'];
       } elseif ($image && is_numeric($image)) {
           $image_url = wp_get_attachment_image_url($image, 'thumbnail');
           if ($image_url) {
               echo '<img src="' . esc_url($image_url) . '" alt="" style="max-width: 50px; height: auto;">';
           }
           $image_id = $image;
       } elseif ($image && is_string($image)) {
           // Handle case where field returns URL string
           echo '<img src="' . esc_url($image) . '" alt="" style="max-width: 50px; height: auto;">';
           $image_id = attachment_url_to_postid($image);
       }
       
       echo '<span id="hero_mobile_image_' . $post_id . '" style="display: none;">' . esc_html($image_id) . '</span>';
   }
}, 10, 2);

// Add the quick edit fields to the form
add_action('quick_edit_custom_box', function($column_name, $post_type) {
   if ($post_type !== 'team') return;
   
   if ($column_name === 'hero_desktop_image') {
   ?>
   <fieldset class="inline-edit-col-right">
       <div class="inline-edit-col">
           <label>
               <span class="title"><?php _e('Hero Desktop Image'); ?></span>
               <span class="input-text-wrap">
                   <input type="hidden" name="hero_desktop_image" class="hero_desktop_image" value="">
                   <button type="button" class="button hero_desktop_image_upload"><?php _e('Select Image'); ?></button>
                   <button type="button" class="button hero_desktop_image_remove" style="display:none;"><?php _e('Remove Image'); ?></button>
                   <div class="hero_desktop_image_preview" style="margin-top: 5px;"></div>
               </span>
           </label>
       </div>
   </fieldset>
   <?php
   }
   
   if ($column_name === 'hero_mobile_image') {
   ?>
   <fieldset class="inline-edit-col-right">
       <div class="inline-edit-col">
           <label>
               <span class="title"><?php _e('Hero Mobile Image'); ?></span>
               <span class="input-text-wrap">
                   <input type="hidden" name="hero_mobile_image" class="hero_mobile_image" value="">
                   <button type="button" class="button hero_mobile_image_upload"><?php _e('Select Image'); ?></button>
                   <button type="button" class="button hero_mobile_image_remove" style="display:none;"><?php _e('Remove Image'); ?></button>
                   <div class="hero_mobile_image_preview" style="margin-top: 5px;"></div>
               </span>
           </label>
       </div>
   </fieldset>
   <?php
   }
}, 10, 2);

// Add JavaScript to populate the quick edit fields
add_action('admin_footer', function() {
   global $post_type;
   if ($post_type !== 'team') return;

   // Ensure media scripts are loaded
   wp_enqueue_media();
   
   // Print media templates
   wp_print_media_templates();
   
   ?>
   <script>
   jQuery(function($) {
       
       // Handle quick edit population
       $('body').on('click', '.editinline', function() {
           var post_id = $(this).closest('tr').attr('id').replace('post-', '');
           var desktop_image = $('#hero_desktop_image_' + post_id).text();
           var mobile_image = $('#hero_mobile_image_' + post_id).text();
           
           $('input.hero_desktop_image', '.inline-edit-row').val(desktop_image);
           $('input.hero_mobile_image', '.inline-edit-row').val(mobile_image);
           
           // Update previews with attachment IDs
           updateImagePreviewFromID('.hero_desktop_image_preview', desktop_image);
           updateImagePreviewFromID('.hero_mobile_image_preview', mobile_image);
       });
       
       // Handle desktop image upload
       $('body').on('click', '.hero_desktop_image_upload', function() {
           var button = $(this);
           var input = button.siblings('input.hero_desktop_image');
           var preview = button.siblings('.hero_desktop_image_preview');
           var removeBtn = button.siblings('.hero_desktop_image_remove');
           
           // Check if wp.media is available
           if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
               console.log('wp.media not available, attempting to load...');
               // Try to load media scripts dynamically
               if (typeof wp === 'undefined') {
                   alert('WordPress media library is not loaded. Please refresh the page and try again.');
                   return;
               }
               if (typeof wp.media === 'undefined') {
                   alert('Media library is not available. Please refresh the page and try again.');
                   return;
               }
               return;
           }
           
           // Create a new media uploader instance for each click
           var frame = wp.media({
               title: 'Select Hero Desktop Image',
               button: {
                   text: 'Use this image'
               },
               multiple: false,
               library: {
                   type: 'image'
               }
           });
           
           frame.on('select', function() {
               var attachment = frame.state().get('selection').first().toJSON();
               input.val(attachment.id);
               if (attachment.sizes && attachment.sizes.thumbnail) {
                   preview.html('<img src="' + attachment.sizes.thumbnail.url + '" style="max-width: 80px; height: auto;" />');
               } else {
                   preview.html('<img src="' + attachment.url + '" style="max-width: 80px; height: auto;" />');
               }
               removeBtn.show();
           });
           
           frame.open();
       });
       
       // Handle mobile image upload
       $('body').on('click', '.hero_mobile_image_upload', function() {
           var button = $(this);
           var input = button.siblings('input.hero_mobile_image');
           var preview = button.siblings('.hero_mobile_image_preview');
           var removeBtn = button.siblings('.hero_mobile_image_remove');
           
           // Check if wp.media is available
           if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
               console.log('wp.media not available, attempting to load...');
               // Try to load media scripts dynamically
               if (typeof wp === 'undefined') {
                   alert('WordPress media library is not loaded. Please refresh the page and try again.');
                   return;
               }
               if (typeof wp.media === 'undefined') {
                   alert('Media library is not available. Please refresh the page and try again.');
                   return;
               }
               return;
           }
           
           // Create a new media uploader instance for each click
           var frame = wp.media({
               title: 'Select Hero Mobile Image',
               button: {
                   text: 'Use this image'
               },
               multiple: false,
               library: {
                   type: 'image'
               }
           });
           
           frame.on('select', function() {
               var attachment = frame.state().get('selection').first().toJSON();
               input.val(attachment.id);
               if (attachment.sizes && attachment.sizes.thumbnail) {
                   preview.html('<img src="' + attachment.sizes.thumbnail.url + '" style="max-width: 80px; height: auto;" />');
               } else {
                   preview.html('<img src="' + attachment.url + '" style="max-width: 80px; height: auto;" />');
               }
               removeBtn.show();
           });
           
           frame.open();
       });
       
       // Handle remove buttons
       $('body').on('click', '.hero_desktop_image_remove', function() {
           var button = $(this);
           var input = button.siblings('input.hero_desktop_image');
           var preview = button.siblings('.hero_desktop_image_preview');
           input.val('');
           preview.empty();
           button.hide();
       });
       
       $('body').on('click', '.hero_mobile_image_remove', function() {
           var button = $(this);
           var input = button.siblings('input.hero_mobile_image');
           var preview = button.siblings('.hero_mobile_image_preview');
           input.val('');
           preview.empty();
           button.hide();
       });
       
       // Function to update image preview from attachment ID
       function updateImagePreviewFromID(selector, attachmentId) {
           var preview = $(selector);
           var removeBtn = preview.siblings('.hero_desktop_image_remove, .hero_mobile_image_remove');
           
           if (attachmentId && attachmentId.trim() !== '') {
               // Use AJAX to get image URL from attachment ID
               $.ajax({
                   url: ajaxurl,
                   type: 'POST',
                   data: {
                       action: 'get_attachment_url',
                       attachment_id: attachmentId,
                       nonce: '<?php echo wp_create_nonce("get_attachment_url_nonce"); ?>'
                   },
                   success: function(response) {
                       if (response.success && response.data.url) {
                           preview.html('<img src="' + response.data.url + '" style="max-width: 80px; height: auto;" />');
                           removeBtn.show();
                       } else {
                           preview.empty();
                           removeBtn.hide();
                       }
                   },
                   error: function() {
                       preview.empty();
                       removeBtn.hide();
                   }
               });
           } else {
               preview.empty();
               removeBtn.hide();
           }
       }
       
       // Function to update image preview from URL (for backward compatibility)
       function updateImagePreview(selector, imageUrl) {
           var preview = $(selector);
           if (imageUrl && imageUrl.trim() !== '') {
               preview.html('<img src="' + imageUrl + '" style="max-width: 80px; height: auto;" />');
               preview.siblings('.hero_desktop_image_remove, .hero_mobile_image_remove').show();
           } else {
               preview.empty();
               preview.siblings('.hero_desktop_image_remove, .hero_mobile_image_remove').hide();
           }
       }
   });
   </script>
   <?php
});

// AJAX handler to get attachment URL
add_action('wp_ajax_get_attachment_url', function() {
   if (!wp_verify_nonce($_POST['nonce'], 'get_attachment_url_nonce')) {
       wp_die('Security check failed');
   }
   
   $attachment_id = intval($_POST['attachment_id']);
   if ($attachment_id > 0) {
       $image_url = wp_get_attachment_image_url($attachment_id, 'thumbnail');
       if ($image_url) {
           wp_send_json_success(array('url' => $image_url));
       }
   }
   
   wp_send_json_error('Invalid attachment ID');
});

/**
 * Resolve an ACF image field value to a media attachment ID.
 * WPGraphQL for ACF v2 resolves image fields as MediaItem — URL strings return null.
 */
function ose_acf_image_value_to_attachment_id( $value ) {
   if ( empty( $value ) ) {
       return 0;
   }
   if ( is_numeric( $value ) ) {
       return (int) $value;
   }
   if ( is_array( $value ) && ! empty( $value['ID'] ) ) {
       return (int) $value['ID'];
   }
   if ( is_string( $value ) ) {
       return (int) attachment_url_to_postid( $value );
   }
   return 0;
}

/**
 * Persist an attachment ID on an ACF image field without re-triggering save hooks.
 */
function ose_acf_update_image_field_attachment_id( $field_key, $post_id, $attachment_id ) {
   if ( ! function_exists( 'acf_get_field' ) ) {
       return;
   }
   $field = acf_get_field( $field_key );
   if ( ! $field || empty( $field['name'] ) ) {
       return;
   }
   update_post_meta( $post_id, $field['name'], (int) $attachment_id );
   update_post_meta( $post_id, '_' . $field['name'], $field_key );
}

/**
 * Ensure ACF hero image meta is stored as an attachment ID so WPGraphQL can resolve it.
 * Also repairs Featured Image attachments that admin can see but WPGraphQL returns as null
 * (common when attachment post_status is "publish" instead of "inherit").
 * Runs on save_post (after ACF) — not acf/save_post — to avoid recursive save loops.
 */
function ose_normalize_acf_hero_image_fields( $post_id ) {
   static $running = false;

   if ( $running ) {
       return;
   }
   if ( ! function_exists( 'get_field' ) ) {
       return;
   }
   if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
       return;
   }

   $post_id = (int) $post_id;
   if ( $post_id <= 0 || wp_is_post_revision( $post_id ) ) {
       return;
   }
   if ( ! in_array( get_post_type( $post_id ), [ 'team', 'founders' ], true ) ) {
       return;
   }

   $running = true;

   foreach ( [ 'field_6899d3922fd7a', 'field_6899c61546384' ] as $field_key ) {
       $raw = get_field( $field_key, $post_id, false );
       if ( empty( $raw ) || is_numeric( $raw ) ) {
           continue;
       }

       $attachment_id = ose_acf_image_value_to_attachment_id( $raw );
       if ( $attachment_id > 0 && get_post_type( $attachment_id ) === 'attachment' ) {
           ose_acf_update_image_field_attachment_id( $field_key, $post_id, $attachment_id );
       }
   }

   ose_repair_featured_image_for_graphql( $post_id );

   $running = false;
}

/**
 * Make a post's Featured Image resolvable by WPGraphQL.
 *
 * Common failure mode (Charo Bajo et al.): Featured Image shows in wp-admin and
 * _thumbnail_id is set, but the attachment is unattached (post_parent = 0) and/or
 * not status "inherit". Public WPGraphQL then returns featuredImage: null and
 * mediaItem(id) is also null — while PHP wp_get_attachment_image_url() still works.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/1999
 */
function ose_repair_featured_image_for_graphql( $post_id ) {
   $thumb_id = (int) get_post_thumbnail_id( $post_id );
   if ( $thumb_id <= 0 ) {
       return false;
   }

   $attachment = get_post( $thumb_id );
   if ( ! $attachment || $attachment->post_type !== 'attachment' ) {
       delete_post_thumbnail( $post_id );
       return true;
   }

   $update = [];
   if ( $attachment->post_status !== 'inherit' ) {
       $update['post_status'] = 'inherit';
   }
   // Unattached media is treated as private by WPGraphQL for public requests.
   if ( (int) $attachment->post_parent !== (int) $post_id ) {
       $update['post_parent'] = (int) $post_id;
   }

   if ( ! empty( $update ) ) {
       $update['ID'] = $thumb_id;
       wp_update_post( $update );
       return true;
   }

   return false;
}

/**
 * WPGraphQL: allow featured-image / media lookups to find attachments that are
 * not strictly "inherit" (publish/private). Without this, admin shows the image
 * and GraphQL returns featuredImage: null.
 */
add_filter(
   'graphql_post_object_connection_query_args',
   function ( $query_args, $source, $args, $context, $info ) {
       $post_type = $query_args['post_type'] ?? null;
       $types     = is_array( $post_type ) ? $post_type : [ $post_type ];

       if ( ! in_array( 'attachment', $types, true ) ) {
           return $query_args;
       }

       $is_specific =
           ! empty( $query_args['p'] ) ||
           ! empty( $query_args['post__in'] ) ||
           ! empty( $query_args['attachment_id'] );

       if ( $is_specific ) {
           $query_args['post_status'] = [ 'inherit', 'publish', 'private' ];
       }

       return $query_args;
   },
   10,
   5
);

/**
 * Bulletproof GraphQL fields: resolve Featured Image via PHP get_post_thumbnail_id()
 * so the Next.js app can still get a URL even if the featuredImage connection fails.
 */
add_action(
   'graphql_register_types',
   function () {
       $resolve_featured_url = function ( $post ) {
           $post_id = 0;
           if ( is_object( $post ) ) {
               $post_id = (int) ( $post->databaseId ?? $post->ID ?? 0 );
           } elseif ( is_array( $post ) ) {
               $post_id = (int) ( $post['databaseId'] ?? $post['ID'] ?? 0 );
           }
           if ( $post_id <= 0 ) {
               return null;
           }
           $thumb_id = (int) get_post_thumbnail_id( $post_id );
           if ( $thumb_id <= 0 ) {
               return null;
           }
           $url = wp_get_attachment_image_url( $thumb_id, 'full' );
           return $url ? $url : null;
       };

       foreach ( [ 'Team', 'Founders' ] as $type_name ) {
           register_graphql_field(
               $type_name,
               'featuredImageUrl',
               [
                   'type'        => 'String',
                   'description' => 'Featured image URL resolved via PHP (works when featuredImage connection is null).',
                   'resolve'     => $resolve_featured_url,
               ]
           );
       }
   }
);

add_action( 'save_post_team', 'ose_normalize_acf_hero_image_fields', 99 );
add_action( 'save_post_founders', 'ose_normalize_acf_hero_image_fields', 99 );

/**
 * One-click repair on Team list screen: normalize attachment status for all
 * published team members that have a Featured Image set.
 */
add_action(
   'admin_init',
   function () {
       if ( ! current_user_can( 'edit_posts' ) ) {
           return;
       }
       if ( empty( $_GET['ose_repair_team_featured'] ) || empty( $_GET['_wpnonce'] ) ) {
           return;
       }
       if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ose_repair_team_featured' ) ) {
           return;
       }

       $ids = get_posts(
           [
               'post_type'      => 'team',
               'post_status'    => 'publish',
               'posts_per_page' => 500,
               'fields'         => 'ids',
               'no_found_rows'  => true,
           ]
       );

       $repaired = 0;
       foreach ( $ids as $id ) {
           if ( ose_repair_featured_image_for_graphql( $id ) ) {
               $repaired++;
           }
       }

       wp_safe_redirect(
           add_query_arg(
               [
                   'ose_team_featured_repaired' => $repaired,
                   'ose_repair_team_featured'   => false,
               ],
               admin_url( 'edit.php?post_type=team' )
           )
       );
       exit;
   }
);

/**
 * Admin notice when team members are missing a Featured Image (portrait headshot).
 * Hero Desktop/Mobile are landscape banners and look "shifted" in the portrait grid.
 */
add_action( 'admin_notices', function () {
   $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
   if ( ! $screen || $screen->id !== 'edit-team' ) {
       return;
   }

   $missing = get_posts( [
       'post_type'              => 'team',
       'post_status'            => 'publish',
       'posts_per_page'         => 50,
       'fields'                 => 'ids',
       'meta_query'             => [
           'relation' => 'OR',
           [
               'key'     => '_thumbnail_id',
               'compare' => 'NOT EXISTS',
           ],
           [
               'key'     => '_thumbnail_id',
               'value'   => '',
               'compare' => '=',
           ],
           [
               'key'     => '_thumbnail_id',
               'value'   => '0',
               'compare' => '=',
           ],
       ],
       'no_found_rows'          => true,
       'update_post_meta_cache' => false,
       'update_post_term_cache' => false,
   ] );

   // Also flag broken attachment IDs.
   $all_ids = get_posts( [
       'post_type'      => 'team',
       'post_status'    => 'publish',
       'posts_per_page' => 200,
       'fields'         => 'ids',
       'no_found_rows'  => true,
   ] );
   $broken = [];
   foreach ( $all_ids as $id ) {
       $thumb = (int) get_post_thumbnail_id( $id );
       if ( $thumb > 0 && get_post_type( $thumb ) !== 'attachment' ) {
           $broken[] = $id;
       }
   }

   $missing = array_values( array_unique( array_merge( $missing ?: [], $broken ) ) );
   if ( empty( $missing ) ) {
       return;
   }

   $names = array_map( function ( $id ) {
       return get_the_title( $id );
   }, array_slice( $missing, 0, 12 ) );

   echo '<div class="notice notice-warning"><p>';
   echo esc_html(
       sprintf(
           /* translators: %d: count of team members */
           _n(
               '%d team member is missing a Featured Image (used for the Who page grid). Hero images alone appear cropped/shifted on the site. Set a portrait headshot as Featured Image for: ',
               '%d team members are missing a Featured Image (used for the Who page grid). Hero images alone appear cropped/shifted on the site. Set a portrait headshot as Featured Image for: ',
               count( $missing )
           ),
           count( $missing )
       )
   );
   echo esc_html( implode( ', ', $names ) );
   if ( count( $missing ) > 12 ) {
       echo '…';
   }
   echo '</p><p>';
   echo '<a class="button button-secondary" href="' . esc_url(
       wp_nonce_url(
           admin_url( 'edit.php?post_type=team&ose_repair_team_featured=1' ),
           'ose_repair_team_featured'
       )
   ) . '">';
   echo esc_html__( 'Repair Team Images', 'your-textdomain' );
   echo '</a> ';
   echo esc_html__( 'Use this if Featured Image shows in admin but the site/GraphQL returns null (fixes attachment status inherit).', 'your-textdomain' );
   echo '</p></div>';
} );

add_action(
   'admin_notices',
   function () {
       $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
       if ( ! $screen || $screen->id !== 'edit-team' ) {
           return;
       }

       if ( ! empty( $_GET['ose_team_featured_repaired'] ) ) {
           $count = (int) $_GET['ose_team_featured_repaired'];
           echo '<div class="notice notice-success is-dismissible"><p>';
           echo esc_html(
               sprintf(
                   /* translators: %d: number of attachments repaired */
                   __( 'Repaired %d Featured Image attachment(s) for GraphQL. Purge site cache if the frontend still shows old data.', 'your-textdomain' ),
                   $count
               )
           );
           echo '</p></div>';
       }

       echo '<div class="notice notice-info"><p>';
       echo '<a class="button button-secondary" href="' . esc_url(
           wp_nonce_url(
               admin_url( 'edit.php?post_type=team&ose_repair_team_featured=1' ),
               'ose_repair_team_featured'
           )
       ) . '">';
       echo esc_html__( 'Repair Team Images.', 'your-textdomain' );
       echo '</a></p></div>';
   }
);

/**
 * Quick Edit only — never clear hero images when the hidden field is empty.
 * An empty hero_desktop_image POST value previously wiped ACF data while the
 * admin UI still showed the image (stored as URL / unresolved attachment ID).
 */
function ose_save_quick_edit_hero_images( $post_id ) {
   if ( ! current_user_can( 'edit_post', $post_id ) ) {
       return;
   }
   if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
       return;
   }
   if ( ! isset( $_POST['_inline_edit'] ) || ! wp_verify_nonce( $_POST['_inline_edit'], 'inlineeditnonce' ) ) {
       return;
   }

   if ( isset( $_POST['hero_desktop_image'] ) ) {
       $attachment_id = intval( $_POST['hero_desktop_image'] );
       if ( $attachment_id > 0 ) {
           update_field( 'field_6899d3922fd7a', $attachment_id, $post_id );
       }
   }

   if ( isset( $_POST['hero_mobile_image'] ) ) {
       $attachment_id = intval( $_POST['hero_mobile_image'] );
       if ( $attachment_id > 0 ) {
           update_field( 'field_6899c61546384', $attachment_id, $post_id );
       }
   }
}

add_action( 'save_post_team', 'ose_save_quick_edit_hero_images' );



// Add custom columns to the Founders post type
add_filter('manage_edit-founders_columns', function($columns) {
   $columns['hero_desktop_image'] = __('Hero Desktop Image');
   $columns['hero_mobile_image'] = __('Hero Mobile Image');
   return $columns;
});

// Show the field values in the columns for founders
add_action('manage_founders_posts_custom_column', function($column, $post_id) {
   if ($column === 'hero_desktop_image') {
       $image = get_field('field_6899d3922fd7a', $post_id);
       $image_id = '';
       
       if ($image && is_array($image) && isset($image['url'])) {
           echo '<img src="' . esc_url($image['url']) . '" alt="' . esc_attr($image['alt']) . '" style="max-width: 50px; height: auto;">';
           $image_id = $image['ID'];
       } elseif ($image && is_numeric($image)) {
           $image_url = wp_get_attachment_image_url($image, 'thumbnail');
           if ($image_url) {
               echo '<img src="' . esc_url($image_url) . '" alt="" style="max-width: 50px; height: auto;">';
           }
           $image_id = $image;
       } elseif ($image && is_string($image)) {
           // Handle case where field returns URL string
           echo '<img src="' . esc_url($image) . '" alt="" style="max-width: 50px; height: auto;">';
           $image_id = attachment_url_to_postid($image);
       }
       
       echo '<span id="hero_desktop_image_' . $post_id . '" style="display: none;">' . esc_html($image_id) . '</span>';
   }
   
   if ($column === 'hero_mobile_image') {
       $image = get_field('field_6899c61546384', $post_id);
       $image_id = '';
       
       if ($image && is_array($image) && isset($image['url'])) {
           echo '<img src="' . esc_url($image['url']) . '" alt="' . esc_attr($image['alt']) . '" style="max-width: 50px; height: auto;">';
           $image_id = $image['ID'];
       } elseif ($image && is_numeric($image)) {
           $image_url = wp_get_attachment_image_url($image, 'thumbnail');
           if ($image_url) {
               echo '<img src="' . esc_url($image_url) . '" alt="" style="max-width: 50px; height: auto;">';
           }
           $image_id = $image;
       } elseif ($image && is_string($image)) {
           // Handle case where field returns URL string
           echo '<img src="' . esc_url($image) . '" alt="" style="max-width: 50px; height: auto;">';
           $image_id = attachment_url_to_postid($image);
       }
       
       echo '<span id="hero_mobile_image_' . $post_id . '" style="display: none;">' . esc_html($image_id) . '</span>';
   }
}, 10, 2);

// Add the quick edit fields to the form for founders
add_action('quick_edit_custom_box', function($column_name, $post_type) {
   if ($post_type !== 'founders') return;
   
   if ($column_name === 'hero_desktop_image') {
   ?>
   <fieldset class="inline-edit-col-right">
       <div class="inline-edit-col">
           <label>
               <span class="title"><?php _e('Hero Desktop Image'); ?></span>
               <span class="input-text-wrap">
                   <input type="hidden" name="hero_desktop_image" class="hero_desktop_image" value="">
                   <button type="button" class="button hero_desktop_image_upload"><?php _e('Select Image'); ?></button>
                   <button type="button" class="button hero_desktop_image_remove" style="display:none;"><?php _e('Remove Image'); ?></button>
                   <div class="hero_desktop_image_preview" style="margin-top: 5px;"></div>
               </span>
           </label>
       </div>
   </fieldset>
   <?php
   }
   
   if ($column_name === 'hero_mobile_image') {
   ?>
   <fieldset class="inline-edit-col-right">
       <div class="inline-edit-col">
           <label>
               <span class="title"><?php _e('Hero Mobile Image'); ?></span>
               <span class="input-text-wrap">
                   <input type="hidden" name="hero_mobile_image" class="hero_mobile_image" value="">
                   <button type="button" class="button hero_mobile_image_upload"><?php _e('Select Image'); ?></button>
                   <button type="button" class="button hero_mobile_image_remove" style="display:none;"><?php _e('Remove Image'); ?></button>
                   <div class="hero_mobile_image_preview" style="margin-top: 5px;"></div>
               </span>
           </label>
       </div>
   </fieldset>
   <?php
   }
}, 10, 2);

// Add JavaScript to populate the quick edit fields for founders
add_action('admin_footer', function() {
   global $post_type;
   if ($post_type !== 'founders') return;

   // Ensure media scripts are loaded
   wp_enqueue_media();
   
   // Print media templates
   wp_print_media_templates();
   
   ?>
   <script>
   jQuery(function($) {
       
       // Handle quick edit population for founders
       $('body').on('click', '.editinline', function() {
           var post_id = $(this).closest('tr').attr('id').replace('post-', '');
           var desktop_image = $('#hero_desktop_image_' + post_id).text();
           var mobile_image = $('#hero_mobile_image_' + post_id).text();
           
           $('input.hero_desktop_image', '.inline-edit-row').val(desktop_image);
           $('input.hero_mobile_image', '.inline-edit-row').val(mobile_image);
           
           // Update previews with attachment IDs
           updateImagePreviewFromID('.hero_desktop_image_preview', desktop_image);
           updateImagePreviewFromID('.hero_mobile_image_preview', mobile_image);
       });
       
       // Handle desktop image upload for founders
       $('body').on('click', '.hero_desktop_image_upload', function() {
           var button = $(this);
           var input = button.siblings('input.hero_desktop_image');
           var preview = button.siblings('.hero_desktop_image_preview');
           var removeBtn = button.siblings('.hero_desktop_image_remove');
           
           // Check if wp.media is available
           if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
               console.log('wp.media not available, attempting to load...');
               // Try to load media scripts dynamically
               if (typeof wp === 'undefined') {
                   alert('WordPress media library is not loaded. Please refresh the page and try again.');
                   return;
               }
               if (typeof wp.media === 'undefined') {
                   alert('Media library is not available. Please refresh the page and try again.');
                   return;
               }
               return;
           }
           
           // Create a new media uploader instance for each click
           var frame = wp.media({
               title: 'Select Hero Desktop Image',
               button: {
                   text: 'Use this image'
               },
               multiple: false,
               library: {
                   type: 'image'
               }
           });
           
           frame.on('select', function() {
               var attachment = frame.state().get('selection').first().toJSON();
               input.val(attachment.id);
               if (attachment.sizes && attachment.sizes.thumbnail) {
                   preview.html('<img src="' + attachment.sizes.thumbnail.url + '" style="max-width: 80px; height: auto;" />');
               } else {
                   preview.html('<img src="' + attachment.url + '" style="max-width: 80px; height: auto;" />');
               }
               removeBtn.show();
           });
           
           frame.open();
       });
       
       // Handle mobile image upload for founders
       $('body').on('click', '.hero_mobile_image_upload', function() {
           var button = $(this);
           var input = button.siblings('input.hero_mobile_image');
           var preview = button.siblings('.hero_mobile_image_preview');
           var removeBtn = button.siblings('.hero_mobile_image_remove');
           
           // Check if wp.media is available
           if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
               console.log('wp.media not available, attempting to load...');
               // Try to load media scripts dynamically
               if (typeof wp === 'undefined') {
                   alert('WordPress media library is not loaded. Please refresh the page and try again.');
                   return;
               }
               if (typeof wp.media === 'undefined') {
                   alert('Media library is not available. Please refresh the page and try again.');
                   return;
               }
               return;
           }
           
           // Create a new media uploader instance for each click
           var frame = wp.media({
               title: 'Select Hero Mobile Image',
               button: {
                   text: 'Use this image'
               },
               multiple: false,
               library: {
                   type: 'image'
               }
           });
           
           frame.on('select', function() {
               var attachment = frame.state().get('selection').first().toJSON();
               input.val(attachment.id);
               if (attachment.sizes && attachment.sizes.thumbnail) {
                   preview.html('<img src="' + attachment.sizes.thumbnail.url + '" style="max-width: 80px; height: auto;" />');
               } else {
                   preview.html('<img src="' + attachment.url + '" style="max-width: 80px; height: auto;" />');
               }
               removeBtn.show();
           });
           
           frame.open();
       });
       
       // Handle remove buttons for founders
       $('body').on('click', '.hero_desktop_image_remove', function() {
           var button = $(this);
           var input = button.siblings('input.hero_desktop_image');
           var preview = button.siblings('.hero_desktop_image_preview');
           input.val('');
           preview.empty();
           button.hide();
       });
       
       $('body').on('click', '.hero_mobile_image_remove', function() {
           var button = $(this);
           var input = button.siblings('input.hero_mobile_image');
           var preview = button.siblings('.hero_mobile_image_preview');
           input.val('');
           preview.empty();
           button.hide();
       });
       
       // Function to update image preview from attachment ID for founders
       function updateImagePreviewFromID(selector, attachmentId) {
           var preview = $(selector);
           var removeBtn = preview.siblings('.hero_desktop_image_remove, .hero_mobile_image_remove');
           
           if (attachmentId && attachmentId.trim() !== '') {
               // Use AJAX to get image URL from attachment ID
               $.ajax({
                   url: ajaxurl,
                   type: 'POST',
                   data: {
                       action: 'get_attachment_url',
                       attachment_id: attachmentId,
                       nonce: '<?php echo wp_create_nonce("get_attachment_url_nonce"); ?>'
                   },
                   success: function(response) {
                       if (response.success && response.data.url) {
                           preview.html('<img src="' + response.data.url + '" style="max-width: 80px; height: auto;" />');
                           removeBtn.show();
                       } else {
                           preview.empty();
                           removeBtn.hide();
                       }
                   },
                   error: function() {
                       preview.empty();
                       removeBtn.hide();
                   }
               });
           } else {
               preview.empty();
               removeBtn.hide();
           }
       }
       
       // Function to update image preview from URL (for backward compatibility) for founders
       function updateImagePreview(selector, imageUrl) {
           var preview = $(selector);
           if (imageUrl && imageUrl.trim() !== '') {
               preview.html('<img src="' + imageUrl + '" style="max-width: 80px; height: auto;" />');
               preview.siblings('.hero_desktop_image_remove, .hero_mobile_image_remove').show();
           } else {
               preview.empty();
               preview.siblings('.hero_desktop_image_remove, .hero_mobile_image_remove').hide();
           }
       }
   });
   </script>
   <?php
});

add_action( 'save_post_founders', 'ose_save_quick_edit_hero_images' );


/**
 * Secure ACF File Uploads (for specific fields inside repeaters)
 */

// -------------------------------------------------
// 1. Store restricted files in a private location
// -------------------------------------------------
// Apply only to our two restricted fields
add_filter('acf/upload_prefilter/key=field_68888890f60b8', 'acf_restrict_file_upload');
add_filter('acf/upload_prefilter/key=field_688889ddf60bb', 'acf_restrict_file_upload');

function acf_restrict_file_upload($errors) {
    $upload_dir = wp_upload_dir();
    $base_dir = isset($upload_dir['basedir']) ? $upload_dir['basedir'] : '';
    $protected_root = $base_dir ? $base_dir . '/protected' : '';

    // Fail early with a clean ACF error instead of a 500 during async-upload.
    if (empty($base_dir) || !is_dir($base_dir) || !is_writable($base_dir)) {
        $errors['acf_protected_upload'] = 'Protected upload is unavailable: uploads directory is not writable.';
        return $errors;
    }

    if (!is_dir($protected_root) && !wp_mkdir_p($protected_root)) {
        $errors['acf_protected_upload'] = 'Protected upload is unavailable: could not create protected directory.';
        return $errors;
    }

    if (!is_writable($protected_root)) {
        $errors['acf_protected_upload'] = 'Protected upload is unavailable: protected directory is not writable.';
        return $errors;
    }

    // Scope the upload_dir override to this upload lifecycle only.
    add_filter('upload_dir', 'acf_private_upload_dir');
    add_filter('wp_handle_upload', 'acf_restrict_file_upload_complete');
    return $errors;
}

function acf_restrict_file_upload_complete($upload) {
    remove_filter('upload_dir', 'acf_private_upload_dir');
    remove_filter('wp_handle_upload', 'acf_restrict_file_upload_complete');
    return $upload;
}

function acf_private_upload_dir($upload) {
    if (strpos($upload['subdir'], '/protected') !== 0) {
        $upload['subdir'] = '/protected' . $upload['subdir'];
        $upload['path']   = $upload['basedir'] . $upload['subdir'];
        $upload['url']    = $upload['baseurl'] . $upload['subdir'];
    }
    return $upload;
}


// -------------------------------------------------
// 2. Serve files through a secure PHP proxy
// -------------------------------------------------
add_action('init', 'serve_protected_file');

function serve_protected_file() {
    if ( ! isset($_GET['protected_file']) ) {
        return;
    }

    // Get Bearer token from Authorization header
    $auth_header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $token = null;
    
    if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
        $token = trim($matches[1]);
    }
    
    // Validate token is present
    // Note: Full token validation happens in Next.js API route before this is called
    // This is a secondary check for defense in depth
    if ( ! $token || empty(trim($token)) ) {
        status_header(401);
        wp_die('Authentication required to access protected files.', 'Unauthorized', ['response' => 401]);
    }
    
    // Basic token format validation (JWT tokens are base64 encoded and have 3 parts)
    $token_parts = explode('.', $token);
    if ( count($token_parts) !== 3 ) {
        status_header(401);
        wp_die('Invalid token format.', 'Unauthorized', ['response' => 401]);
    }
    
    // Optional: You can add more validation here if needed
    // For now, we trust the Next.js API route validation since it already verified
    // the token before making this request

    $file = sanitize_text_field($_GET['protected_file']);
    $upload_dir = wp_upload_dir();
    $base = $upload_dir['basedir'] . '/protected/';
    $path = realpath($base . $file);

    // Security: ensure the requested path is inside /protected/
    if ( ! $path || strpos($path, $base) !== 0 || ! file_exists($path) ) {
        status_header(403);
        wp_die('File not found or access denied.', 'Forbidden', ['response' => 403]);
    }

    // Determine MIME type
    $mime_type = 'application/octet-stream';
    if ( function_exists('mime_content_type') ) {
        $mime_type = mime_content_type($path);
    } elseif ( function_exists('wp_check_filetype') ) {
        $filetype = wp_check_filetype($path);
        if ( $filetype['type'] ) {
            $mime_type = $filetype['type'];
        }
    }

    // Serve file
    header("Content-Type: " . $mime_type);
    header("Content-Length: " . filesize($path));
    header('Content-Disposition: inline; filename="' . basename($path) . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    readfile($path);
    exit;
}

// -------------------------------------------------
// 3. Make GraphQL return proxy URLs instead of direct file URLs
// -------------------------------------------------
add_filter('graphql_acf_register_field', function($config, $field_name, $field_config) {
    if ( in_array($field_config['key'], ['field_68888890f60b8','field_688889ddf60bb']) ) {
        $config['resolve'] = function($root, $args, $context, $info) use ($field_config) {
            $value = get_field($field_config['name'], $root->ID);

            if ( $value ) {
                $upload_dir = wp_upload_dir();
                $protected_url = $upload_dir['baseurl'] . '/protected/';
                $relative = str_replace($protected_url, '', $value);

                return add_query_arg('protected_file', $relative, home_url('/'));
            }
            return null;
        };
    }
    return $config;
}, 10, 3);

// -------------------------------------------------
// 4. Block direct access to protected uploads
// -------------------------------------------------

// Create/update .htaccess file in protected directory to deny direct access
add_action('admin_init', 'ensure_protected_directory_htaccess');
add_action('init', 'ensure_protected_directory_htaccess');

function ensure_protected_directory_htaccess() {
    $upload_dir = wp_upload_dir();
    if (empty($upload_dir['basedir'])) {
        return false;
    }

    $protected_dir = $upload_dir['basedir'] . '/protected';

    // Never risk noisy output during async upload requests.
    if (defined('DOING_AJAX') && DOING_AJAX) {
        return true;
    }

    // Create protected directory if it does not exist.
    if (!is_dir($protected_dir) && !wp_mkdir_p($protected_dir)) {
        return false;
    }

    $htaccess_file = $protected_dir . '/.htaccess';
    $htaccess_content = "# Deny direct access to protected files\n";
    $htaccess_content .= "# Files must be accessed through WordPress proxy endpoint\n";
    $htaccess_content .= "Order deny,allow\n";
    $htaccess_content .= "Deny from all\n";

    // If file exists and content matches, nothing to do.
    if (file_exists($htaccess_file) && is_readable($htaccess_file)) {
        $existing = file_get_contents($htaccess_file);
        if ($existing === $htaccess_content) {
            return true;
        }
    }

    // Avoid warnings/notices that can corrupt uploader JSON.
    if (!is_writable($protected_dir)) {
        return false;
    }

    $bytes = @file_put_contents($htaccess_file, $htaccess_content, LOCK_EX);
    if ($bytes === false) {
        return false;
    }

    return true;
}

// Also block via PHP as a fallback (though .htaccess is primary protection)
// This catches requests that somehow bypass .htaccess
add_action('parse_request', function($wp) {
    $request_uri = $_SERVER['REQUEST_URI'] ?? '';
    
    // Check if this is a direct request to a protected file
    if (strpos($request_uri, '/wp-content/uploads/protected/') !== false) {
        // Check if this is coming through our proxy endpoint (allow it)
        // The proxy endpoint uses ?protected_file= parameter, not direct file path
        if (isset($_GET['protected_file'])) {
            return; // Allow proxy requests
        }
        
        // Block direct access
        header('X-Robots-Tag: noindex');
        status_header(403);
        wp_die('Access denied. Files in this directory are protected and cannot be accessed directly.', 'Forbidden', ['response' => 403]);
    }
}, 1); // Priority 1 to run early

// =============================================================================
// Unified News model (core post + news-sector + is_story / featured flags)
// Legacy stories + portfolio-news CPTs stay registered (GraphQL / relationships)
// but are hidden from the admin menu — editors use News posts.
// =============================================================================

// Relabel core Posts as News in admin
add_action( 'init', function() {
	global $wp_post_types;
	if ( empty( $wp_post_types['post'] ) ) {
		return;
	}
	$labels = &$wp_post_types['post']->labels;
	$labels->name               = 'News';
	$labels->singular_name      = 'News';
	$labels->add_new            = 'Add News';
	$labels->add_new_item       = 'Add News';
	$labels->edit_item          = 'Edit News';
	$labels->new_item           = 'News';
	$labels->view_item          = 'View News';
	$labels->search_items       = 'Search News';
	$labels->not_found          = 'No news found';
	$labels->not_found_in_trash = 'No news found in Trash';
	$labels->all_items          = 'All News';
	$labels->menu_name          = 'News';
	$labels->name_admin_bar     = 'News';
}, 20 );

// News sectors taxonomy on core post
add_action( 'init', function() {
	register_taxonomy( 'news-sector', 'post', [
		'labels' => [
			'name'          => __( 'Sectors', 'your-textdomain' ),
			'singular_name' => __( 'Sector', 'your-textdomain' ),
			'menu_name'     => __( 'Sectors', 'your-textdomain' ),
		],
		'hierarchical'       => true,
		'public'             => true,
		'show_ui'            => true,
		'show_admin_column'  => true,
		'show_in_rest'       => true,
		'show_in_graphql'    => true,
		'graphql_single_name'=> 'newsSector',
		'graphql_plural_name'=> 'newsSectors',
	] );
} );

// Seed the four sector terms (idempotent)
add_action( 'init', function() {
	$sectors = [ 'Deep Tech', 'HealthTech', 'Life Sciences', 'OSE' ];
	foreach ( $sectors as $name ) {
		if ( ! term_exists( $name, 'news-sector' ) ) {
			wp_insert_term( $name, 'news-sector' );
		}
	}
}, 30 );

// Seed the five primary news categories (idempotent)
add_action( 'init', function() {
	$cats = [
		'OSE News',
		'Portfolio News',
		'Ecosystem News',
		'Spotlight',
		'Thought Leadership',
	];
	foreach ( $cats as $name ) {
		if ( ! term_exists( $name, 'category' ) ) {
			wp_insert_term( $name, 'category' );
		}
	}
}, 30 );

// ACF: is_story + featured on News (post)
add_action( 'acf/init', function() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group( [
		'key'    => 'group_ose_news_flags',
		'title'  => 'News flags',
		'fields' => [
			[
				'key'           => 'field_ose_is_story',
				'label'         => 'Story',
				'name'          => 'is_story',
				'type'          => 'true_false',
				'instructions'  => 'Mark as a Story (uses the Stories single layout and Stories carousels on /news).',
				'ui'            => 1,
				'default_value' => 0,
				'show_in_graphql' => true,
				'graphql_field_name' => 'isStory',
			],
			[
				'key'           => 'field_ose_featured',
				'label'         => 'Featured',
				'name'          => 'featured',
				'type'          => 'true_false',
				'instructions'  => 'Show in the Featured News or Featured Stories carousel (depending on the Story flag).',
				'ui'            => 1,
				'default_value' => 0,
				'show_in_graphql' => true,
				'graphql_field_name' => 'featured',
			],
		],
		'location' => [
			[
				[
					'param'    => 'post_type',
					'operator' => '==',
					'value'    => 'post',
				],
			],
		],
		'show_in_graphql'   => true,
		'graphql_field_name'=> 'newsFlags',
	] );
} );

// Fallback GraphQL fields on Post (works even if ACF GraphQL naming differs)
add_action( 'graphql_register_types', function() {
	$bool_resolve = function( $post, $meta_key ) {
		$post_id = is_object( $post ) && isset( $post->databaseId )
			? (int) $post->databaseId
			: ( is_object( $post ) && isset( $post->ID ) ? (int) $post->ID : 0 );
		if ( ! $post_id ) {
			return false;
		}
		if ( function_exists( 'get_field' ) ) {
			return (bool) get_field( $meta_key, $post_id );
		}
		return (bool) get_post_meta( $post_id, $meta_key, true );
	};

	register_graphql_field( 'Post', 'isStory', [
		'type'        => 'Boolean',
		'description' => 'Whether this news item is treated as a Story.',
		'resolve'     => function( $post ) use ( $bool_resolve ) {
			return $bool_resolve( $post, 'is_story' );
		},
	] );

	register_graphql_field( 'Post', 'isFeatured', [
		'type'        => 'Boolean',
		'description' => 'Whether this news item is featured on the News hub.',
		'resolve'     => function( $post ) use ( $bool_resolve ) {
			return $bool_resolve( $post, 'featured' );
		},
	] );
} );

// Admin columns for Story / Featured
add_filter( 'manage_post_posts_columns', function( $columns ) {
	$columns['ose_is_story']  = 'Story';
	$columns['ose_featured']  = 'Featured';
	return $columns;
} );

add_action( 'manage_post_posts_custom_column', function( $column, $post_id ) {
	if ( $column === 'ose_is_story' ) {
		echo get_field( 'is_story', $post_id ) ? 'Yes' : '—';
	}
	if ( $column === 'ose_featured' ) {
		echo get_field( 'featured', $post_id ) ? 'Yes' : '—';
	}
}, 10, 2 );

// Raise WPGraphQL connection cap (default 100). News hub paginates in Next as
// well, but a higher ceiling reduces round-trips.
add_filter( 'graphql_connection_max_query_amount', function() {
	return 1000;
} );

/**
 * Map a legacy stories / portfolio-news post ID to its migrated core post.
 *
 * @param int $legacy_id
 * @return int|null Migrated post ID or null.
 */
function ose_migrated_post_id_for_legacy( $legacy_id ) {
	$legacy_id = (int) $legacy_id;
	if ( $legacy_id <= 0 ) {
		return null;
	}

	$post = get_post( $legacy_id );
	if ( $post && $post->post_type === 'post' ) {
		return $legacy_id;
	}

	foreach ( [ 'stories:' . $legacy_id, 'portfolio-news:' . $legacy_id ] as $meta_value ) {
		$found = get_posts(
			[
				'post_type'              => 'post',
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_key'               => 'migrated_from',
				'meta_value'             => $meta_value,
			]
		);
		if ( ! empty( $found[0] ) ) {
			return (int) $found[0];
		}
	}

	return null;
}

/**
 * Prefer migrated News posts in ACF relationships when available; otherwise
 * keep the original value (legacy CPT rows still resolve while registered).
 *
 * @param mixed $value
 * @param bool  $as_objects
 * @return mixed
 */
function ose_remap_legacy_relationship_value( $value, $as_objects = false ) {
	if ( ! is_array( $value ) || ! $value ) {
		return $value;
	}

	$out = [];
	foreach ( $value as $item ) {
		$is_object = is_object( $item ) && isset( $item->ID );
		$id        = $is_object ? (int) $item->ID : (int) $item;
		if ( $id <= 0 ) {
			$out[] = $item;
			continue;
		}

		$mapped = ose_migrated_post_id_for_legacy( $id );
		if ( ! $mapped || $mapped === $id ) {
			$out[] = $item;
			continue;
		}

		if ( $as_objects ) {
			$post  = get_post( $mapped );
			$out[] = $post ? $post : $item;
		} else {
			$out[] = $mapped;
		}
	}

	return $out;
}

add_filter( 'acf/load_value/type=relationship', function( $value ) {
	return ose_remap_legacy_relationship_value( $value, false );
}, 20 );

add_filter( 'acf/format_value/type=relationship', function( $value ) {
	return ose_remap_legacy_relationship_value( $value, true );
}, 20 );

// Allow Story ACF field groups (flexible content, card excerpt, mobile image)
// to appear on unified News posts so GraphQL `story { … }` resolves on Post.
add_filter( 'acf/location/rule_match/post_type', function( $match, $rule, $screen ) {
	if ( empty( $screen['post_type'] ) || $screen['post_type'] !== 'post' ) {
		return $match;
	}
	// When a group targets stories, also match post (is_story editors use News)
	if ( isset( $rule['value'] ) && $rule['value'] === 'stories' && $rule['operator'] === '==' ) {
		return true;
	}
	return $match;
}, 20, 3 );
