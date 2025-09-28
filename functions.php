<?php
// ===== Theme supports & menu
add_action('after_setup_theme', function () {
  add_theme_support('title-tag');
  add_theme_support('custom-logo', [
    'height'=>60,'width'=>200,'flex-height'=>true,'flex-width'=>true
  ]);
  register_nav_menus(['main_menu' => __('Main Menu','vian')]);
});

// ===== Enqueue (CSS/JS) — CHỈ 1 LẦN
add_action('wp_enqueue_scripts', function () {
  // Fonts + Bootstrap + style.css
  wp_enqueue_style('vian-google-fonts','https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;700&display=swap',[],null);
  wp_enqueue_style('bootstrap-css','https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css',[], '5.3.2');
  wp_enqueue_style('vian-style', get_stylesheet_uri(), ['bootstrap-css'], wp_get_theme()->get('Version'));

  // Main CSS (nếu có)
  $main_css = get_template_directory().'/assets/css/main.css';
  if (file_exists($main_css)) {
    wp_enqueue_style('vian-main', get_template_directory_uri().'/assets/css/main.css', ['vian-style'], filemtime($main_css));
  }

  // Swiper (CSS/JS)
  wp_enqueue_style('swiper','https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',[], '11');
  wp_enqueue_script('bootstrap-js','https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js',[], '5.3.2', true);
  wp_enqueue_script('swiper','https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',[], '11', true);

  // Main JS (phụ thuộc Swiper)
  $main_js = get_template_directory().'/assets/js/main.js';
  if (file_exists($main_js)) {
    wp_enqueue_script('vian-main', get_template_directory_uri().'/assets/js/main.js', ['swiper','bootstrap-js'], filemtime($main_js), true);
  }
});

add_action('wp_enqueue_scripts', function () {
  wp_enqueue_script('vian-header', get_template_directory_uri().'/assets/js/header.js', [], null, true);
});


// ===== CPT: Banner
add_action('init', function () {
  register_post_type('banner', [
    'label' => __('Banners','vian'),
    'public' => true,
    'menu_icon' => 'dashicons-images-alt2',
    'supports' => ['title','editor','thumbnail','page-attributes'],
    'has_archive' => false,
    'show_in_rest' => true,
  ]);
});

/* ========== FOOTER SETTINGS (ACF Free + Polylang) ========== */

/* 1) Tạo / lấy trang "Footer Settings" gốc (ưu tiên VI) */
if ( ! function_exists('vian_footer_base_page_id') ) {
  function vian_footer_base_page_id() {
    $saved = (int) get_option('vian_footer_base_page_id', 0);
    if ( $saved && get_post_status($saved) ) return $saved;

    // Tìm các trang tên Footer Settings (VN/EN)
    $cands = get_posts([
      'post_type'      => 'page',
      's'              => 'Footer Settings',
      'posts_per_page' => -1,
      'fields'         => 'ids',
    ]);

    if ( $cands ) {
      if ( function_exists('pll_get_post_language') ) {
        foreach ( $cands as $pid ) {
          if ( pll_get_post_language($pid) === 'vi' ) {
            update_option('vian_footer_base_page_id', $pid);
            return $pid;
          }
        }
      }
      update_option('vian_footer_base_page_id', $cands[0]);
      return (int) $cands[0];
    }

    // Không có -> tạo trang gốc (VN)
    $page_id = wp_insert_post([
      'post_title'   => 'Footer Settings',
      'post_name'    => 'footer-settings',
      'post_type'    => 'page',
      'post_status'  => 'publish',
      'post_content' => 'Trang cấu hình footer (ACF).',
    ]);
    if ( ! is_wp_error($page_id) && $page_id ) {
      update_option('vian_footer_base_page_id', $page_id);
      return (int) $page_id;
    }
    return 0;
  }
}

/* 2) Lấy ID trang "Footer Settings" THEO ngôn ngữ đang xem */
if ( ! function_exists('vian_footer_settings_id') ) {
  function vian_footer_settings_id() {
    $base = vian_footer_base_page_id();
    if ( $base && function_exists('pll_get_post') && function_exists('pll_current_language') ) {
      $cur = pll_current_language('slug');        // vi | en | ...
      if ( $cur ) {
        $tr = pll_get_post($base, $cur);          // ID bản dịch tương ứng
        if ( $tr ) return (int) $tr;
      }
    }
    return (int) $base;                            // fallback
  }
}

/* 3) Đăng ký ACF Field Group cho tất cả bản dịch của Footer Settings */
add_action('acf/init', function () {
  if ( ! function_exists('acf_add_local_field_group') ) return;

  $base = vian_footer_base_page_id();
  if ( ! $base ) return;

  // Tạo danh sách location: mỗi ngôn ngữ một ID trang
  $locations = [];
  if ( function_exists('pll_languages_list') && function_exists('pll_get_post') ) {
    $langs = pll_languages_list(['fields' => 'slug']);
    foreach ( (array) $langs as $slug ) {
      $pid = pll_get_post($base, $slug);
      if ( $pid ) $locations[] = [ ['param' => 'page', 'operator' => '==', 'value' => $pid] ];
    }
  }
  if ( empty($locations) ) {
    $locations[] = [ ['param' => 'page', 'operator' => '==', 'value' => $base] ];
  }

  acf_add_local_field_group([
    'key'    => 'group_footer_vian_free',
    'title'  => 'Footer – Vị An',
    'fields' => [
      ['key'=>'field_col1_title','label'=>'Tiêu đề cột 1','name'=>'col1_title','type'=>'text','default_value'=>'VỊ AN – CƠM NGON TRÒN VỊ'],
      [
        'key'=>'field_branches','label'=>'Danh sách cơ sở','name'=>'branches','type'=>'repeater','layout'=>'row','button_label'=>'Thêm cơ sở',
        'sub_fields'=>[
          ['key'=>'field_branch_label','label'=>'Nhãn cơ sở (vd: Cơ sở 1)','name'=>'label','type'=>'text'],
          ['key'=>'field_branch_address','label'=>'Địa chỉ','name'=>'address','type'=>'text'],
          ['key'=>'field_branch_hotline','label'=>'Hotline','name'=>'hotline','type'=>'text'],
        ],
      ],
      ['key'=>'field_contact_email','label'=>'Email liên hệ','name'=>'contact_email','type'=>'email'],
      ['key'=>'field_contact_note','label'=>'Ghi chú ngắn','name'=>'contact_note','type'=>'text'],

      ['key'=>'field_col2_title','label'=>'Tiêu đề cột 2','name'=>'col2_title','type'=>'text','default_value'=>'Giờ mở cửa'],
      ['key'=>'field_open_morning','label'=>'Sáng','name'=>'open_morning','type'=>'text','default_value'=>'Sáng: 10h - 14h'],
      ['key'=>'field_open_evening','label'=>'Chiều','name'=>'open_evening','type'=>'text','default_value'=>'Chiều: 18h - 22h'],
      ['key'=>'field_open_note','label'=>'Ghi chú ngày mở cửa','name'=>'open_note','type'=>'text','default_value'=>'Tất cả các ngày trong tuần'],

      ['key'=>'field_col3_title','label'=>'Tiêu đề cột 3','name'=>'col3_title','type'=>'text','default_value'=>'Mạng xã hội'],
      [
        'key'=>'field_socials','label'=>'Mạng xã hội','name'=>'socials','type'=>'repeater','layout'=>'table','button_label'=>'Thêm kênh',
        'sub_fields'=>[
          ['key'=>'field_social_platform','label'=>'Nền tảng','name'=>'platform','type'=>'select','return_format'=>'value',
           'choices'=>['facebook'=>'Facebook','youtube'=>'YouTube','instagram'=>'Instagram','tiktok'=>'TikTok']],
          ['key'=>'field_social_url','label'=>'URL','name'=>'url','type'=>'url'],
        ],
      ],

      ['key'=>'field_copyright','label'=>'Copyright','name'=>'copyright','type'=>'text','default_value'=>'Copyright © '.date('Y').' Vị An – Cơm ngon tròn vị. All rights reserved.'],
      [
        'key'=>'field_footer_links','label'=>'Liên kết dưới (vd: Bảo mật | Liên hệ)','name'=>'footer_links','type'=>'repeater','layout'=>'table','button_label'=>'Thêm liên kết',
        'sub_fields'=>[
          ['key'=>'field_flink_label','label'=>'Nhãn','name'=>'label','type'=>'text'],
          ['key'=>'field_flink_url','label'=>'URL','name'=>'url','type'=>'url'],
        ],
      ],
    ],
    'location' => $locations,
    'active'   => true,
  ]);
});

/* 4) Nạp CSS footer */
add_action('wp_enqueue_scripts', function () {
  wp_enqueue_style('vian-footer', get_template_directory_uri() . '/assets/css/footer.css', [], null);
});
