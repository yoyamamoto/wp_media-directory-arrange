<?php
/**
 * 管理画面と移動先プレビュー。
 */

defined( 'ABSPATH' ) || exit;

class Media_Directory_Arrange {
	private static $instance;
	private $capability;
	private $setting;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->capability = apply_filters( 'media_directory_arrange_cap', 'manage_options' );
		$this->setting = Setting::get_instance();
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_filter( 'bulk_actions-upload', array( $this, 'mda_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-upload', array( $this, 'mda_bulk_action_handler' ), 10, 3 );
	}

	public function add_admin_menu() {
		add_management_page( 'メディア自動整理', 'メディア自動整理', $this->capability, 'media-directory-arrange', array( $this, 'mda_interface' ) );
	}

	public function mda_bulk_actions( $actions ) {
		if ( current_user_can( $this->capability ) ) {
			$actions['media_directory_arrange'] = '移動先を確認';
		}
		return $actions;
	}

	public function mda_bulk_action_handler( $redirect, $action, $ids ) {
		if ( 'media_directory_arrange' !== $action || ! current_user_can( $this->capability ) || empty( $ids ) ) {
			return $redirect;
		}
		check_admin_referer( 'bulk-media' );
		return add_query_arg( 'ids', implode( ',', array_map( 'absint', $ids ) ), admin_url( 'tools.php?page=media-directory-arrange' ) );
	}

	public function mda_interface() {
		if ( ! current_user_can( $this->capability ) ) {
			wp_die( 'この画面を表示する権限がありません。' );
		}

		$page = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$selected = isset( $_GET['ids'] );
		$raw_ids = $selected && is_string( $_GET['ids'] ) ? wp_unslash( $_GET['ids'] ) : '';
		$ids = wp_parse_id_list( $raw_ids );
		$query = new WP_Query( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'post__in'       => $selected ? ( $ids ?: array( 0 ) ) : array(),
			'posts_per_page' => 50,
			'paged'          => $page,
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'fields'         => 'ids',
		) );
		?>
		<div class="wrap">
			<h1>メディア自動整理</h1>
			<p>保存先テンプレートを適用した場合のパスを表示します。</p>
			<p><a href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>">メディアライブラリ</a></p>
			<table class="widefat striped">
				<thead><tr><th>ID</th><th>現在のファイル</th><th>移動先候補</th></tr></thead>
				<tbody>
				<?php foreach ( $query->posts as $id ) : ?>
					<?php if ( ! current_user_can( 'edit_post', $id ) ) { continue; } ?>
					<?php $file = get_attached_file( $id ); ?>
					<tr>
						<td><?php echo esc_html( $id ); ?></td>
						<td><?php echo esc_html( $file ?: '未登録' ); ?></td>
						<td><?php echo esc_html( $file ? trailingslashit( $this->setting->get_upload_path( $id )['path'] ) . wp_basename( $file ) : '計算対象外' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			echo wp_kses_post( paginate_links( array(
				'current' => $page,
				'total'   => $query->max_num_pages,
			) ) ?? '' );
			?>
		</div>
		<?php
	}
}
