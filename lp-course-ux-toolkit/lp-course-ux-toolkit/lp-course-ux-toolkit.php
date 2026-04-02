<?php
/**
 * Plugin Name: LP Course UX Toolkit
 * Plugin URI:  https://example.com/
 * Description: Adds a LearnPress course notification bar, a course statistics shortcode, and brand button styles for Enroll and Finish Course buttons.
 * Version:     1.0.0
 * Author:      OpenAI
 * Text Domain: lp-course-ux-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LP_Course_UX_Toolkit' ) ) {
	final class LP_Course_UX_Toolkit {
		const VERSION = '1.0.0';

		/**
		 * Prevent duplicate notification output.
		 *
		 * @var bool
		 */
		private static $notification_rendered = false;

		/**
		 * Bootstrap plugin.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
			add_action( 'admin_notices', array( __CLASS__, 'maybe_show_dependency_notice' ) );
			add_action( 'learn-press/before-course-content', array( __CLASS__, 'render_notification_bar' ), 5 );
			add_shortcode( 'lp_course_info', array( __CLASS__, 'render_course_info_shortcode' ) );
		}

		/**
		 * Check LearnPress dependency.
		 *
		 * @return bool
		 */
		private static function has_learnpress() {
			return function_exists( 'learn_press_get_course' ) && function_exists( 'learn_press_get_user' );
		}

		/**
		 * Display a dependency notice in admin when LearnPress is missing.
		 *
		 * @return void
		 */
		public static function maybe_show_dependency_notice() {
			if ( ! is_admin() || ! current_user_can( 'activate_plugins' ) || self::has_learnpress() ) {
				return;
			}

			echo '<div class="notice notice-warning"><p>' . esc_html__( 'LP Course UX Toolkit needs LearnPress to be active before its frontend features can run.', 'lp-course-ux-toolkit' ) . '</p></div>';
		}

		/**
		 * Enqueue frontend CSS and inject button brand styles.
		 *
		 * @return void
		 */
		public static function enqueue_assets() {
			if ( is_admin() ) {
				return;
			}

			$style_handle = 'lp-course-ux-toolkit';

			wp_enqueue_style(
				$style_handle,
				plugins_url( 'assets/css/frontend.css', __FILE__ ),
				array(),
				self::VERSION
			);

			wp_add_inline_style( $style_handle, self::get_brand_button_css() );
		}

		/**
		 * Inline CSS required by the assignment to recolor Enroll and Finish Course buttons.
		 *
		 * @return string
		 */
		private static function get_brand_button_css() {
			return <<<CSS
:root {
	--lpux-brand: #ff7a00;
	--lpux-brand-dark: #e16400;
	--lpux-brand-shadow: rgba(255, 122, 0, 0.24);
}

.learn-press .button-enroll-course,
.learn-press .form-button-finish-course .lp-btn-finish-course,
.single-lp_course .button-enroll-course,
.single-lp_course .lp-btn-finish-course {
	background: var(--lpux-brand) !important;
	border-color: var(--lpux-brand) !important;
	color: #ffffff !important;
	border-radius: 10px !important;
	box-shadow: 0 10px 22px var(--lpux-brand-shadow) !important;
	transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease !important;
}

.learn-press .button-enroll-course:hover,
.learn-press .form-button-finish-course .lp-btn-finish-course:hover,
.single-lp_course .button-enroll-course:hover,
.single-lp_course .lp-btn-finish-course:hover {
	background: var(--lpux-brand-dark) !important;
	border-color: var(--lpux-brand-dark) !important;
	transform: translateY(-1px);
}
CSS;
		}

		/**
		 * Detect a LearnPress single course page.
		 *
		 * @return bool
		 */
		private static function is_single_course_page() {
			$is_course_post_type = defined( 'LP_COURSE_CPT' ) ? is_singular( LP_COURSE_CPT ) : is_singular( 'lp_course' );
			$is_learnpress_page  = function_exists( 'learn_press_is_course' ) ? learn_press_is_course() : false;

			return (bool) ( $is_course_post_type || $is_learnpress_page );
		}

		/**
		 * Render top notification bar on the course page.
		 *
		 * @return void
		 */
		public static function render_notification_bar() {
			if ( self::$notification_rendered || ! self::is_single_course_page() ) {
				return;
			}

			self::$notification_rendered = true;

			$message = 'Đăng nhập để ưu tiên độ học tập!';

			if ( is_user_logged_in() ) {
				$current_user = wp_get_current_user();
				$user_name    = $current_user instanceof WP_User ? $current_user->display_name : '';
				$message      = sprintf(
					'Chào %s, bạn đã sẵn sàng bắt đầu bài học hôm nay chưa?',
					$user_name ? $user_name : 'bạn'
				);
			}

			echo '<div class="lpux-notification-bar" role="status" aria-live="polite">';
			echo '<div class="lpux-notification-bar__inner">';
			echo '<span class="lpux-notification-bar__tag">Học viên mới</span>';
			echo '<span class="lpux-notification-bar__text">' . esc_html( $message ) . '</span>';
			echo '</div>';
			echo '</div>';
		}

		/**
		 * Shortcode callback: [lp_course_info id="xxx"]
		 *
		 * @param array<string,mixed> $atts Shortcode attributes.
		 *
		 * @return string
		 */
		public static function render_course_info_shortcode( $atts ) {
			$atts = shortcode_atts(
				array(
					'id' => 0,
				),
				$atts,
				'lp_course_info'
			);

			$course_id = absint( $atts['id'] );

			if ( ! $course_id && self::is_single_course_page() ) {
				$course_id = get_the_ID();
			}

			if ( ! self::has_learnpress() ) {
				return self::render_notice_box( 'Không thể hiển thị thông tin khóa học vì LearnPress chưa được kích hoạt.' );
			}

			if ( ! $course_id ) {
				return self::render_notice_box( 'Vui lòng truyền ID khóa học. Ví dụ: [lp_course_info id="123"]' );
			}

			$course = learn_press_get_course( $course_id );

			if ( ! $course ) {
				return self::render_notice_box( 'Không tìm thấy khóa học tương ứng với ID đã nhập.' );
			}

			$lesson_count = self::get_lesson_count( $course );
			$duration     = self::get_course_duration( $course_id, $course );
			$status       = self::get_current_user_course_status( $course_id );
			$title        = get_the_title( $course_id );

			ob_start();
			?>
			<div class="lpux-course-info" data-course-id="<?php echo esc_attr( $course_id ); ?>">
				<div class="lpux-course-info__header">
					<div class="lpux-course-info__eyebrow">Shortcode LearnPress</div>
					<h3 class="lpux-course-info__title"><?php echo esc_html( $title ); ?></h3>
				</div>

				<div class="lpux-course-info__grid">
					<div class="lpux-course-info__item">
						<span class="lpux-course-info__label">Số bài học</span>
						<strong class="lpux-course-info__value"><?php echo esc_html( number_format_i18n( $lesson_count ) ); ?></strong>
					</div>

					<div class="lpux-course-info__item">
						<span class="lpux-course-info__label">Tổng thời gian dự kiến</span>
						<strong class="lpux-course-info__value"><?php echo esc_html( $duration ); ?></strong>
					</div>

					<div class="lpux-course-info__item">
						<span class="lpux-course-info__label">Trạng thái của bạn</span>
						<strong class="lpux-course-info__value lpux-course-info__status"><?php echo esc_html( $status ); ?></strong>
					</div>
				</div>
			</div>
			<?php

			return ob_get_clean();
		}

		/**
		 * Render a styled notice box for shortcode errors.
		 *
		 * @param string $message The message to print.
		 *
		 * @return string
		 */
		private static function render_notice_box( $message ) {
			return '<div class="lpux-course-info lpux-course-info--notice">' . esc_html( $message ) . '</div>';
		}

		/**
		 * Get total lesson count for a course.
		 *
		 * @param mixed $course LearnPress course object.
		 *
		 * @return int
		 */
		private static function get_lesson_count( $course ) {
			$lesson_type = defined( 'LP_LESSON_CPT' ) ? LP_LESSON_CPT : 'lp_lesson';

			try {
				if ( is_object( $course ) && method_exists( $course, 'count_items' ) ) {
					return (int) $course->count_items( $lesson_type );
				}
			} catch ( Throwable $exception ) {
				// Fall through to the structural fallback below.
			}

			try {
				if ( is_object( $course ) && method_exists( $course, 'get_full_sections_and_items_course' ) ) {
					$sections = (array) $course->get_full_sections_and_items_course();
					$count    = 0;

					foreach ( $sections as $section ) {
						if ( empty( $section->items ) || ! is_array( $section->items ) ) {
							continue;
						}

						foreach ( $section->items as $item ) {
							if ( isset( $item->type ) && $lesson_type === $item->type ) {
								$count++;
							}
						}
					}

					return $count;
				}
			} catch ( Throwable $exception ) {
				return 0;
			}

			return 0;
		}

		/**
		 * Get the course duration text.
		 *
		 * @param int   $course_id Course ID.
		 * @param mixed $course    LearnPress course object.
		 *
		 * @return string
		 */
		private static function get_course_duration( $course_id, $course ) {
			try {
				if ( is_object( $course ) && method_exists( $course, 'get_duration' ) ) {
					$duration = trim( (string) $course->get_duration() );

					if ( '' !== $duration ) {
						return $duration;
					}
				}
			} catch ( Throwable $exception ) {
				// Fall through to meta fallback.
			}

			$duration = trim( (string) get_post_meta( $course_id, '_lp_duration', true ) );

			return '' !== $duration ? $duration : 'Chưa cập nhật';
		}

		/**
		 * Get current user's status against the course.
		 *
		 * @param int $course_id Course ID.
		 *
		 * @return string
		 */
		private static function get_current_user_course_status( $course_id ) {
			if ( ! is_user_logged_in() ) {
				return 'Chưa đăng ký';
			}

			try {
				$user = learn_press_get_user( get_current_user_id() );

				if ( ! $user ) {
					return 'Chưa đăng ký';
				}

				if ( method_exists( $user, 'has_finished_course' ) && $user->has_finished_course( $course_id ) ) {
					return 'Đã hoàn thành';
				}

				if ( method_exists( $user, 'has_enrolled_course' ) && $user->has_enrolled_course( $course_id ) ) {
					return 'Đã đăng ký';
				}
			} catch ( Throwable $exception ) {
				return 'Chưa đăng ký';
			}

			return 'Chưa đăng ký';
		}
	}
}

LP_Course_UX_Toolkit::init();
