<?php
/**
 * Tema Portal ONE News — Studio Eleve.
 * Tudo em português. Áreas: destaque, Santa Luzia, canal exclusivo, colunistas,
 * Grande BH e Minas, vídeos, vitrine de anunciantes, editorias, mais lidas, anuncie.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- configuração básica ---------- */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_image_size( 'po-card', 800, 500, true );
	add_image_size( 'po-mini', 240, 240, true );
	register_nav_menus( array( 'principal' => 'Menu de editorias (topo)', 'rodape' => 'Menu do rodapé' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'po-fontes', 'https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'po-tema', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	wp_enqueue_script( 'po-tema', get_template_directory_uri() . '/assets/tema.js', array(), wp_get_theme()->get( 'Version' ), true );

	if ( is_category( array( 'esporte', 'atletico', 'cruzeiro', 'america' ) ) ) {
		wp_enqueue_script( 'po-placar-vivo', get_template_directory_uri() . '/assets/placar-vivo.js', array(), wp_get_theme()->get( 'Version' ), true );
		wp_localize_script( 'po-placar-vivo', 'poPlacar', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
	}

	if ( is_front_page() ) {
		wp_enqueue_script( 'po-placar-home', get_template_directory_uri() . '/assets/placar-home.js', array(), wp_get_theme()->get( 'Version' ), true );
		$cats = array();
		foreach ( array( 'atletico', 'cruzeiro', 'america' ) as $slug ) {
			$c = get_category_by_slug( $slug );
			if ( $c ) $cats[ $slug ] = get_category_link( $c );
		}
		wp_localize_script( 'po-placar-home', 'poPlacar', array(
			'ajax'       => admin_url( 'admin-ajax.php' ),
			'categorias' => $cats,
		) );
	}
} );

/* ---------- conteúdos extras ---------- */
add_action( 'init', function () {
	register_post_type( 'po_video', array(
		'label' => 'Vídeos', 'public' => true, 'menu_icon' => 'dashicons-video-alt3', 'has_archive' => 'videos',
		'rewrite' => array( 'slug' => 'video' ), 'supports' => array( 'title', 'thumbnail', 'editor' ), 'show_in_rest' => true,
		'labels' => array( 'name' => 'Vídeos', 'singular_name' => 'Vídeo', 'add_new_item' => 'Adicionar vídeo' ),
	) );
	register_post_type( 'po_anuncio', array(
		'label' => 'Anúncios', 'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-megaphone',
		'supports' => array( 'title', 'thumbnail' ), 'show_in_rest' => true,
		'labels' => array( 'name' => 'Anúncios', 'singular_name' => 'Anúncio', 'add_new_item' => 'Adicionar anúncio' ),
	) );
	register_post_type( 'po_inscrito', array(
		'label' => 'Cadastros', 'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-groups',
		'supports' => array( 'title' ), 'capabilities' => array( 'create_posts' => 'do_not_allow' ), 'map_meta_cap' => true,
		'labels' => array( 'name' => 'Cadastros (canal e anúncios)', 'singular_name' => 'Cadastro' ),
	) );
	foreach ( array( 'po_resumos', 'po_linha_fina', 'po_credito_foto', 'po_fonte' ) as $k ) {
		register_post_meta( 'post', $k, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
	}
	register_post_meta( 'po_video', 'po_url', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
	foreach ( array( 'po_posicao', 'po_link', 'po_preco', 'po_texto', 'po_colunista' ) as $k ) {
		register_post_meta( 'po_anuncio', $k, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
	}
} );

/* ---------- caixas de campos no painel ---------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'po_post', 'Portal ONE News: destaque', 'po_box_post', 'post', 'normal', 'high' );
	add_meta_box( 'po_video', 'Link do vídeo', 'po_box_video', 'po_video', 'normal', 'high' );
	add_meta_box( 'po_anuncio', 'Dados do anúncio', 'po_box_anuncio', 'po_anuncio', 'normal', 'high' );
	add_meta_box( 'po_inscrito', 'Dados do cadastro', 'po_box_inscrito', 'po_inscrito', 'normal', 'high' );
} );
function po_campo( $id, $rot, $val, $tipo = 'text', $ajuda = '' ) {
	echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $rot ) . '</strong></label><br>';
	if ( 'textarea' === $tipo ) echo '<textarea style="width:100%" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '">' . esc_textarea( $val ) . '</textarea>';
	else echo '<input style="width:100%" type="' . esc_attr( $tipo ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '" value="' . esc_attr( $val ) . '">';
	if ( $ajuda ) echo '<br><small>' . esc_html( $ajuda ) . '</small>';
	echo '</p>';
}
function po_box_post( $p ) {
	wp_nonce_field( 'po_salvar', 'po_nonce' );
	po_campo( 'po_linha_fina', 'Linha fina (resumo abaixo do título)', get_post_meta( $p->ID, 'po_linha_fina', true ) );
	po_campo( 'po_resumos', 'Resumos do destaque (um por linha)', get_post_meta( $p->ID, 'po_resumos', true ), 'textarea', 'Aparecem como tópicos embaixo da manchete quando a notícia for o destaque principal.' );
	po_campo( 'po_credito_foto', 'Crédito da foto', get_post_meta( $p->ID, 'po_credito_foto', true ) );
	po_campo( 'po_fonte', 'Fonte', get_post_meta( $p->ID, 'po_fonte', true ) );
	echo '<p><small>Para virar o destaque principal da página inicial, marque "Fixar no topo do blog" no painel do lado.</small></p>';
}
function po_box_video( $p ) {
	wp_nonce_field( 'po_salvar', 'po_nonce' );
	po_campo( 'po_url', 'Link do YouTube ou do Instagram', get_post_meta( $p->ID, 'po_url', true ), 'url', 'Cole o link do vídeo. Ele toca dentro do site.' );
}
function po_box_anuncio( $p ) {
	wp_nonce_field( 'po_salvar', 'po_nonce' );
	$pos = get_post_meta( $p->ID, 'po_posicao', true );
	echo '<p><label for="po_posicao"><strong>Onde aparece</strong></label><br><select id="po_posicao" name="po_posicao">';
	foreach ( array( 'topo' => 'Banner grande 1 – no alto, logo na entrada (970 × 90)', 'meio' => 'Banner grande 2 – meio da página inicial (970 × 90)', 'lateral' => 'Banner quadrado 1 (300 × 250)', 'lateral2' => 'Banner quadrado 2 (300 × 250)', 'vitrine' => 'Vitrine de produto', 'videos' => 'Patrocínio da seção de vídeos', 'coluna' => 'Patrocinador de uma coluna (escolha o colunista abaixo)', 'portal-luziense' => 'Patrocinador do Portal Luziense', 'portal-comercio' => 'Patrocinador do Portal Comércio', 'portal-politica' => 'Patrocinador do Portal Política' ) as $v => $r ) {
		echo '<option value="' . esc_attr( $v ) . '"' . selected( $pos, $v, false ) . '>' . esc_html( $r ) . '</option>';
	}
	echo '</select></p>';
	$col = get_post_meta( $p->ID, 'po_colunista', true );
	echo '<p><label for="po_colunista"><strong>Colunista patrocinado (só para "Patrocinador de uma coluna")</strong></label><br><select id="po_colunista" name="po_colunista"><option value="">—</option>';
	foreach ( po_lista_colunistas( 100 ) as $u ) echo '<option value="' . esc_attr( $u->ID ) . '"' . selected( $col, (string) $u->ID, false ) . '>' . esc_html( $u->display_name . ' · ' . get_user_meta( $u->ID, 'po_coluna', true ) ) . '</option>';
	echo '</select></p>';
	po_campo( 'po_link', 'Link (site ou WhatsApp do anunciante)', get_post_meta( $p->ID, 'po_link', true ), 'url', 'WhatsApp: https://wa.me/5531999999999' );
	po_campo( 'po_inicio', 'Começa a aparecer em', get_post_meta( $p->ID, 'po_inicio', true ), 'date', 'Deixe vazio para começar já.' );
	po_campo( 'po_fim', 'Sai do ar depois de', get_post_meta( $p->ID, 'po_fim', true ), 'date', 'Deixe vazio para ficar no ar até você tirar.' );
	po_campo( 'po_preco', 'Preço (só para vitrine)', get_post_meta( $p->ID, 'po_preco', true ) );
	po_campo( 'po_texto', 'Texto curto (só para vitrine)', get_post_meta( $p->ID, 'po_texto', true ) );
	echo '<p><small>Use a "Imagem destacada" (no lado direito) para a arte do banner, no tamanho certo: 970 × 90 para os banners grandes e 300 × 250 para os quadrados. Se houver mais de um anúncio no mesmo espaço, eles se revezam a cada visita.</small></p>';
}
function po_box_inscrito( $p ) {
	foreach ( array( 'po_tipo' => 'Tipo', 'po_nome' => 'Nome', 'po_whats' => 'WhatsApp', 'po_bairro' => 'Cidade ou bairro', 'po_empresa' => 'Empresa', 'po_formato' => 'Formato de anúncio' ) as $k => $r ) {
		$v = get_post_meta( $p->ID, $k, true );
		if ( $v ) echo '<p><strong>' . esc_html( $r ) . ':</strong> ' . esc_html( $v ) . '</p>';
	}
}
add_action( 'save_post', function ( $id ) {
	if ( ! isset( $_POST['po_nonce'] ) || ! wp_verify_nonce( $_POST['po_nonce'], 'po_salvar' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $id ) ) return;
	foreach ( array( 'po_linha_fina', 'po_credito_foto', 'po_fonte', 'po_preco', 'po_texto', 'po_posicao', 'po_colunista', 'po_inicio', 'po_fim' ) as $k ) {
		if ( isset( $_POST[ $k ] ) ) update_post_meta( $id, $k, sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) );
	}
	if ( isset( $_POST['po_resumos'] ) ) update_post_meta( $id, 'po_resumos', sanitize_textarea_field( wp_unslash( $_POST['po_resumos'] ) ) );
	foreach ( array( 'po_url', 'po_link' ) as $k ) {
		if ( isset( $_POST[ $k ] ) ) update_post_meta( $id, $k, esc_url_raw( wp_unslash( $_POST[ $k ] ) ) );
	}
} );

/* ---------- colunistas: campos no perfil do usuário ---------- */
function po_campos_usuario( $u ) { ?>
	<h2>Colunista do Portal</h2>
	<table class="form-table">
		<tr><th><label for="po_coluna">Nome da coluna</label></th><td><input type="text" id="po_coluna" name="po_coluna" class="regular-text" value="<?php echo esc_attr( get_user_meta( $u->ID, 'po_coluna', true ) ); ?>"><p class="description">Preencha para a pessoa aparecer na seção Colunistas.</p></td></tr>
		<tr><th><label for="po_quem">Quem é</label></th><td><input type="text" id="po_quem" name="po_quem" class="regular-text" value="<?php echo esc_attr( get_user_meta( $u->ID, 'po_quem', true ) ); ?>"><p class="description">Uma linha curta. Ex.: "Advogado e professor de direito". O texto mais longo vai em "Informações biográficas", acima.</p></td></tr>
		<tr><th><label for="po_foto">Link da foto do colunista</label></th><td><input type="url" id="po_foto" name="po_foto" class="regular-text" value="<?php echo esc_attr( get_user_meta( $u->ID, 'po_foto', true ) ); ?>"><p class="description">Envie a foto na Biblioteca de Mídia e cole o link aqui.</p></td></tr>
	</table>
<?php }
add_action( 'show_user_profile', 'po_campos_usuario' );
add_action( 'edit_user_profile', 'po_campos_usuario' );
function po_salvar_usuario( $id ) {
	if ( ! current_user_can( 'edit_user', $id ) ) return;
	if ( isset( $_POST['po_coluna'] ) ) update_user_meta( $id, 'po_coluna', sanitize_text_field( wp_unslash( $_POST['po_coluna'] ) ) );
	if ( isset( $_POST['po_quem'] ) ) update_user_meta( $id, 'po_quem', sanitize_text_field( wp_unslash( $_POST['po_quem'] ) ) );
	if ( isset( $_POST['po_foto'] ) ) update_user_meta( $id, 'po_foto', esc_url_raw( wp_unslash( $_POST['po_foto'] ) ) );
}
add_action( 'personal_options_update', 'po_salvar_usuario' );
add_action( 'edit_user_profile_update', 'po_salvar_usuario' );

/* ---------- links do WhatsApp (canal e contato) ---------- */
define( 'PO_CANAL_PADRAO', 'https://whatsapp.com/channel/0029VbAl1JQLSmbejLg0uN0I' );
define( 'PO_ZAP_PADRAO', '5531992371702' );
function po_canal_link() { $l = get_theme_mod( 'po_canal_link' ); return $l ? $l : PO_CANAL_PADRAO; }
function po_zap_numero() { $n = preg_replace( '/\D/', '', (string) get_theme_mod( 'po_whats_noticia' ) ); return $n ? $n : PO_ZAP_PADRAO; }
function po_zap_contato() { return 'https://wa.me/' . po_zap_numero() . '?text=' . rawurlencode( 'Olá, Portal ONE News! Quero enviar uma denúncia / sugestão / reclamação: ' ); }
function po_icone_zap() { return '<svg class="zap-i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.700 6.700 0 0 1-3.300-2.900c-.2-.4.2-.4.700-1.300.1-.2 0-.3 0-.5l-.8-1.800c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.200c0 1.300.9 2.600 1.100 2.800.1.200 1.900 2.900 4.600 4 1.700.7 2.400.8 3.200.7.500-.1 1.500-.6 1.700-1.200.2-.6.2-1.100.2-1.200-.1-.2-.3-.2-.5-.3z"/></svg>'; }

/* ---------- link da página de denúncia (Correspondente Cidadão) ---------- */
function po_denuncia_link() {
	$cache = get_transient( 'po_denuncia_url' );
	if ( $cache ) return $cache;
	$pags = get_posts( array(
		'post_type'      => 'page',
		'posts_per_page' => 1,
		'post_status'    => 'publish',
		'meta_key'       => '_wp_page_template',
		'meta_value'     => 'page-denuncia.php',
	) );
	$url = $pags ? get_permalink( $pags[0] ) : home_url( '/denuncia/' );
	set_transient( 'po_denuncia_url', $url, HOUR_IN_SECONDS );
	return $url;
}

/* ---------- personalizar: links do WhatsApp ---------- */
add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'po_contato', array( 'title' => 'Portal ONE News: WhatsApp e textos', 'priority' => 30 ) );
	$campos = array(
		'po_canal_link' => array( 'Link do canal exclusivo no WhatsApp', PO_CANAL_PADRAO ),
		'po_whats_comercial' => array( 'WhatsApp comercial (só números, com DDD)', '' ),
		'po_whats_noticia' => array( 'WhatsApp para o leitor mandar denúncia, sugestão ou reclamação (só números, com DDD)', PO_ZAP_PADRAO ),
		'po_seguidores' => array( 'Número de seguidores no Instagram (texto)', '137 mil' ),
		'po_aviso' => array( 'Faixa de aviso no topo (deixe vazio para esconder)', '' ),
			'po_logo_comercio' => array( 'Trocar a logo do Portal Comércio (link de PNG branca; vazio = logo do tema)', '' ),
			'po_logo_politica' => array( 'Trocar a logo do Portal Política (link de PNG branca; vazio = logo do tema)', '' ),
			'po_youtube' => array( 'Link do canal no YouTube', '' ),
			'po_instagram' => array( 'Link do Instagram', 'https://www.instagram.com/portalonenews/' ),
	);
	foreach ( $campos as $id => $d ) {
		$c->add_setting( $id, array( 'default' => $d[1], 'sanitize_callback' => 'sanitize_text_field' ) );
		$c->add_control( $id, array( 'label' => $d[0], 'section' => 'po_contato', 'type' => 'text' ) );
	}
} );

/* ---------- formulários: canal exclusivo e anuncie ---------- */
function po_receber_form() {
	if ( ! isset( $_POST['po_form_nonce'] ) || ! wp_verify_nonce( $_POST['po_form_nonce'], 'po_form' ) ) wp_die( 'Formulário expirado. Volte e tente de novo.' );
	if ( ! empty( $_POST['site'] ) ) wp_safe_redirect( home_url( '/' ) ) && exit; // armadilha de robô
	$tipo = ( isset( $_POST['po_tipo'] ) && 'anuncie' === $_POST['po_tipo'] ) ? 'anuncie' : 'canal';
	$d = array();
	foreach ( array( 'po_nome', 'po_whats', 'po_bairro', 'po_empresa', 'po_formato' ) as $k ) {
		$d[ $k ] = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
	}
	$id = wp_insert_post( array( 'post_type' => 'po_inscrito', 'post_status' => 'publish', 'post_title' => ( 'canal' === $tipo ? 'Canal: ' : 'Anúncio: ' ) . $d['po_nome'] . ' ' . $d['po_whats'] ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, 'po_tipo', 'canal' === $tipo ? 'Canal exclusivo' : 'Quer anunciar' );
		foreach ( $d as $k => $v ) update_post_meta( $id, $k, $v );
	}
	if ( 'canal' === $tipo && get_theme_mod( 'po_canal_link' ) ) wp_redirect( get_theme_mod( 'po_canal_link' ) );
	else wp_safe_redirect( add_query_arg( 'enviado', $tipo, home_url( '/' ) ) . '#' . ( 'canal' === $tipo ? 'canal' : 'anuncie' ) );
	exit;
}
add_action( 'admin_post_nopriv_po_form', 'po_receber_form' );
add_action( 'admin_post_po_form', 'po_receber_form' );

/* ---------- SEO: meta description, Open Graph, Twitter Card, dados estruturados ---------- */

/** Remove a exposição da versão do WordPress no <head> (segurança, não afeta ranqueamento). */
remove_action( 'wp_head', 'wp_generator' );

/** Descrição de 150-160 caracteres para a página atual: linha fina da matéria, descrição do portal/categoria, ou a descrição padrão do site. */
function po_meta_descricao() {
	$texto = '';
	if ( is_singular( 'post' ) || is_singular( 'po_video' ) ) {
		$texto = get_post_meta( get_the_ID(), 'po_linha_fina', true );
		if ( ! $texto ) $texto = get_the_excerpt();
	} elseif ( is_category() ) {
		$t = get_queried_object();
		$portal = get_query_var( 'po_portal' );
		$todos  = po_portais();
		if ( $portal && isset( $todos[ $portal ] ) ) {
			$texto = $todos[ $portal ]['desc'] . ' Um portal do ecossistema Portal ONE News.';
		} else {
			$texto = 'Acompanhe as últimas notícias de ' . $t->name . ' no Portal ONE News, o maior ecossistema de notícias da Região Metropolitana de Belo Horizonte.';
		}
	} elseif ( is_author() ) {
		$u = get_queried_object();
		$texto = $u->description ? $u->description : 'Coluna de ' . $u->display_name . ' no Portal ONE News.';
	} elseif ( is_search() ) {
		$texto = 'Resultados da busca por "' . get_search_query() . '" no Portal ONE News.';
	}
	if ( ! $texto ) $texto = get_bloginfo( 'description' );
	if ( ! $texto ) $texto = 'Portal ONE News — o maior ecossistema de notícias da Região Metropolitana de Belo Horizonte: Santa Luzia, BH, Grande BH, Minas, política, esporte e comércio.';
	$texto = trim( wp_strip_all_tags( $texto ) );
	if ( mb_strlen( $texto ) > 160 ) $texto = mb_substr( $texto, 0, 157 ) . '...';
	return $texto;
}

/** Imagem representativa da página atual (para Open Graph/Twitter), com fallback para a logo do portal. */
function po_meta_imagem() {
	if ( is_singular() && has_post_thumbnail() ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
		if ( $src ) return $src[0];
	}
	return get_template_directory_uri() . '/assets/logo.png';
}

/** URL canônica da página atual (home, categoria ou matéria). */
function po_meta_canonical() {
	if ( is_front_page() ) return home_url( '/' );
	if ( is_singular() ) return get_permalink();
	if ( is_category() ) return get_category_link( get_queried_object() );
	if ( is_author() ) return get_author_posts_url( get_queried_object_id() );
	global $wp;
	return home_url( add_query_arg( array(), $wp->request ) );
}

add_action( 'wp_head', function () {
	$titulo = wp_get_document_title();
	$desc   = po_meta_descricao();
	$img    = po_meta_imagem();
	$url    = po_meta_canonical();

	echo "\n" . '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";

	echo '<meta property="og:site_name" content="Portal ONE News">' . "\n";
	echo '<meta property="og:locale" content="pt_BR">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $titulo ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";

	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $titulo ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $img ) . '">' . "\n";

	if ( is_singular( 'post' ) ) {
		$id = get_the_ID();
		$autor = get_the_author_meta( 'display_name', get_post_field( 'post_author', $id ) );
		$dados = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'NewsArticle',
			'headline'         => get_the_title( $id ),
			'description'      => $desc,
			'image'            => array( $img ),
			'datePublished'    => get_the_date( 'c', $id ),
			'dateModified'     => get_the_modified_date( 'c', $id ),
			'mainEntityOfPage' => $url,
			'author'           => array( '@type' => 'Person', 'name' => $autor ? $autor : 'Portal ONE News' ),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => 'Portal ONE News',
				'logo'  => array( '@type' => 'ImageObject', 'url' => get_template_directory_uri() . '/assets/logo.png' ),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $dados, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}

	if ( is_front_page() ) {
		$dados = array(
			'@context' => 'https://schema.org',
			'@type'    => 'NewsMediaOrganization',
			'name'     => 'Portal ONE News',
			'url'      => home_url( '/' ),
			'logo'     => get_template_directory_uri() . '/assets/logo.png',
			'description' => $desc,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $dados, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
}, 1 );

/* ---------- mais lidas: contador simples ---------- */
add_action( 'wp_head', function () {
	if ( is_single() && ! is_user_logged_in() ) {
		$id = get_the_ID();
		update_post_meta( $id, 'po_views', (int) get_post_meta( $id, 'po_views', true ) + 1 );
	}
} );

/* ---------- utilidades usadas nos modelos ---------- */
function po_editoria( $id = null ) {
	$cats = get_the_category( $id );
	if ( ! $cats ) return null;
	foreach ( $cats as $c ) if ( 'santa-luzia' === $c->slug ) return $c;
	foreach ( $cats as $c ) if ( 'uncategorized' !== $c->slug && (int) get_option( 'default_category' ) !== $c->term_id ) return $c;
	return null;
}
function po_hora( $id = null ) {
	$t = get_post_time( 'U', true, $id );
	if ( wp_date( 'Ymd' ) === wp_date( 'Ymd', $t ) ) return 'Hoje, ' . wp_date( 'H:i', $t );
	if ( wp_date( 'Ymd', time() - DAY_IN_SECONDS ) === wp_date( 'Ymd', $t ) ) return 'Ontem, ' . wp_date( 'H:i', $t );
	return wp_date( 'd/m/Y', $t );
}
function po_data_hoje() {
	$dias = array( 'Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado' );
	$meses = array( 1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' );
	return $dias[ (int) wp_date( 'w' ) ] . ', ' . wp_date( 'j' ) . ' de ' . $meses[ (int) wp_date( 'n' ) ] . ' de ' . wp_date( 'Y' );
}
/** Cor da editoria (títulos coloridos no modelo Globo). */
function po_cor( $id ) {
	$c = po_editoria( $id );
	if ( ! $c ) return 'azul';
	$slugs = array( $c->slug );
	if ( $c->parent ) { $pai = get_category( $c->parent ); if ( $pai && ! is_wp_error( $pai ) ) $slugs[] = $pai->slug; }
	$mapa = array( 'esporte' => 'verde', 'entretenimento' => 'laranja', 'politica' => 'preto', 'comercio' => 'comercio', 'luto' => 'preto' );
	foreach ( $slugs as $sl ) if ( isset( $mapa[ $sl ] ) ) return $mapa[ $sl ];
	return 'azul';
}
/** Ícone (SVG simples, sem depender de nenhum serviço externo) para os botões de compartilhar. */
function po_icone( $nome ) {
	$svgs = array(
		'whatsapp'     => '<path d="M17.47 14.38c-.3-.15-1.73-.85-2-.95-.27-.1-.47-.15-.67.15s-.77.95-.94 1.15-.35.22-.64.07a8.2 8.2 0 0 1-2.42-1.49 9.1 9.1 0 0 1-1.68-2.08c-.18-.3 0-.46.13-.6.13-.14.3-.35.44-.52a2 2 0 0 0 .3-.5.55.55 0 0 0 0-.52c-.08-.15-.68-1.62-.93-2.22s-.49-.5-.67-.5h-.57a1.1 1.1 0 0 0-.79.37A3.33 3.33 0 0 0 6 8.65a5.8 5.8 0 0 0 1.22 3.07 13.27 13.27 0 0 0 5.1 4.5c.71.3 1.27.49 1.7.62.72.23 1.37.2 1.89.12.58-.09 1.73-.71 1.97-1.39s.25-1.27.17-1.39-.27-.2-.57-.35z"/><path d="M12 2a10 10 0 0 0-8.6 15.08L2 22l5.07-1.33A10 10 0 1 0 12 2zm0 18.1a8.1 8.1 0 0 1-4.12-1.13l-.3-.17-3.07.8.82-3-.19-.31A8.12 8.12 0 1 1 12 20.1z"/>',
		'facebook'     => '<path d="M14.5 8.5h2V5.6c-.35-.05-1.54-.15-2.92-.15-2.9 0-4.88 1.78-4.88 5.03v2.6H6v3.3h2.7V22h3.4v-7.62h2.6l.4-3.3h-3V11c0-.95.26-1.5 1.4-1.5z"/>',
		'x'            => '<path d="M17.5 3h2.9l-6.4 7.3L21.5 21h-5.9l-4.6-6-5.3 6H2.7l6.8-7.8L2 3h6.1l4.2 5.6L17.5 3zm-1 16.2h1.6L7.6 4.7H5.9l10.6 14.5z"/>',
		'instagram'    => '<path d="M12 8.6a3.4 3.4 0 1 0 0 6.8 3.4 3.4 0 0 0 0-6.8zm0 5.6a2.2 2.2 0 1 1 0-4.4 2.2 2.2 0 0 1 0 4.4z"/><path d="M15.6 3H8.4A5.4 5.4 0 0 0 3 8.4v7.2A5.4 5.4 0 0 0 8.4 21h7.2a5.4 5.4 0 0 0 5.4-5.4V8.4A5.4 5.4 0 0 0 15.6 3zm4.1 12.6a4.1 4.1 0 0 1-4.1 4.1H8.4a4.1 4.1 0 0 1-4.1-4.1V8.4a4.1 4.1 0 0 1 4.1-4.1h7.2a4.1 4.1 0 0 1 4.1 4.1z"/><circle cx="16.3" cy="7.7" r="1"/>',
		'compartilhar' => '<circle cx="18" cy="5" r="2.2"/><circle cx="6" cy="12" r="2.2"/><circle cx="18" cy="19" r="2.2"/><path d="M8 10.9 16 6.6M8 13.1l8 4.3" stroke="currentColor" stroke-width="1.6" fill="none"/>',
	);
	if ( ! isset( $svgs[ $nome ] ) ) return '';
	return '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">' . $svgs[ $nome ] . '</svg>';
}
/** Foto da notícia, ou um espaço cinza quando não houver. */
function po_img( $id, $tam = 'po-card' ) {
	return has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, $tam, array( 'class' => 'foto', 'alt' => '', 'loading' => 'lazy' ) ) : '<div class="sem-foto"></div>';
}
/** Card do destaque (colunas ao lado da manchete): foto, título colorido e um tópico. */
function po_card_g( $id ) {
	$res = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'po_resumos', true ) ) ) );
	echo '<article><a class="card-g" href="' . esc_url( get_permalink( $id ) ) . '">' . po_img( $id ) . '<h2 class="c-' . esc_attr( po_cor( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</h2>';
	if ( $res ) echo '<span class="sub">' . esc_html( reset( $res ) ) . '</span>';
	echo '</a></article>';
}
/** Card de notícia. $estilo: 'card' (foto em cima) ou 'linha' (foto ao lado). */
function po_card( $id, $estilo = 'card', $cor = '' ) {
	$ed = po_editoria( $id );
	$cor = $cor ? $cor : po_cor( $id );
	if ( 'linha' === $estilo ) {
		echo '<a class="linha-n" href="' . esc_url( get_permalink( $id ) ) . '">' . ( has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, 'po-card', array( 'class' => 'foto', 'alt' => '', 'loading' => 'lazy' ) ) : '' ) . '<h3 class="c-' . esc_attr( $cor ) . '">' . esc_html( get_the_title( $id ) ) . '</h3></a>';
		return;
	}
	echo '<article><a class="card-p" href="' . esc_url( get_permalink( $id ) ) . '">' . po_img( $id );
	if ( $ed ) echo '<span class="ed c-' . esc_attr( $cor ) . '">' . esc_html( $ed->name ) . '</span>';
	echo '<h3>' . esc_html( get_the_title( $id ) ) . '</h3><span class="hora">' . esc_html( po_hora( $id ) ) . '</span></a></article>';
}
/** Busca posts sem repetir os já mostrados na página. */
function po_posts( $args, &$usados ) {
	$args = wp_parse_args( $args, array( 'posts_per_page' => 4, 'ignore_sticky_posts' => true, 'post_status' => 'publish', 'no_found_rows' => true ) );
	$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? $args['post__not_in'] : array(), $usados );
	$ids = get_posts( array_merge( $args, array( 'fields' => 'ids' ) ) );
	$usados = array_merge( $usados, $ids );
	return $ids;
}
function po_anuncios( $posicao, $qtd = 1, $colunista = 0 ) {
	$mq = array( array( 'key' => 'po_posicao', 'value' => $posicao ) );
	if ( $colunista ) $mq[] = array( 'key' => 'po_colunista', 'value' => (string) $colunista );
	$hoje = wp_date( 'Y-m-d' );
	$lista = array();
	foreach ( get_posts( array( 'post_type' => 'po_anuncio', 'posts_per_page' => 60, 'meta_query' => $mq ) ) as $a ) {
		$ini = get_post_meta( $a->ID, 'po_inicio', true ); $fim = get_post_meta( $a->ID, 'po_fim', true );
		if ( $ini && $ini > $hoje ) continue;
		if ( $fim && $fim < $hoje ) continue;
		$lista[] = $a;
	}
	shuffle( $lista ); // vários anúncios no mesmo espaço se revezam
	return array_slice( $lista, 0, $qtd );
}

/** Banner: mostra o anúncio cadastrado ou um espaço discreto "Anuncie aqui". */
function po_banner( $posicao, $classe, $rotulo, $chamada = '' ) {
	/* giro: todos os anúncios do mesmo tamanho se revezam na tela a cada 3 segundos */
	$grupo = ( 'lb' === $classe ) ? array( 'topo', 'meio' ) : array( 'lateral', 'lateral2' );
	$lista = array(); $vistos = array();
	foreach ( $grupo as $g ) {
		foreach ( po_anuncios( $g, 60 ) as $x ) {
			if ( isset( $vistos[ $x->ID ] ) || ! has_post_thumbnail( $x ) ) continue;
			$vistos[ $x->ID ] = 1; $lista[] = $x;
		}
	}
	shuffle( $lista );
	echo '<div class="pub ' . esc_attr( $classe ) . '"><small>Publicidade</small>';
	if ( $lista ) {
		echo '<div class="po-giro" data-tempo="3000">';
		foreach ( $lista as $i => $x ) {
			$link = get_post_meta( $x->ID, 'po_link', true );
			echo '<a href="' . esc_url( $link ? $link : home_url( '/#anuncie' ) ) . '" rel="sponsored noopener" target="_blank"' . ( $i ? ' hidden' : '' ) . '>' . get_the_post_thumbnail( $x, 'full', array( 'alt' => esc_attr( get_the_title( $x ) ), 'loading' => false, 'srcset' => '', 'sizes' => '' ) ) . '</a>';
		}
		echo '</div></div>';
		return;
	}
	/* sem anunciante: anúncio da própria casa, no visual do portal (nunca um quadro vazio) */
	$logo = '<img src="' . esc_url( get_template_directory_uri() . '/assets/logo.png' ) . '" alt="Portal ONE News">';
	$url  = esc_url( home_url( '/#anuncie' ) );
	if ( 'lb' === $classe ) {
		echo '<a class="casa casa-lb" href="' . $url . '">' . $logo . '<span class="t"><b>Sua marca no portal de notícias da Grande BH</b><span>Banners, patrocínio de colunas e portais e matérias patrocinadas</span></span><span class="bt-c">Anuncie aqui</span></a></div>';
	} else {
		echo '<a class="casa casa-ret" href="' . $url . '">' . $logo . '<b>Sua marca aqui, ao lado das notícias mais lidas da região</b><span class="bt-c">Fale com o comercial</span></a></div>';
	}
}
/** "Oferecido por": patrocinador de coluna ou de portal. */
function po_patrocinador( $posicao, $colunista = 0 ) {
	$a = po_anuncios( $posicao, 1, $colunista );
	if ( ! $a ) return '';
	$link = get_post_meta( $a[0]->ID, 'po_link', true );
	$img = has_post_thumbnail( $a[0] ) ? get_the_post_thumbnail( $a[0], 'medium', array( 'alt' => esc_attr( get_the_title( $a[0] ) ) ) ) : '<b>' . esc_html( get_the_title( $a[0] ) ) . '</b>';
	return '<a class="of" href="' . esc_url( $link ? $link : '#' ) . '" rel="sponsored noopener" target="_blank">Oferecido por ' . $img . '</a>';
}
/** Colunistas: usuários com "Nome da coluna" preenchido. */
function po_lista_colunistas( $qtd = 4 ) {
	return get_users( array( 'meta_key' => 'po_coluna', 'meta_compare' => '!=', 'meta_value' => '', 'number' => $qtd, 'orderby' => 'ID', 'order' => 'ASC' ) );
}
function po_avatar( $u, $classe = 'av' ) {
	$foto = get_user_meta( $u->ID, 'po_foto', true );
	if ( $foto ) return '<img class="' . esc_attr( $classe ) . '" src="' . esc_url( $foto ) . '" alt="" loading="lazy">';
	$ini = mb_strtoupper( mb_substr( $u->first_name ? $u->first_name : $u->display_name, 0, 1 ) . mb_substr( $u->last_name, 0, 1 ) );
	return '<span class="' . esc_attr( $classe ) . '">' . esc_html( $ini ) . '</span>';
}
/** Link de uma editoria pelo slug. */
function po_link_cat( $slug ) {
	$c = get_category_by_slug( $slug );
	return $c ? get_category_link( $c ) : home_url( '/' );
}
/** Os portais do ecossistema: cada um tem link próprio (/portal-luziense/ etc.). */
function po_portais() {
	return array(
		'luziense' => array( 'nome' => 'Portal Luziense', 'cat' => 'santa-luzia', 'cor' => 'luz', 'logo' => get_template_directory_uri() . '/assets/luziense.png', 'desc' => 'As notícias de Santa Luzia.' ),
		'comercio' => array( 'nome' => 'Portal Comércio', 'cat' => 'comercio', 'cor' => 'com', 'logo' => get_theme_mod( 'po_logo_comercio' ) ? get_theme_mod( 'po_logo_comercio' ) : get_template_directory_uri() . '/assets/comercio.png', 'desc' => 'Comércio, empresas e oportunidades da região.' ),
		'politica' => array( 'nome' => 'Portal Política', 'cat' => 'politica', 'cor' => 'pol', 'logo' => get_theme_mod( 'po_logo_politica' ) ? get_theme_mod( 'po_logo_politica' ) : get_template_directory_uri() . '/assets/politica.png', 'desc' => 'Política de Santa Luzia, da Grande BH e de Minas.' ),
	);
}
function po_portal_url( $chave ) { return home_url( '/portal-' . $chave . '/' ); }
/** Selo do portal: logo quando houver, senão o nome. */
function po_selo( $chave ) {
	$todos = po_portais();
	$p = $todos[ $chave ];
	return '<span class="selo f-' . esc_attr( $p['cor'] ) . '">' . ( $p['logo'] ? '<img src="' . esc_url( $p['logo'] ) . '" alt="' . esc_attr( $p['nome'] ) . '">' : esc_html( mb_strtolower( $p['nome'] ) ) ) . '</span>';
}
add_action( 'init', function () {
	foreach ( po_portais() as $k => $p ) {
		add_rewrite_rule( '^portal-' . $k . '/page/([0-9]+)/?$', 'index.php?category_name=' . $p['cat'] . '&po_portal=' . $k . '&paged=$matches[1]', 'top' );
		add_rewrite_rule( '^portal-' . $k . '/?$', 'index.php?category_name=' . $p['cat'] . '&po_portal=' . $k, 'top' );
	}
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'po_portal'; return $v; } );
/* garante os links dos portais: se o WordPress ainda não conhece /portal-luziense/ etc., atualiza as regras sozinho (uma vez) */
add_action( 'init', function () {
	$regras = get_option( 'rewrite_rules' );
	if ( ! is_array( $regras ) || ! isset( $regras['^portal-luziense/?$'] ) || ! isset( $regras['^portal-comercio/?$'] ) || ! isset( $regras['^portal-politica/?$'] ) ) {
		foreach ( array( 'santa-luzia' => 'Santa Luzia', 'comercio' => 'Comércio', 'politica' => 'Política' ) as $sl => $nm ) {
			if ( ! get_category_by_slug( $sl ) ) wp_insert_term( $nm, 'category', array( 'slug' => $sl ) );
		}
		flush_rewrite_rules( false );
	}
}, 99 );
/* página de portal nunca dá "não encontrada", mesmo antes de ter notícias */
add_action( 'template_redirect', function () {
	if ( get_query_var( 'po_portal' ) && is_404() ) {
		global $wp_query;
		$wp_query->is_404 = false; $wp_query->is_archive = true; $wp_query->is_category = true;
		status_header( 200 );
	}
}, 1 );
/** Busca: só notícias. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) $q->set( 'post_type', 'post' );
} );
function po_embed_video( $url ) {
	$html = wp_oembed_get( $url );
	return $html ? $html : '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Assistir ao vídeo</a>';
}

/** Menu do topo: links simples; item com a classe "sl" fica dourado (Santa Luzia). */
class PO_Menu_Walker extends Walker_Nav_Menu {
	public function start_el( &$out, $item, $depth = 0, $args = null, $id = 0 ) {
		$sl = in_array( 'sl', (array) $item->classes, true ) || false !== stripos( $item->title, 'Santa Luzia' );
		$out .= '<a' . ( $sl ? ' class="sl"' : '' ) . ' href="' . esc_url( $item->url ) . '">' . esc_html( $item->title ) . '</a>';
	}
	public function end_el( &$out, $item, $depth = 0, $args = null ) {}
}

/* ---------- configuração automática (roda uma vez, logo depois de ativar o tema) ---------- */
add_action( 'admin_init', function () {
	if ( get_option( 'po_setup' ) === '2.0' || ! current_user_can( 'manage_options' ) ) return;
	$cats = array(
		'santa-luzia' => array( 'Santa Luzia', '' ),
		'grande-bh' => array( 'Grande BH', '' ),
		'belo-horizonte' => array( 'Belo Horizonte', 'grande-bh' ),
		'regiao-metropolitana' => array( 'Região Metropolitana', 'grande-bh' ),
		'contagem' => array( 'Contagem', 'grande-bh' ),
		'betim' => array( 'Betim', 'grande-bh' ),
		'vespasiano' => array( 'Vespasiano', 'grande-bh' ),
		'lagoa-santa' => array( 'Lagoa Santa', 'grande-bh' ),
		'ribeirao-das-neves' => array( 'Ribeirão das Neves', 'grande-bh' ),
		'sabara' => array( 'Sabará', 'grande-bh' ),
		'minas-gerais' => array( 'Minas Gerais', '' ),
		'politica' => array( 'Política', '' ),
		'comercio' => array( 'Comércio', '' ),
		'brasil' => array( 'Brasil', '' ),
		'mundo' => array( 'Mundo', '' ),
		'esporte' => array( 'Esporte', '' ),
		'atletico' => array( 'Atlético', 'esporte' ),
		'cruzeiro' => array( 'Cruzeiro', 'esporte' ),
		'america' => array( 'América', 'esporte' ),
		'entretenimento' => array( 'Entretenimento', '' ),
		'saude' => array( 'Saúde', '' ),
		'educacao' => array( 'Educação', '' ),
		'luto' => array( 'Luto', '' ),
	);
	foreach ( $cats as $slug => $c ) {
		if ( get_category_by_slug( $slug ) ) continue;
		$pai = $c[1] ? get_category_by_slug( $c[1] ) : null;
		wp_insert_term( $c[0], 'category', array( 'slug' => $slug, 'parent' => $pai ? $pai->term_id : 0 ) );
	}
	if ( false !== strpos( get_option( 'blogname' ), 'hostingersite' ) || '' === get_option( 'blogname' ) ) update_option( 'blogname', 'Portal ONE News' );
	update_option( 'blogdescription', 'O maior ecossistema de notícias da Região Metropolitana de Belo Horizonte' );
	update_option( 'timezone_string', 'America/Sao_Paulo' );
	update_option( 'date_format', 'd/m/Y' );
	update_option( 'time_format', 'H:i' );
	update_option( 'show_on_front', 'posts' );
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%category%/%postname%/' );
	flush_rewrite_rules();
	update_option( 'po_setup', '2.0' );
	set_transient( 'po_setup_ok', 1, 300 );
} );
add_action( 'admin_notices', function () {
	if ( get_transient( 'po_setup_ok' ) ) {
		delete_transient( 'po_setup_ok' );
		echo '<div class="notice notice-success"><p><strong>Portal ONE News:</strong> tema 2.0 configurado: editorias, links dos portais (/portal-luziense/, /portal-comercio/, /portal-politica/), fuso de Brasília e links das notícias.</p></div>';
	}
} );

/* ---------- versão 2.4: mais cidades, colunistas cadastrados e correção da chuva de Pedro Leopoldo (roda uma vez) ---------- */
add_action( 'init', function () {
	if ( get_option( 'po_setup_243' ) === '1' ) return;
	$pai = get_category_by_slug( 'grande-bh' );
	foreach ( array( 'pedro-leopoldo' => 'Pedro Leopoldo', 'matozinhos' => 'Matozinhos', 'jaboticatubas' => 'Jaboticatubas', 'venda-nova' => 'Venda Nova', 'nova-lima' => 'Nova Lima', 'ibirite' => 'Ibirité', 'esmeraldas' => 'Esmeraldas', 'sao-jose-da-lapa' => 'São José da Lapa' ) as $sl => $nm ) {
		if ( ! get_category_by_slug( $sl ) ) wp_insert_term( $nm, 'category', array( 'slug' => $sl, 'parent' => $pai ? $pai->term_id : 0 ) );
	}
	/* a notícia da chuva em Pedro Leopoldo tinha ido para "Sem categoria" */
	$pl = get_category_by_slug( 'pedro-leopoldo' );
	if ( $pl ) foreach ( get_posts( array( 'meta_key' => 'po_origem', 'meta_value' => '190931_47', 'posts_per_page' => 1, 'post_status' => 'any' ) ) as $p ) wp_set_post_categories( $p->ID, array( $pl->term_id ) );
	/* colunistas */
	$cols = array(
		array( 'israel-fernandes', 'Israel Fernandes', 'Israel', 'Fernandes', 'Comunicação e marketing', 'Jornalista e especialista em comunicação e marketing' ),
		array( 'jota-bertoldo', 'Jota Bertoldo', 'Jota', 'Bertoldo', 'Engenharia, Tecnologia e Mercado Aeronáutico', 'Engenharia, Tecnologia e Mercado Aeronáutico' ),
		array( 'paulo-alexandre', 'Paulo Alexandre', 'Paulo', 'Alexandre', 'Cientista político', 'Cientista político' ),
	);
	foreach ( $cols as $c ) {
		$u = get_user_by( 'login', $c[0] );
		if ( ! $u ) {
			$uid = wp_insert_user( array( 'user_login' => $c[0], 'user_pass' => wp_generate_password( 32 ), 'display_name' => $c[1], 'first_name' => $c[2], 'last_name' => $c[3], 'nickname' => $c[1], 'role' => 'author', 'user_email' => $c[0] . '@colunistas.portalonenews.invalid' ) );
			if ( is_wp_error( $uid ) ) continue;
		} else $uid = $u->ID;
		update_user_meta( $uid, 'po_coluna', $c[4] );
		update_user_meta( $uid, 'po_quem', $c[5] );
		update_user_meta( $uid, 'po_foto', get_template_directory_uri() . '/assets/colunistas/' . $c[0] . '.jpg' );
	}
	flush_rewrite_rules( false );
	update_option( 'po_setup_243', '1' );
	set_transient( 'po_setup_24_ok', 1, 300 );
} );
add_action( 'admin_notices', function () {
	if ( get_transient( 'po_setup_24_ok' ) ) {
		delete_transient( 'po_setup_24_ok' );
		echo '<div class="notice notice-success"><p><strong>Portal ONE News 2.4:</strong> colunistas cadastrados (Israel Fernandes, Jota Bertoldo e Paulo Alexandre), novas cidades criadas e canal do WhatsApp configurado. Para cadastrar outro colunista: Usuários &gt; Adicionar novo (função Autor) e preencha "Nome da coluna" no perfil.</p></div>';
	}
} );

/* ---------- robô de notícias: o site busca as notícias novas a cada 15 minutos ---------- */
define( 'PO_FEED', 'https://api.github.com/repos/estudioeleve/portal-artes-feed/contents/dados/site.json' );
define( 'PO_FEED_COLUNAS', 'https://api.github.com/repos/estudioeleve/portal-artes-feed/contents/dados/colunas.json' );
add_filter( 'cron_schedules', function ( $s ) {
	$s['po_15min'] = array( 'interval' => 900, 'display' => 'A cada 15 minutos' );
	return $s;
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'po_importar' ) ) wp_schedule_event( time() + 60, 'po_15min', 'po_importar' );
} );
add_action( 'po_importar', 'po_importar_noticias' );
function po_importar_noticias() {
	if ( get_option( 'po_robo_pausado' ) ) return;
	$novos = po_importar_feed( PO_FEED, false );
	if ( false === $novos ) { update_option( 'po_robo_ultimo', current_time( 'mysql' ) . ' · erro ao buscar o arquivo' ); return; }
	$cols = po_importar_feed( PO_FEED_COLUNAS, true );
	update_option( 'po_robo_ultimo', current_time( 'mysql' ) . ' · ' . $novos . ' notícia(s) nova(s)' . ( $cols ? ' · ' . $cols . ' coluna(s) nova(s)' : '' ) );
}
/** Acha o usuário colunista pelo slug (israel-fernandes) ou pelo nome ("J. Bertoldo" = "Jota Bertoldo"). */
function po_achar_colunista( $slug, $nome ) {
	if ( $slug && ( $u = get_user_by( 'slug', $slug ) ) ) return $u;
	$nome = trim( (string) $nome );
	if ( '' === $nome ) return null; /* sem slug válido e sem nome: não arrisca casar com string vazia de outra conta */
	$n = sanitize_title( $nome );
	$sob = sanitize_title( preg_replace( '/^.*\s/u', '', $nome ) );
	foreach ( po_lista_colunistas( 200 ) as $u ) {
		if ( sanitize_title( $u->display_name ) === $n || sanitize_title( trim( $u->first_name . ' ' . $u->last_name ) ) === $n ) return $u;
		if ( $sob && sanitize_title( preg_replace( '/^.*\s/u', '', trim( $u->display_name ) ) ) === $sob ) return $u;
	}
	return null;
}
/** Importa um arquivo do robô. Colunas: publicadas no nome do colunista; sem colunista achado, a coluna espera (não sai como Redação). */
function po_importar_feed( $url, $coluna ) {
	$r = wp_remote_get( $url, array( 'timeout' => 30, 'headers' => array( 'Accept' => 'application/vnd.github.raw', 'User-Agent' => 'PortalONENews-WordPress' ) ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) return $coluna ? 0 : false;
	$lista = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $lista ) ) return 0;
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$robo = get_user_by( 'login', 'robo-portal' );
	if ( ! $robo && ! $coluna ) {
		$uid = wp_insert_user( array( 'user_login' => 'robo-portal', 'user_pass' => wp_generate_password( 32 ), 'display_name' => 'Redação Portal ONE News', 'role' => 'author', 'user_email' => 'robo@portalonenews.invalid' ) );
		$robo = is_wp_error( $uid ) ? null : get_user_by( 'id', $uid );
	}
	$novos = 0; $sem = array();
	foreach ( array_slice( $lista, -200 ) as $n ) {
		if ( empty( $n['id'] ) || empty( $n['titulo'] ) ) continue;
		$ja = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'meta_key' => 'po_origem', 'meta_value' => $n['id'], 'fields' => 'ids', 'posts_per_page' => 1 ) );
		if ( $ja ) {
			// troca a foto de uma matéria já publicada quando o robô manda "refoto" novo (Israel, 17/11/2026)
			if ( ! empty( $n['refoto'] ) && ! empty( $n['foto'] ) && 0 === strpos( $n['foto'], 'https://raw.githubusercontent.com/estudioeleve/' )
				&& get_post_meta( $ja[0], 'po_refoto', true ) !== (string) $n['refoto'] ) {
				require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
				$mid = media_sideload_image( $n['foto'] . '?v=' . rawurlencode( $n['refoto'] ), $ja[0], wp_strip_all_tags( $n['titulo'] ), 'id' );
				if ( ! is_wp_error( $mid ) ) { set_post_thumbnail( $ja[0], $mid ); update_post_meta( $ja[0], 'po_refoto', (string) $n['refoto'] ); if ( function_exists( 'po_limpar_cache_post' ) ) po_limpar_cache_post( $ja[0] ); }
			}
			/* matéria que entrou sem foto ficou em rascunho: tenta a foto de novo e publica quando der certo (Israel, 02/12/2026: nunca matéria sem foto no site) */
			if ( get_post_meta( $ja[0], 'po_sem_foto', true ) && ! empty( $n['foto'] ) && 0 === strpos( $n['foto'], 'https://raw.githubusercontent.com/estudioeleve/' ) ) {
				$mid = media_sideload_image( $n['foto'], $ja[0], wp_strip_all_tags( $n['titulo'] ), 'id' );
				if ( ! is_wp_error( $mid ) ) { set_post_thumbnail( $ja[0], $mid ); delete_post_meta( $ja[0], 'po_sem_foto' ); wp_update_post( array( 'ID' => $ja[0], 'post_status' => 'publish' ) ); }
			}
			continue;
		}
		$autor = $robo ? $robo->ID : 1;
		if ( $coluna ) {
			$u = po_achar_colunista( isset( $n['colunista_slug'] ) ? $n['colunista_slug'] : '', isset( $n['colunista'] ) ? $n['colunista'] : '' );
			if ( ! $u ) { $sem[] = isset( $n['colunista'] ) ? $n['colunista'] : '?'; continue; }
			$autor = $u->ID;
		}
		$cat = ! empty( $n['categoria'] ) ? get_category_by_slug( sanitize_title( $n['categoria'] ) ) : null;
		$id = wp_insert_post( array(
			'post_title' => wp_strip_all_tags( $n['titulo'] ),
			'post_content' => wp_kses_post( $n['texto'] ),
			'post_excerpt' => sanitize_text_field( isset( $n['linha_fina'] ) ? $n['linha_fina'] : '' ),
			'post_status' => 'publish',
			'post_author' => $autor,
			'post_date' => ! empty( $n['data'] ) ? wp_date( 'Y-m-d H:i:s', strtotime( $n['data'] ) ) : current_time( 'mysql' ),
			'post_category' => $cat ? array( $cat->term_id ) : array(),
		) );
		if ( ! $id || is_wp_error( $id ) ) continue;
		update_post_meta( $id, 'po_origem', sanitize_text_field( $n['id'] ) );
		if ( ! empty( $n['tags'] ) && is_array( $n['tags'] ) ) wp_set_post_tags( $id, array_slice( array_map( 'sanitize_text_field', $n['tags'] ), 0, 8 ), false ); /* palavras-chave (30/11/2026) */
		update_post_meta( $id, 'po_linha_fina', sanitize_text_field( isset( $n['linha_fina'] ) ? $n['linha_fina'] : '' ) );
		update_post_meta( $id, 'po_credito_foto', sanitize_text_field( isset( $n['credito_foto'] ) ? $n['credito_foto'] : '' ) );
		update_post_meta( $id, 'po_fonte', sanitize_text_field( isset( $n['fonte'] ) ? $n['fonte'] : '' ) );
		if ( ! empty( $n['resumos'] ) ) update_post_meta( $id, 'po_resumos', sanitize_textarea_field( $n['resumos'] ) );
		if ( ! empty( $n['foto'] ) && 0 === strpos( $n['foto'], 'https://raw.githubusercontent.com/estudioeleve/' ) ) {
			$mid = media_sideload_image( $n['foto'], $id, wp_strip_all_tags( ! empty( $n['alt'] ) ? $n['alt'] : $n['titulo'] ), 'id' );
			if ( ! is_wp_error( $mid ) ) set_post_thumbnail( $id, $mid );
		}
		/* sem foto não vai para o ar: fica em rascunho até a foto chegar (Israel, 02/12/2026) */
		if ( ! $coluna && ! has_post_thumbnail( $id ) ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); update_post_meta( $id, 'po_sem_foto', 1 ); }
		$novos++;
	}
	if ( $coluna ) update_option( 'po_colunas_sem_autor', array_values( array_unique( $sem ) ) );
	return $novos;
}
/* painel: ver o robô e buscar agora */
add_action( 'admin_menu', function () {
	add_menu_page( 'Robô de notícias', 'Robô de notícias', 'manage_options', 'po-robo', 'po_pagina_robo', 'dashicons-rss', 3 );
} );
function po_pagina_robo() {
	if ( isset( $_POST['po_acao'] ) && check_admin_referer( 'po_robo' ) ) {
		if ( 'buscar' === $_POST['po_acao'] ) po_importar_noticias();
		if ( 'pausar' === $_POST['po_acao'] ) update_option( 'po_robo_pausado', 1 );
		if ( 'ligar' === $_POST['po_acao'] ) delete_option( 'po_robo_pausado' );
	}
	$pausado = get_option( 'po_robo_pausado' );
	echo '<div class="wrap"><h1>Robô de notícias</h1>';
	echo '<p>O site busca sozinho, a cada 15 minutos, as notícias que o robô publica no Instagram do Portal, com texto completo e foto — e também as colunas, no nome de cada colunista.</p>';
	echo '<p><strong>Situação:</strong> ' . ( $pausado ? 'pausado' : 'ligado' ) . '<br><strong>Última busca:</strong> ' . esc_html( get_option( 'po_robo_ultimo', 'ainda não buscou' ) ) . '</p>';
	$sem = get_option( 'po_colunas_sem_autor' );
	if ( $sem ) echo '<p style="color:#b32d2e"><strong>Colunas esperando:</strong> não achei o usuário de ' . esc_html( implode( ', ', $sem ) ) . '. Confira o nome em Usuários (nome de exibição igual ao do colunista).</p>';
	echo '<form method="post">';
	wp_nonce_field( 'po_robo' );
	echo '<button class="button button-primary" name="po_acao" value="buscar">Buscar notícias agora</button> ';
	echo $pausado ? '<button class="button" name="po_acao" value="ligar">Ligar o robô</button>' : '<button class="button" name="po_acao" value="pausar">Pausar o robô</button>';
	echo '</form></div>';
}

/** Card de vídeo: capa com botão play; ao tocar, vira o player (assets/tema.js). */
function po_yt_id( $url ) {
	if ( preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', (string) $url, $m ) ) return $m[1];
	return '';
}
function po_video_card( $v ) {
	$url = get_post_meta( $v->ID, 'po_url', true );
	$rede = false !== strpos( (string) $url, 'instagram' ) ? 'Instagram · Reels' : 'YouTube';
	if ( has_post_thumbnail( $v ) ) $capa = get_the_post_thumbnail( $v, 'po-card', array( 'alt' => '', 'loading' => 'lazy' ) );
	elseif ( $yt = po_yt_id( $url ) ) $capa = '<img src="' . esc_url( 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg' ) . '" alt="" loading="lazy">';
	else $capa = '';
	echo '<a class="vid" href="' . esc_url( get_permalink( $v ) ) . '" target="_blank" rel="noopener"><span class="cap">' . $capa . '<span class="play"></span></span><b>' . esc_html( get_the_title( $v ) ) . '</b><span class="rede">' . esc_html( $rede ) . '</span></a>';
}
/** Mais lidas dos últimos 3 dias (completa com as mais recentes). */
function po_mais_lidas( $qtd = 6, $classe = '' ) {
	$lidas = get_posts( array( 'posts_per_page' => $qtd, 'meta_key' => 'po_views', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'date_query' => array( array( 'after' => '3 days ago' ) ), 'ignore_sticky_posts' => true ) );
	if ( count( $lidas ) < $qtd ) $lidas = array_merge( $lidas, get_posts( array( 'posts_per_page' => $qtd - count( $lidas ), 'post__not_in' => wp_list_pluck( $lidas, 'ID' ), 'ignore_sticky_posts' => true ) ) );
	echo '<ol class="lidas ' . esc_attr( $classe ) . '">';
	foreach ( $lidas as $p ) echo '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
	echo '</ol>';
}

/* Google Analytics 4 (Portal ONE News) */
add_action( 'wp_head', function () {
	?>
<script async src="https://www.googletagmanager.com/gtag/js?id=G-M1LGXZ7C3V"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', 'G-M1LGXZ7C3V');
</script>
	<?php
}, 1 );

/* painel: colunas da lista de anúncios (onde aparece e até quando) */
add_filter( 'manage_po_anuncio_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => 'Anunciante', 'po_onde' => 'Onde aparece', 'po_periodo' => 'Período', 'date' => 'Criado em' );
} );
add_action( 'manage_po_anuncio_posts_custom_column', function ( $col, $id ) {
	$nomes = array( 'topo' => 'Banner grande 1 (970 × 90)', 'meio' => 'Banner grande 2 (970 × 90)', 'lateral' => 'Quadrado 1 (300 × 250)', 'lateral2' => 'Quadrado 2 (300 × 250)', 'vitrine' => 'Vitrine', 'videos' => 'Patrocínio dos vídeos', 'coluna' => 'Patrocínio de coluna', 'portal-luziense' => 'Patrocínio Portal Luziense', 'portal-comercio' => 'Patrocínio Portal Comércio', 'portal-politica' => 'Patrocínio Portal Política' );
	if ( 'po_onde' === $col ) { $p = get_post_meta( $id, 'po_posicao', true ); echo esc_html( isset( $nomes[ $p ] ) ? $nomes[ $p ] : '—' ); }
	if ( 'po_periodo' === $col ) {
		$ini = get_post_meta( $id, 'po_inicio', true ); $fim = get_post_meta( $id, 'po_fim', true );
		echo esc_html( ( $ini ? wp_date( 'd/m/Y', strtotime( $ini ) ) : 'já' ) . ' até ' . ( $fim ? wp_date( 'd/m/Y', strtotime( $fim ) ) : 'sem data' ) );
		if ( $fim && $fim < wp_date( 'Y-m-d' ) ) echo ' <strong style="color:#b32d2e">(vencido)</strong>';
	}
}, 10, 2 );

/* ===================================================================
 * Correspondente Cidadão — recebe denúncias/pautas da página pública
 * (page-denuncia.php). Fica salvo no painel e avisa por e-mail.
 * =================================================================== */

/* tipo de registro, só aparece pra quem está logado no painel */
add_action( 'init', function () {
	register_post_type( 'po_denuncia', array(
		'label' => 'Denúncias', 'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-warning',
		'capability_type' => 'post', 'map_meta_cap' => true, 'capabilities' => array( 'create_posts' => 'do_not_allow' ), // denúncia só chega pelo site
		'menu_position' => 4, 'supports' => array( 'title' ),
		'labels' => array( 'name' => 'Denúncias', 'singular_name' => 'Denúncia', 'all_items' => 'Denúncias recebidas' ),
	) );
} );

/* tela de cada denúncia: tudo visível numa caixa só — texto, local, quem mandou e os anexos
 * (foto, vídeo, áudio) já tocando ali, sem precisar abrir a biblioteca de mídia */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'dc_detalhes', 'Detalhes da denúncia', 'po_denuncia_metabox_detalhes', 'po_denuncia', 'normal', 'high' );
	add_meta_box( 'dc_midia_pub', 'Publicar esta denúncia', 'po_denuncia_metabox_midia', 'po_denuncia', 'side', 'high' );
} );

/* caixa lateral: o editor escolhe (ou envia) a foto/vídeo que vai na arte da denúncia */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$s = get_current_screen();
	if ( $s && 'po_denuncia' === $s->post_type ) wp_enqueue_media();
} );
function po_denuncia_metabox_midia( $post ) {
	wp_nonce_field( 'dc_midia_pub', 'dc_midia_nonce' );
	/* até 3 fotos e até 5 vídeos (Israel, 24/11 e 30/11/2026). A 1ª foto é a capa/arte; os vídeos viram um Reels só, um pedaço de cada. */
	foreach ( array( array( 'foto', 'Fotos', po_denuncia_lista_pub( $post->ID, 'foto' ), 'image', 'a 1ª vai na arte e na capa do site; as outras entram na matéria do site' ), array( 'video', 'Vídeos', po_denuncia_lista_pub( $post->ID, 'video' ), 'video', 'todos viram um Reels só, um pedaço de cada' ) ) as $sl ) :
		list( $k, $rot, $ids, $tp, $dica ) = $sl; ?>
		<p style="margin:0 0 4px"><b><?php echo esc_html( $rot ); ?></b> <span style="color:#646970;font-size:12px">(até <?php echo 'video' === $k ? 5 : 3; ?> — <?php echo esc_html( $dica ); ?>)</span></p>
		<div class="dc-slot" data-k="<?php echo esc_attr( $k ); ?>" data-tp="<?php echo esc_attr( $tp ); ?>" style="margin-bottom:14px">
			<div class="dc-prev" style="margin-bottom:8px"></div>
			<input type="hidden" name="dc_<?php echo esc_attr( $k ); ?>s_pub" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
			<input type="hidden" class="dc-primeiro" name="dc_<?php echo esc_attr( $k ); ?>_pub" value="<?php echo esc_attr( $ids ? $ids[0] : '' ); ?>">
			<script type="application/json" class="dc-ini"><?php echo wp_json_encode( array_map( function ( $i ) { return array( 'id' => $i, 'url' => wp_get_attachment_url( $i ) ); }, $ids ) ); ?></script>
			<button type="button" class="button button-primary dc-escolher">Adicionar <?php echo esc_html( 'video' === $k ? 'vídeo' : 'foto' ); ?></button>
		</div>
	<?php endforeach; ?>
	<p style="color:#646970;font-size:12px;margin:10px 0 0">Depois de escolher, clique em <b>Atualizar</b> pra salvar.</p>
	<?php
	$tit  = get_post_meta( $post->ID, 'dc_titulo_pub', true );
	$cat  = get_post_meta( $post->ID, 'dc_cat_pub', true );
	$cat  = $cat ? $cat : po_den_cat_tipo( '', po_den_tipo( $post->ID ) );
	$prt  = get_post_meta( $post->ID, 'dc_portal_pub', true );
	$prt  = $prt ? $prt : 'luz';
	$apr  = get_post_meta( $post->ID, 'dc_aprovada', true );
	$mat  = (int) get_post_meta( $post->ID, 'dc_post_id', true );
	$art  = get_post_meta( $post->ID, 'dc_artes', true );
	$ins  = get_post_meta( $post->ID, 'dc_insta', true );
	$ins_st = get_post_meta( $post->ID, 'dc_insta_status', true );
	?>
	<hr style="margin:16px 0">
	
	<p style="margin:0 0 4px"><b>Título da arte</b> <span style="color:#646970">(opcional — se deixar vazio, o robô escreve)</span></p>
	<textarea name="dc_titulo_pub" rows="3" style="width:100%" maxlength="120" placeholder="Ex.: Morador cai em buraco e tem moto danificada no Imperial"><?php echo esc_textarea( $tit ); ?></textarea>
	<p style="margin:10px 0 4px"><b>Editoria</b></p>
	<input type="text" name="dc_cat_pub" value="<?php echo esc_attr( $cat ); ?>" style="width:100%">
	<p style="margin:10px 0 4px"><b>Moldura</b></p>
	<select name="dc_portal_pub" style="width:100%">
		<option value="luz" <?php selected( $prt, 'luz' ); ?>>Portal Luziense (Santa Luzia)</option>
		<option value="one" <?php selected( $prt, 'one' ); ?>>Portal ONE News (outras cidades)</option>
	</select>
	<?php $lib = get_post_meta( $post->ID, 'dc_liberada', true ); if ( ! $apr && $lib ) : ?>
		<div style="margin:14px 0 8px;padding:12px;border-radius:8px;background:#f0f6fc;border:1px solid #9ec2e6;font-size:14px"><b style="color:#135e96">✅ Aprovada por você</b> — o robô está criando o título e vai publicar no site e no Instagram. Não precisa fazer mais nada.</div>
	<?php elseif ( $apr ) : ?>
		<div style="margin:14px 0 8px;padding:12px;border-radius:8px;background:#edfaef;border:1px solid #68de7c;font-size:14px"><b style="color:#1e7e34">✅ <?php echo esc_html( po_den_rot( $post->ID )['nome'] ); ?> concluída</b> — publicada no site<?php echo 'postado' === $ins_st ? ' e postada no Instagram' : '. Instagram: aguardando o robô'; ?>.</div>
		<button type="submit" name="dc_aprovar" value="1" class="button" style="width:100%" onclick="return confirm('Refazer as artes e atualizar a matéria? (não posta de novo no Instagram)');">Refazer as artes e atualizar a matéria</button>
	<?php else : ?>
		<button type="submit" name="dc_aprovar" value="1" class="button button-primary button-large" style="width:100%;margin-top:14px;height:auto;padding:10px;font-size:15px">Aprovar e publicar agora</button>
		<p style="color:#646970;font-size:12px;margin:6px 0 0">Precisa só da foto ou do vídeo. O robô escreve o título, o site gera as artes e publica a matéria, e o robô posta no Instagram.</p>
	<?php endif; ?>
	<?php if ( $apr ) : ?>
		<div style="margin-top:12px;font-size:13px;line-height:1.7">
			<b style="color:#1e7e34">✓ Aprovada</b> em <?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $apr ) ) ); ?><br>
			<?php if ( $mat ) : ?>Matéria: <a href="<?php echo esc_url( get_permalink( $mat ) ); ?>" target="_blank">ver no site</a><br><?php endif; ?>
			<?php if ( is_array( $art ) ) : foreach ( array( 'feed' => 'Arte feed', 'reels' => 'Arte Reels', 'site' => 'Capa site' ) as $k => $rot ) : if ( ! empty( $art[ $k ] ) ) : ?><a href="<?php echo esc_url( $art[ $k ] ); ?>" target="_blank"><?php echo esc_html( $rot ); ?></a> · <?php endif; endforeach; endif; ?><br>
			Instagram: <?php echo 'postado' === $ins_st ? '<b style="color:#1e7e34">postado</b>' : '<b style="color:#996800">aguardando o robô</b>'; ?>
		</div>
	<?php endif; ?>
	<script>
	(function () {
		document.querySelectorAll('.dc-slot').forEach(function (sl) {
			var tp = sl.dataset.tp, campo = sl.querySelector('input'), primeiro = sl.querySelector('.dc-primeiro'), prev = sl.querySelector('.dc-prev'), bt = sl.querySelector('.dc-escolher'), frame, MAX = (tp === 'video' ? 5 : 3);
			var itens = []; try { itens = JSON.parse(sl.querySelector('.dc-ini').textContent) || []; } catch (e) {}
			itens = itens.filter(function (x) { return x && x.id && x.url; });
			function desenhar() {
				campo.value = itens.map(function (x) { return x.id; }).join(',');
				primeiro.value = itens.length ? itens[0].id : '';
				prev.innerHTML = '';
				if (!itens.length) prev.innerHTML = '<p style="margin:0;color:#646970">Nenhum arquivo.</p>';
				itens.forEach(function (x, i) {
					var d = document.createElement('div'); d.style.cssText = 'position:relative;margin-bottom:8px';
					d.innerHTML = (tp === 'video' ? '<video src="' + x.url + '" controls preload="metadata" style="width:100%;border-radius:6px"></video>' : '<img src="' + x.url + '" style="width:100%;border-radius:6px;display:block">') +
						'<div style="display:flex;gap:6px;margin-top:4px;align-items:center"><span style="font-size:12px;color:#646970;flex:1">' + (i + 1) + 'º' + (tp !== 'video' && i === 0 ? ' — vai na arte e na capa' : '') + '</span>' +
						(i > 0 ? '<button type="button" class="button button-small dc-sobe">Subir</button>' : '') +
						'<button type="button" class="button button-small dc-tira">Remover</button></div>';
					var s = d.querySelector('.dc-sobe'); if (s) s.addEventListener('click', function () { var t = itens[i - 1]; itens[i - 1] = itens[i]; itens[i] = t; window.dcSujo = true; desenhar(); });
					d.querySelector('.dc-tira').addEventListener('click', function () { itens.splice(i, 1); window.dcSujo = true; desenhar(); });
					prev.appendChild(d);
				});
				bt.style.display = itens.length >= MAX ? 'none' : '';
				bt.textContent = (itens.length ? 'Adicionar mais ' : 'Adicionar ') + (tp === 'video' ? 'vídeo' : 'foto') + (itens.length ? ' (' + (MAX - itens.length) + ' restante' + (MAX - itens.length > 1 ? 's' : '') + ')' : '');
			}
			bt.addEventListener('click', function () {
				if (!frame) {
					frame = wp.media({ title: tp === 'video' ? 'Vídeos da denúncia (até 5)' : 'Fotos da denúncia (até 3)', button: { text: 'Usar estes arquivos' }, multiple: true, library: { type: tp } });
					frame.on('select', function () {
						frame.state().get('selection').each(function (m) {
							var a = m.toJSON();
							if (itens.length < MAX && !itens.some(function (x) { return x.id === a.id; })) itens.push({ id: a.id, url: a.url });
						});
						window.dcSujo = true; desenhar();
					});
				}
				frame.open();
			});
			desenhar();
		});
		/* avisa se sair da página sem salvar a foto/vídeo escolhidos */
		var f = document.getElementById('post');
		if (f) f.addEventListener('submit', function () { window.dcSujo = false; });
		window.addEventListener('beforeunload', function (e) { if (window.dcSujo) { e.preventDefault(); e.returnValue = ''; } });
	})();
	</script>
	<?php
}
add_action( 'save_post_po_denuncia', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) ) return;
	if ( ! isset( $_POST['dc_midia_nonce'] ) || ! wp_verify_nonce( $_POST['dc_midia_nonce'], 'dc_midia_pub' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	foreach ( array( 'foto', 'video' ) as $k ) {
		$id = isset( $_POST[ 'dc_' . $k . '_pub' ] ) ? absint( $_POST[ 'dc_' . $k . '_pub' ] ) : 0;
		if ( $id ) update_post_meta( $post_id, 'dc_' . $k . '_pub', $id );
		else delete_post_meta( $post_id, 'dc_' . $k . '_pub' );
	}
	if ( isset( $_POST['dc_titulo_pub'] ) ) update_post_meta( $post_id, 'dc_titulo_pub', sanitize_text_field( wp_unslash( $_POST['dc_titulo_pub'] ) ) );
	$tipo_antes = po_den_tipo( $post_id );
	if ( isset( $_POST['dc_tipo'] ) && array_key_exists( $_POST['dc_tipo'], po_den_tipos() ) ) update_post_meta( $post_id, 'dc_tipo', sanitize_key( $_POST['dc_tipo'] ) );
	$tipo_mudou = po_den_tipo( $post_id ) !== $tipo_antes;
	if ( isset( $_POST['dc_cat_pub'] ) ) update_post_meta( $post_id, 'dc_cat_pub', sanitize_text_field( wp_unslash( $_POST['dc_cat_pub'] ) ) );
	if ( $tipo_mudou ) update_post_meta( $post_id, 'dc_cat_pub', po_den_cat_tipo( get_post_meta( $post_id, 'dc_cat_pub', true ), po_den_tipo( $post_id ) ) );
	if ( isset( $_POST['dc_portal_pub'] ) ) update_post_meta( $post_id, 'dc_portal_pub', 'one' === $_POST['dc_portal_pub'] ? 'one' : 'luz' );
	// campos editáveis da denúncia (local, quem mandou, nome, instagram); o relato é gravado no filtro wp_insert_post_data
	if ( isset( $_POST['dc_ed_local'] ) ) {
		$antes = get_post_meta( $post_id, 'dc_local', true ) . '|' . get_post_meta( $post_id, 'dc_identidade', true ) . '|' . get_post_meta( $post_id, 'dc_nome', true );
		update_post_meta( $post_id, 'dc_local', sanitize_text_field( wp_unslash( $_POST['dc_ed_local'] ) ) );
		update_post_meta( $post_id, 'dc_identidade', ( isset( $_POST['dc_ed_identidade'] ) && 'credito' === $_POST['dc_ed_identidade'] ) ? 'credito' : 'anonimo' );
		if ( isset( $_POST['dc_ed_nome'] ) ) update_post_meta( $post_id, 'dc_nome', sanitize_text_field( wp_unslash( $_POST['dc_ed_nome'] ) ) );
		if ( isset( $_POST['dc_ed_insta'] ) ) update_post_meta( $post_id, 'dc_insta', sanitize_text_field( wp_unslash( $_POST['dc_ed_insta'] ) ) );
		$depois = get_post_meta( $post_id, 'dc_local', true ) . '|' . get_post_meta( $post_id, 'dc_identidade', true ) . '|' . get_post_meta( $post_id, 'dc_nome', true );
		// já publicada e o Israel mudou algo (e não clicou em "refazer"): atualiza a matéria do site na hora
		$mat = (int) get_post_meta( $post_id, 'dc_post_id', true );
		if ( $mat && get_post( $mat ) && empty( $_POST['dc_aprovar'] ) && ( $antes !== $depois || $tipo_mudou || ! empty( $GLOBALS['po_den_relato_mudou'] ) ) ) {
			wp_update_post( array( 'ID' => $mat, 'post_content' => po_denuncia_html_site( $post_id ) ) );
			po_limpar_cache_post( $mat );
			update_post_meta( $mat, 'po_linha_fina', po_den_linha_fina( $post_id ) );
			if ( $tipo_mudou ) { // troca a categoria da matéria (Denúncias <-> Enviado pelo leitor)
				$rot = po_den_rot( $post_id ); $cats = wp_get_post_categories( $mat );
				foreach ( po_den_tipos() as $x ) { $c = get_category_by_slug( $x['cat'][0] ); if ( $c ) $cats = array_diff( $cats, array( $c->term_id ) ); }
				$c = get_category_by_slug( $rot['cat'][0] );
				if ( ! $c ) { $t = wp_insert_term( $rot['cat'][1], 'category', array( 'slug' => $rot['cat'][0] ) ); $cid = is_wp_error( $t ) ? 0 : $t['term_id']; } else { $cid = $c->term_id; }
				if ( $cid ) $cats[] = $cid;
				wp_set_post_categories( $mat, array_values( array_unique( $cats ) ) );
			}
		}
	}
	if ( ! empty( $_POST['dc_aprovar'] ) ) {
		$md = po_denuncia_midias( $post_id );
		if ( ! $md['foto'] && ! $md['video'] ) {
			set_transient( 'po_den_aviso_' . get_current_user_id(), 'adicione uma foto ou um vídeo antes de aprovar.', 60 );
		} elseif ( '' === trim( (string) get_post_meta( $post_id, 'dc_titulo_pub', true ) ) && ! get_post_meta( $post_id, 'dc_aprovada', true ) ) {
			update_post_meta( $post_id, 'dc_liberada', current_time( 'mysql' ) ); // o robô cria o título e publica
			set_transient( 'po_den_aviso_' . get_current_user_id(), 'robo', 60 );
		} else {
			$r = po_denuncia_publicar( $post_id );
			if ( is_wp_error( $r ) ) set_transient( 'po_den_aviso_' . get_current_user_id(), $r->get_error_message(), 60 );
			else set_transient( 'po_den_aviso_' . get_current_user_id(), 'ok', 60 );
		}
	}
}, 20 );

/* relato editado pelo Israel no painel: grava no texto da denúncia (o original do leitor fica guardado) */
add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( 'po_denuncia' !== $data['post_type'] || empty( $postarr['ID'] ) || ! isset( $_POST['dc_ed_relato'] ) ) return $data;
	if ( ! isset( $_POST['dc_midia_nonce'] ) || ! wp_verify_nonce( $_POST['dc_midia_nonce'], 'dc_midia_pub' ) ) return $data;
	if ( ! current_user_can( 'edit_post', $postarr['ID'] ) ) return $data;
	$novo  = trim( sanitize_textarea_field( wp_unslash( $_POST['dc_ed_relato'] ) ) );
	$atual = trim( (string) get_post_field( 'post_content', $postarr['ID'] ) );
	if ( $novo === $atual ) return $data;
	if ( '' !== $atual && ! get_post_meta( $postarr['ID'], 'dc_relato_original', true ) ) update_post_meta( $postarr['ID'], 'dc_relato_original', $atual );
	$data['post_content'] = wp_slash( $novo );
	$GLOBALS['po_den_relato_mudou'] = true;
	return $data;
}, 10, 2 );

add_action( 'admin_notices', function () {
	$k = 'po_den_aviso_' . get_current_user_id();
	$m = get_transient( $k );
	if ( ! $m ) return;
	delete_transient( $k );
	if ( 'robo' === $m ) { echo '<div class="notice notice-success is-dismissible"><p><b>Denúncia aprovada.</b> O robô vai escrever o título, gerar as artes, publicar a matéria no site e postar no Instagram. Não precisa fazer mais nada.</p></div>'; return; }
	if ( 'ok' === $m ) echo '<div class="notice notice-success is-dismissible"><p><b>Denúncia aprovada.</b> As artes foram geradas, a matéria foi publicada no site e o robô já pode postar no Instagram.</p></div>';
	else echo '<div class="notice notice-error is-dismissible"><p><b>Não deu pra aprovar:</b> ' . esc_html( $m ) . '</p></div>';
} );

require_once get_template_directory() . '/inc/denuncia-arte.php';
require_once get_template_directory() . '/inc/denuncia-posicionamento.php';
// as rotas do robô nunca podem ficar em cache (senão ele vê lista velha e posta repetido)
add_filter( 'rest_post_dispatch', function ( $res, $server, $req ) {
	if ( 0 === strpos( $req->get_route(), '/portalone/v1/' ) ) {
		do_action( 'litespeed_control_set_nocache', 'robo portalone' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) define( 'DONOTCACHEPAGE', true );
		$res->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
	}
	return $res;
}, 10, 3 );


/* foto e vídeo da denúncia: os escolhidos pelo editor ou, se faltar, os que a pessoa mandou */
function po_denuncia_midias( $id ) {
	$foto = (int) get_post_meta( $id, 'dc_foto_pub', true );
	$video = (int) get_post_meta( $id, 'dc_video_pub', true );
	// (24/11/2026) foto escolhida tem que ser imagem e vídeo tem que ser vídeo (um .mov marcado como foto deixou a capa do site em branco)
	if ( $foto && 0 !== strpos( (string) get_post_mime_type( $foto ), 'image' ) ) $foto = 0;
	if ( $video && 0 !== strpos( (string) get_post_mime_type( $video ), 'video' ) ) $video = 0;
	foreach ( get_attached_media( '', $id ) as $a ) {
		if ( ! $foto && 0 === strpos( $a->post_mime_type, 'image' ) ) $foto = $a->ID;
		if ( ! $video && 0 === strpos( $a->post_mime_type, 'video' ) ) $video = $a->ID;
	}
	return array( 'foto' => $foto, 'video' => $video );
}
/* todos os vídeos da denúncia (o escolhido primeiro), para o robô montar um Reels com pedaços de cada um (Israel, 18/11/2026) */
function po_denuncia_videos( $id ) {
	if ( metadata_exists( 'post', $id, 'dc_videos_pub' ) ) return array_values( array_filter( array_map( 'wp_get_attachment_url', po_denuncia_lista_pub( $id, 'video' ) ) ) ); // vídeos escolhidos no painel (24/11/2026)
	$md = po_denuncia_midias( $id );
	$out = array();
	if ( $md['video'] ) $out[] = wp_get_attachment_url( $md['video'] );
	foreach ( get_attached_media( '', $id ) as $a ) {
		if ( 0 !== strpos( $a->post_mime_type, 'video' ) || (int) $a->ID === (int) $md['video'] ) continue;
		$out[] = wp_get_attachment_url( $a->ID );
	}
	return array_values( array_filter( $out ) );
}


// tipo do envio do leitor: denúncia, sugestão de pauta ou matéria enviada (Israel, 17/11/2026)
function po_den_tipos() {
	return array(
		'denuncia' => array( 'nome' => 'Denúncia', 'prefixo' => 'Denúncia', 'anon' => 'Denúncia anônima', 'por' => 'Denúncia feita por %s', 'site_por' => 'Enviada por %s', 'cabecalho' => '📢 DENÚNCIA DO LEITOR', 'cat' => array( 'denuncias', 'Denúncias' ) ),
		'pauta'    => array( 'nome' => 'Sugestão de pauta', 'prefixo' => 'Sugestão do leitor', 'anon' => 'Sugestão de leitor', 'por' => 'Sugestão de %s', 'site_por' => 'Sugestão de %s', 'cabecalho' => '💡 SUGESTÃO DO LEITOR', 'cat' => array( 'enviado-pelo-leitor', 'Enviado pelo leitor' ) ),
		'materia'  => array( 'nome' => 'Matéria enviada', 'prefixo' => 'Enviado pelo leitor', 'anon' => 'Enviada por leitor', 'por' => 'Enviada por %s', 'site_por' => 'Enviada por %s', 'cabecalho' => '📩 ENVIADO PELO LEITOR', 'cat' => array( 'enviado-pelo-leitor', 'Enviado pelo leitor' ) ),
	);
}
function po_den_tipo( $id ) {
	$t = get_post_meta( $id, 'dc_tipo', true );
	$ts = po_den_tipos();
	return isset( $ts[ $t ] ) ? $t : 'denuncia';
}
function po_den_rot( $id ) { $ts = po_den_tipos(); return $ts[ po_den_tipo( $id ) ]; }
// troca o começo da editoria ("Denúncia · Santa Luzia" -> "Sugestão do leitor · Santa Luzia")
function po_den_cat_tipo( $cat, $tipo ) {
	$ts = po_den_tipos(); $r = isset( $ts[ $tipo ] ) ? $ts[ $tipo ] : $ts['denuncia'];
	$cat = trim( (string) $cat );
	$resto = 'Santa Luzia';
	if ( '' !== $cat ) {
		$resto = $cat;
		foreach ( $ts as $x ) {
			foreach ( array( $x['prefixo'], $x['nome'] ) as $p ) {
				if ( 0 === stripos( $cat, $p ) ) { $resto = trim( ltrim( substr( $cat, strlen( $p ) ), " ·-|:" ) ); break 2; }
			}
		}
		if ( '' === $resto ) $resto = 'Santa Luzia';
	}
	return $r['prefixo'] . ' · ' . $resto;
}
function po_den_quem( $id ) {
	$r = po_den_rot( $id );
	$anon = 'credito' !== get_post_meta( $id, 'dc_identidade', true ) || ! get_post_meta( $id, 'dc_nome', true );
	return $anon ? $r['anon'] : sprintf( $r['site_por'], get_post_meta( $id, 'dc_nome', true ) );
}
function po_den_linha_fina( $id ) {
	return po_den_rot( $id )['nome'] . ' · Protocolo ' . get_post_meta( $id, 'dc_protocolo', true ) . ' · ' . po_den_quem( $id );
}

// texto da matéria da denúncia no site: protocolo, quem enviou, relato na íntegra (sem moldura)
function po_denuncia_html_site( $id ) {
	$prot  = get_post_meta( $id, 'dc_protocolo', true );
	$tipo  = po_den_tipo( $id ); $r = po_den_rot( $id );
	$html  = '<p><strong>' . esc_html( $r['nome'] ) . ' · Protocolo ' . esc_html( $prot ) . '</strong><br>' . esc_html( po_den_quem( $id ) ) . '</p>';
	$local = get_post_meta( $id, 'dc_local', true );
	if ( $local ) $html .= '<p><strong>Onde:</strong> ' . esc_html( $local ) . '</p>';
	// texto jornalístico escrito pelo robô a partir do relato (Israel, 24/11/2026); o relato vem na íntegra logo abaixo
	$tj = trim( (string) get_post_meta( $id, 'dc_texto_pub', true ) );
	if ( $tj ) foreach ( preg_split( '/\n+/', $tj ) as $par ) { if ( trim( $par ) ) $html .= '<p>' . esc_html( trim( $par ) ) . '</p>'; }
	$html .= '<p>' . ( 'denuncia' === $tipo ? 'Relato enviado' : 'Texto enviado' ) . ' ao Portal pelo canal <a href="' . esc_url( po_denuncia_link() ) . '">Faça sua denúncia</a>:</p>';
	$html .= '<blockquote><p>' . nl2br( esc_html( get_post_field( 'post_content', $id ) ) ) . '</p></blockquote>';
	foreach ( array_slice( po_denuncia_lista_pub( $id, 'foto' ), 1 ) as $f ) $html .= '<figure><img src="' . esc_url( wp_get_attachment_url( $f ) ) . '" alt=""></figure>'; // outras fotos (24/11/2026)
	$posic = function_exists( 'po_posic_texto' ) ? po_posic_texto( $id ) : '';
	if ( $posic ) $html .= '<p>' . esc_html( $posic ) . '</p>';
	if ( 'denuncia' === $tipo ) {
		if ( ! $posic ) $html .= '<p>O espaço está aberto para os citados se manifestarem.</p>';
		$html .= '<p>Viu algo errado no seu bairro? <a href="' . esc_url( po_denuncia_link() ) . '">Faça sua denúncia aqui</a>.</p>';
	} else {
		$html .= '<p>Tem uma pauta, uma história ou uma notícia do seu bairro? <a href="' . esc_url( po_denuncia_link() ) . '">Envie para o Portal aqui</a>.</p>';
	}
	return $html;
}
// uma vez só: arruma as matérias de denúncia já publicadas (capa = foto, texto novo)
add_action( 'init', function () {
	if ( get_option( 'po_den_site_v2' ) ) return;
	update_option( 'po_den_site_v2', 1 );
	foreach ( get_posts( array( 'post_type' => 'po_denuncia', 'post_status' => 'any', 'posts_per_page' => 100, 'meta_key' => 'dc_post_id' ) ) as $d ) {
		$mat = (int) get_post_meta( $d->ID, 'dc_post_id', true );
		if ( ! $mat || ! get_post( $mat ) ) continue;
		$md = po_denuncia_midias( $d->ID );
		if ( $md['foto'] ) set_post_thumbnail( $mat, $md['foto'] );
		wp_update_post( array( 'ID' => $mat, 'post_content' => po_denuncia_html_site( $d->ID ) ) );
		$anon = 'credito' !== get_post_meta( $d->ID, 'dc_identidade', true ) || ! get_post_meta( $d->ID, 'dc_nome', true );
		update_post_meta( $mat, 'po_linha_fina', 'Denúncia · Protocolo ' . get_post_meta( $d->ID, 'dc_protocolo', true ) . ' · ' . ( $anon ? 'Denúncia anônima' : 'Enviada por ' . get_post_meta( $d->ID, 'dc_nome', true ) ) );
	}
}, 99 );

function po_denuncia_publicar( $id ) {
	$titulo = trim( (string) get_post_meta( $id, 'dc_titulo_pub', true ) );
	if ( '' === $titulo ) return new WP_Error( 'sem_titulo', 'escreva o título da arte.' );
	$md = po_denuncia_midias( $id );
	if ( ! $md['foto'] && ! $md['video'] ) return new WP_Error( 'sem_midia', 'adicione uma foto ou um vídeo na caixa "Publicar esta denúncia".' );
	if ( ! function_exists( 'imagettftext' ) ) return new WP_Error( 'sem_gd', 'o servidor não tem o GD com fontes ativado.' );

	$video   = (bool) $md['video'];
	$arq     = $md['foto'] ? get_attached_file( $md['foto'] ) : '';
	$prot    = get_post_meta( $id, 'dc_protocolo', true );
	$anon    = 'credito' !== get_post_meta( $id, 'dc_identidade', true );
	$nome    = get_post_meta( $id, 'dc_nome', true );
	if ( ! $anon && ! $nome ) $anon = true;
	$portal  = get_post_meta( $id, 'dc_portal_pub', true ) === 'one' ? 'one' : 'luz';
	$cat     = get_post_meta( $id, 'dc_cat_pub', true );
	$tipo    = po_den_tipo( $id ); $rot = po_den_rot( $id );
	$cat     = po_den_cat_tipo( $cat, $tipo );
	update_post_meta( $id, 'dc_cat_pub', $cat );
	$selo    = $anon ? $rot['anon'] : sprintf( $rot['por'], $nome );
	$base    = array( 'portal' => $portal, 'foto' => $arq, 'cat' => $cat, 'titulo' => $titulo, 'anonima' => $anon, 'nome' => $nome, 'protocolo' => $prot, 'selo' => $selo );

	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'denuncias';
	wp_mkdir_p( $dir );
	$slug = sanitize_file_name( strtolower( $prot ? $prot : 'denuncia-' . $id ) ) . '-' . time();
	$artes = array();
	foreach ( array( 'feed', 'reels', 'site' ) as $f ) {
		$d = $base; $d['formato'] = $f;
		if ( 'reels' === $f && $video ) $d['foto'] = ''; // Reels com vídeo: moldura transparente pra ir por cima do vídeo
		$saida = $dir . '/' . $slug . '-' . $f . '.png';
		if ( ! po_arte_denuncia( $d, $saida ) ) return new WP_Error( 'arte', 'não consegui gerar a arte (' . $f . ').' );
		// o Instagram só aceita JPG: o feed (e o Reels com foto) saem em JPG; o Reels com vídeo fica PNG transparente
		if ( 'feed' === $f || ( 'reels' === $f && ! $video ) ) {
			$png = @imagecreatefrompng( $saida );
			if ( $png ) {
				$jpg = preg_replace( '/\.png$/', '.jpg', $saida );
				$fundo = imagecreatetruecolor( imagesx( $png ), imagesy( $png ) );
				imagefill( $fundo, 0, 0, imagecolorallocate( $fundo, 12, 30, 74 ) );
				imagecopy( $fundo, $png, 0, 0, 0, 0, imagesx( $png ), imagesy( $png ) );
				if ( imagejpeg( $fundo, $jpg, 92 ) ) { @unlink( $saida ); $saida = $jpg; }
				imagedestroy( $fundo ); imagedestroy( $png );
			}
		}
		$artes[ $f ] = trailingslashit( $up['baseurl'] ) . 'denuncias/' . basename( $saida );
		$artes[ $f . '_arq' ] = $saida;
	}

	// site: a capa é a própria foto, sem moldura e sem degradê (Israel, 15/11/2026)
	// NUNCA a arte com moldura no site (Israel, 15/11/2026 21h16). Só vídeo: a capa é um quadro do vídeo, cortado na horizontal.
	$capa_id = 0;
	if ( $md['foto'] ) {
		$capa_id = $md['foto'];
	} elseif ( $md['video'] ) {
		$capa_id = (int) get_post_meta( $id, 'dc_capa_video', true );
		if ( ! $capa_id || ! get_post( $capa_id ) ) $capa_id = po_denuncia_quadro_servidor( $id, $md['video'] );
	}
	update_post_meta( $id, 'dc_capa_pendente', $capa_id ? 0 : 1 ); // sem quadro ainda: o robô tira o print do vídeo e manda

	$html = po_denuncia_html_site( $id );

	$cats = array();
	$c_den = get_category_by_slug( $rot['cat'][0] );
	if ( $c_den ) { $cats[] = $c_den->term_id; }
	else { $t = wp_insert_term( $rot['cat'][1], 'category', array( 'slug' => $rot['cat'][0] ) ); if ( ! is_wp_error( $t ) ) $cats[] = $t['term_id']; }
	if ( 'luz' === $portal && ( $c_sl = get_category_by_slug( 'santa-luzia' ) ) ) $cats[] = $c_sl->term_id;

	$mat = (int) get_post_meta( $id, 'dc_post_id', true );
	$dados = array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $titulo, 'post_content' => $html, 'post_category' => $cats );
	if ( $mat && get_post( $mat ) ) { $dados['ID'] = $mat; wp_update_post( $dados ); }
	else { $mat = wp_insert_post( $dados ); }
	if ( ! $mat || is_wp_error( $mat ) ) return new WP_Error( 'materia', 'não consegui publicar a matéria no site.' );
	if ( $capa_id ) set_post_thumbnail( $mat, $capa_id );
	else delete_post_thumbnail( $mat ); // nada de arte com moldura enquanto o print do vídeo não chega
	update_post_meta( $mat, 'po_denuncia_id', $id );
	update_post_meta( $mat, 'po_linha_fina', po_den_linha_fina( $id ) );

	update_post_meta( $id, 'dc_post_id', $mat );
	update_post_meta( $id, 'dc_artes', array( 'feed' => $artes['feed'], 'reels' => $artes['reels'], 'site' => $artes['site'] ) );
	update_post_meta( $id, 'dc_aprovada', current_time( 'mysql' ) );
	if ( 'postado' !== get_post_meta( $id, 'dc_insta_status', true ) ) update_post_meta( $id, 'dc_insta_status', 'pendente' );
	return $mat;
}

/* ---------- lista para o robô postar no Instagram ----------
 * GET  /wp-json/portalone/v1/denuncias?chave=XXX          -> denúncias aprovadas que ainda não foram pro Instagram
 * POST /wp-json/portalone/v1/denuncias/123/postada?chave=XXX -> marca como postada */
/* ---------- capa do site quando a denúncia só tem vídeo: print do vídeo cortado na horizontal (16:9), sem moldura ---------- */
// recorta qualquer imagem no meio para 1280x720 e guarda como capa da denúncia (e da matéria, se já existir)
function po_denuncia_salvar_capa( $id, $origem ) {
	$info = @getimagesize( $origem );
	if ( ! $info ) return 0;
	$src = 'image/png' === $info['mime'] ? @imagecreatefrompng( $origem ) : ( 'image/webp' === $info['mime'] && function_exists( 'imagecreatefromwebp' ) ? @imagecreatefromwebp( $origem ) : @imagecreatefromjpeg( $origem ) );
	if ( ! $src ) return 0;
	$w = imagesx( $src ); $h = imagesy( $src );
	if ( $w / $h > 16 / 9 ) { $cw = (int) round( $h * 16 / 9 ); $ch = $h; } else { $cw = $w; $ch = (int) round( $w * 9 / 16 ); }
	// foto/print em pé: corta mais perto do topo, para não cortar a cabeça (Israel, 17/11/2026)
	$fy = $h > $w ? 0.22 : 0.5;
	$x = (int) ( ( $w - $cw ) / 2 ); $y = (int) max( 0, min( $h - $ch, round( $fy * $h - $ch / 2 ) ) );
	$dst = imagecreatetruecolor( 1280, 720 );
	imagecopyresampled( $dst, $src, 0, 0, $x, $y, 1280, 720, $cw, $ch );
	$up = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'denuncias';
	wp_mkdir_p( $dir );
	$prot = get_post_meta( $id, 'dc_protocolo', true );
	$arq = $dir . '/' . sanitize_file_name( strtolower( $prot ? $prot : 'denuncia-' . $id ) ) . '-capa-' . time() . '.jpg';
	$ok = imagejpeg( $dst, $arq, 88 );
	imagedestroy( $dst ); imagedestroy( $src );
	if ( ! $ok ) return 0;
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$cid = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'Denúncia ' . $prot, 'post_status' => 'inherit' ), $arq );
	if ( ! $cid || is_wp_error( $cid ) ) return 0;
	wp_update_attachment_metadata( $cid, wp_generate_attachment_metadata( $cid, $arq ) );
	update_post_meta( $id, 'dc_capa_video', $cid );
	update_post_meta( $id, 'dc_capa_pendente', 0 );
	$mat = (int) get_post_meta( $id, 'dc_post_id', true );
	if ( $mat && get_post( $mat ) ) set_post_thumbnail( $mat, $cid );
	return $cid;
}
// tenta tirar o print direto no servidor (só funciona se a hospedagem tiver ffmpeg); se não der, o robô faz
function po_denuncia_quadro_servidor( $id, $video_id ) {
	$video = get_attached_file( $video_id );
	if ( ! $video || ! file_exists( $video ) || ! function_exists( 'exec' ) ) return 0;
	$off = array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) );
	if ( in_array( 'exec', $off, true ) ) return 0;
	$tmp = trailingslashit( get_temp_dir() ) . 'den-' . $id . '-' . time() . '.jpg';
	foreach ( array( '1', '0' ) as $seg ) {
		@exec( 'ffmpeg -y -loglevel error -ss ' . $seg . ' -i ' . escapeshellarg( $video ) . ' -frames:v 1 -q:v 2 ' . escapeshellarg( $tmp ) . ' 2>&1', $saida, $cod );
		if ( 0 === $cod && file_exists( $tmp ) && filesize( $tmp ) > 0 ) break;
	}
	if ( ! file_exists( $tmp ) ) return 0;
	$cid = po_denuncia_salvar_capa( $id, $tmp );
	@unlink( $tmp );
	return $cid;
}
add_action( 'init', function () { if ( get_option( 'po_den_reserva_v2' ) ) return; update_option( 'po_den_reserva_v2', 1 ); foreach ( get_posts( array( 'post_type' => 'po_denuncia', 'post_status' => 'any', 'posts_per_page' => 200, 'fields' => 'ids', 'meta_key' => 'dc_insta_reserva' ) ) as $did ) delete_post_meta( $did, 'dc_insta_reserva' ); }, 102 );
add_action( 'init', function () { if ( get_option( 'po_den_cache_v1' ) ) return; update_option( 'po_den_cache_v1', 1 ); do_action( 'litespeed_purge_all' ); }, 101 );
// uma vez só: tira a arte com moldura da capa das matérias de denúncia já publicadas que só tinham vídeo
add_action( 'init', function () {
	if ( get_option( 'po_den_site_v3' ) ) return;
	update_option( 'po_den_site_v3', 1 );
	foreach ( get_posts( array( 'post_type' => 'po_denuncia', 'post_status' => 'any', 'posts_per_page' => 200, 'meta_key' => 'dc_post_id' ) ) as $d ) {
		$mat = (int) get_post_meta( $d->ID, 'dc_post_id', true );
		if ( ! $mat || ! get_post( $mat ) ) continue;
		$md = po_denuncia_midias( $d->ID );
		if ( $md['foto'] ) { set_post_thumbnail( $mat, $md['foto'] ); continue; }
		if ( ! $md['video'] ) continue;
		$cid = (int) get_post_meta( $d->ID, 'dc_capa_video', true );
		if ( $cid && get_post( $cid ) ) { set_post_thumbnail( $mat, $cid ); continue; }
		delete_post_thumbnail( $mat );
		update_post_meta( $d->ID, 'dc_capa_pendente', 1 );
		po_denuncia_quadro_servidor( $d->ID, $md['video'] );
	}
}, 100 );

/* capa trocada (ou matéria de denúncia atualizada): limpa o cache do LiteSpeed na hora, senão o leitor continua vendo a imagem antiga */
function po_limpar_cache_post( $post_id ) {
	do_action( 'litespeed_purge_post', $post_id );
	do_action( 'litespeed_purge_url', get_permalink( $post_id ) );
	do_action( 'litespeed_purge_all' ); // a capa também aparece na home e nas listas
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $gancho ) {
	add_action( $gancho, function ( $mid, $post_id, $chave ) {
		if ( '_thumbnail_id' === $chave && get_post_meta( $post_id, 'po_denuncia_id', true ) ) po_limpar_cache_post( $post_id );
	}, 10, 3 );
}

function po_denuncia_chave() {
	$k = get_option( 'po_denuncia_chave' );
	if ( ! $k ) { $k = wp_generate_password( 24, false ); update_option( 'po_denuncia_chave', $k ); }
	return $k;
}
add_action( 'rest_api_init', function () {
	$ok = function ( $req ) { return hash_equals( po_denuncia_chave(), (string) $req->get_param( 'chave' ) ); };
	register_rest_route( 'portalone/v1', '/denuncias', array( 'methods' => 'GET', 'permission_callback' => $ok, 'callback' => function ( $req ) {
		$todas = (bool) $req->get_param( 'todas' );
		// (24/11/2026) sem limite de 50: as já postadas ficam de fora da busca, senão as novas sumiam da lista
		$qa = array( 'post_type' => 'po_denuncia', 'post_status' => 'any', 'posts_per_page' => 100, 'meta_key' => 'dc_aprovada', 'orderby' => 'meta_value', 'order' => 'ASC' );
		if ( ! $todas ) $qa['meta_query'] = array( 'relation' => 'OR', array( 'key' => 'dc_insta_status', 'compare' => 'NOT EXISTS' ), array( 'key' => 'dc_insta_status', 'value' => 'postado', 'compare' => '!=' ) );
		$q = get_posts( $qa );
		$out = array();
		foreach ( $q as $p ) {
			$st = get_post_meta( $p->ID, 'dc_insta_status', true );
			if ( ! $todas && 'postado' === $st ) continue;
			// trava: quem pegou a denúncia tem 30 min pra postar; outro robô não recebe a mesma (evita post repetido)
			// a trava é por robô (&robo=<código da sessão>): o MESMO robô pode abrir a lista quantas vezes quiser;
			// outro robô não recebe a denúncia por 30 min. Sem &robo= a lista só mostra, não reserva (15/11 22h30:
			// o robô se travava sozinho ao abrir a lista 2 vezes e as denúncias 6354/6356 sumiam).
			$robo = substr( sanitize_key( (string) $req->get_param( 'robo' ) ), 0, 40 );
			if ( ! $todas && $robo ) {
				$res  = (int) get_post_meta( $p->ID, 'dc_insta_reserva', true );
				$dono = (string) get_post_meta( $p->ID, 'dc_insta_reserva_robo', true );
				if ( $res && $res > time() - 1800 && $dono && $dono !== $robo ) continue;
				update_post_meta( $p->ID, 'dc_insta_reserva', time() );
				update_post_meta( $p->ID, 'dc_insta_reserva_robo', $robo );
			}
			$md = po_denuncia_midias( $p->ID );
			$anon = 'credito' !== get_post_meta( $p->ID, 'dc_identidade', true ) || ! get_post_meta( $p->ID, 'dc_nome', true );
			$art = (array) get_post_meta( $p->ID, 'dc_artes', true );
			$mat = (int) get_post_meta( $p->ID, 'dc_post_id', true );
			$out[] = array(
				'id' => $p->ID, 'protocolo' => get_post_meta( $p->ID, 'dc_protocolo', true ),
				'titulo' => get_post_meta( $p->ID, 'dc_titulo_pub', true ), 'editoria' => get_post_meta( $p->ID, 'dc_cat_pub', true ),
				'moldura' => get_post_meta( $p->ID, 'dc_portal_pub', true ) === 'one' ? 'Portal ONE News' : 'Portal Luziense',
				'anonima' => $anon, 'nome' => $anon ? '' : get_post_meta( $p->ID, 'dc_nome', true ),
				'tipo' => po_den_tipo( $p->ID ), 'tipo_nome' => po_den_rot( $p->ID )['nome'], 'cabecalho' => po_den_rot( $p->ID )['cabecalho'],
				'assinatura' => $anon ? '' : sprintf( po_den_rot( $p->ID )['por'], get_post_meta( $p->ID, 'dc_nome', true ) ),
				'local' => get_post_meta( $p->ID, 'dc_local', true ), 'relato' => $p->post_content,
				'posicionamento' => function_exists( 'po_posic_texto' ) ? po_posic_texto( $p->ID ) : '',
				'instagram_formato' => $md['video'] ? 'reels' : 'feed',
				'midia_tipo' => $md['video'] ? 'video' : 'foto',
				'midia_url' => $md['video'] ? wp_get_attachment_url( $md['video'] ) : ( $md['foto'] ? wp_get_attachment_url( $md['foto'] ) : '' ),
				'foto_url' => $md['foto'] ? wp_get_attachment_url( $md['foto'] ) : '', 'fotos_url' => array_values( array_filter( array_map( 'wp_get_attachment_url', po_denuncia_lista_pub( $p->ID, 'foto' ) ) ) ), /* todas as fotos (25/11/2026) */
				'video_url' => $md['video'] ? wp_get_attachment_url( $md['video'] ) : '',
				'videos_url' => po_denuncia_videos( $p->ID ),
				'arte_feed' => isset( $art['feed'] ) ? $art['feed'] : '', 'arte_reels' => isset( $art['reels'] ) ? $art['reels'] : '', 'capa_site' => isset( $art['site'] ) ? $art['site'] : '',
				'materia_url' => $mat ? get_permalink( $mat ) : '', 'instagram' => $st ? $st : 'pendente',
				'texto_jornalistico' => (string) get_post_meta( $p->ID, 'dc_texto_pub', true ),
			);
		}
		return $out;
	} ) );
	register_rest_route( 'portalone/v1', '/denuncias/para-titular', array( 'methods' => 'GET', 'permission_callback' => $ok, 'callback' => function () {
		// (24/11/2026) só as que ainda não têm título; antes pegava as 30 mais antigas e as novas ficavam de fora
		$q = get_posts( array( 'post_type' => 'po_denuncia', 'post_status' => 'any', 'posts_per_page' => 100, 'meta_key' => 'dc_liberada', 'orderby' => 'meta_value', 'order' => 'ASC', 'meta_query' => array( array( 'key' => 'dc_aprovada', 'compare' => 'NOT EXISTS' ) ) ) );
		$out = array();
		foreach ( $q as $p ) {
			if ( get_post_meta( $p->ID, 'dc_aprovada', true ) ) continue;
			$res = (int) get_post_meta( $p->ID, 'dc_titulo_reserva', true );
			if ( $res && $res > time() - 600 ) continue; // outro robô já está escrevendo o título
			update_post_meta( $p->ID, 'dc_titulo_reserva', time() );
			$md = po_denuncia_midias( $p->ID );
			$anon = 'credito' !== get_post_meta( $p->ID, 'dc_identidade', true ) || ! get_post_meta( $p->ID, 'dc_nome', true );
			$out[] = array(
				'id' => $p->ID, 'protocolo' => get_post_meta( $p->ID, 'dc_protocolo', true ), 'local' => get_post_meta( $p->ID, 'dc_local', true ),
				'relato' => $p->post_content, 'anonima' => $anon, 'nome' => $anon ? '' : get_post_meta( $p->ID, 'dc_nome', true ),
				'tipo' => po_den_tipo( $p->ID ), 'editoria_inicio' => po_den_rot( $p->ID )['prefixo'],
				'foto_url' => $md['foto'] ? wp_get_attachment_url( $md['foto'] ) : '', 'fotos_url' => array_values( array_filter( array_map( 'wp_get_attachment_url', po_denuncia_lista_pub( $p->ID, 'foto' ) ) ) ), /* todas as fotos (25/11/2026) */ 'video_url' => $md['video'] ? wp_get_attachment_url( $md['video'] ) : '',
			);
		}
		return $out;
	} ) );
	register_rest_route( 'portalone/v1', '/denuncias/(?P<id>\d+)/titulo', array( 'methods' => 'POST', 'permission_callback' => $ok, 'callback' => function ( $req ) {
		$id = (int) $req['id'];
		if ( 'po_denuncia' !== get_post_type( $id ) || ! get_post_meta( $id, 'dc_liberada', true ) ) return new WP_Error( 'nao', 'denúncia não aprovada pelo Israel', array( 'status' => 403 ) );
		if ( get_post_meta( $id, 'dc_aprovada', true ) ) return array( 'ok' => true, 'ja_publicada' => true );
		$t = sanitize_text_field( (string) $req->get_param( 'titulo' ) );
		if ( '' === $t ) return new WP_Error( 'titulo', 'mande o titulo', array( 'status' => 400 ) );
		update_post_meta( $id, 'dc_titulo_pub', function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 120 ) : substr( $t, 0, 120 ) );
		$ed = sanitize_text_field( (string) $req->get_param( 'editoria' ) );
		if ( $ed ) update_post_meta( $id, 'dc_cat_pub', po_den_cat_tipo( $ed, po_den_tipo( $id ) ) );
		$mo = $req->get_param( 'moldura' );
		if ( $mo ) update_post_meta( $id, 'dc_portal_pub', 'one' === $mo ? 'one' : 'luz' );
		try { $r = po_denuncia_publicar( $id ); } catch ( Throwable $e ) { return new WP_Error( 'falhou', 'erro no site: ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')', array( 'status' => 500 ) ); }
		if ( is_wp_error( $r ) ) return new WP_Error( 'falhou', $r->get_error_message(), array( 'status' => 400 ) );
		return array( 'ok' => true, 'materia_url' => get_permalink( $r ) );
	} ) );
	// texto jornalístico da denúncia/sugestão (Israel, 24/11/2026): o robô escreve e o site põe na matéria, antes do relato na íntegra
	register_rest_route( 'portalone/v1', '/denuncias/(?P<id>\d+)/texto', array( 'methods' => 'POST', 'permission_callback' => $ok, 'callback' => function ( $req ) {
		$id = (int) $req['id'];
		if ( 'po_denuncia' !== get_post_type( $id ) ) return new WP_Error( 'nao', 'denúncia não encontrada', array( 'status' => 404 ) );
		$t = sanitize_textarea_field( (string) $req->get_param( 'texto' ) );
		if ( mb_strlen( $t ) < 40 ) return new WP_Error( 'texto', 'mande o texto jornalístico', array( 'status' => 400 ) );
		update_post_meta( $id, 'dc_texto_pub', $t );
		$mat = (int) get_post_meta( $id, 'dc_post_id', true );
		if ( $mat && get_post( $mat ) ) {
			wp_update_post( array( 'ID' => $mat, 'post_content' => po_denuncia_html_site( $id ) ) );
			if ( function_exists( 'po_limpar_cache_post' ) ) po_limpar_cache_post( $mat );
		}
		return array( 'ok' => true, 'materia_url' => $mat ? get_permalink( $mat ) : '' );
	} ) );
	register_rest_route( 'portalone/v1', '/denuncias/(?P<id>\d+)/postada', array( 'methods' => 'POST', 'permission_callback' => $ok, 'callback' => function ( $req ) {
		$id = (int) $req['id'];
		if ( 'po_denuncia' !== get_post_type( $id ) ) return new WP_Error( 'nao', 'denúncia não encontrada', array( 'status' => 404 ) );
		update_post_meta( $id, 'dc_insta_status', 'postado' );
		update_post_meta( $id, 'dc_insta_em', current_time( 'mysql' ) );
		return array( 'ok' => true );
	} ) );
	// denúncias publicadas que só têm vídeo e ainda estão sem capa no site: o robô tira o print e manda
	register_rest_route( 'portalone/v1', '/denuncias/sem-capa', array( 'methods' => 'GET', 'permission_callback' => $ok, 'callback' => function () {
		$out = array();
		foreach ( get_posts( array( 'post_type' => 'po_denuncia', 'post_status' => 'any', 'posts_per_page' => 30, 'meta_key' => 'dc_capa_pendente', 'meta_value' => '1' ) ) as $p ) {
			$md = po_denuncia_midias( $p->ID );
			if ( ! $md['video'] || $md['foto'] ) { update_post_meta( $p->ID, 'dc_capa_pendente', 0 ); continue; }
			$mat = (int) get_post_meta( $p->ID, 'dc_post_id', true );
			$out[] = array( 'id' => $p->ID, 'protocolo' => get_post_meta( $p->ID, 'dc_protocolo', true ), 'video_url' => wp_get_attachment_url( $md['video'] ), 'materia_url' => $mat ? get_permalink( $mat ) : '' );
		}
		return $out;
	} ) );
	// recebe o print do vídeo (corpo da requisição = a imagem JPG); o site corta em 16:9 e põe de capa na matéria
	register_rest_route( 'portalone/v1', '/denuncias/(?P<id>\d+)/capa', array( 'methods' => 'POST', 'permission_callback' => $ok, 'callback' => function ( $req ) {
		$id = (int) $req['id'];
		if ( 'po_denuncia' !== get_post_type( $id ) ) return new WP_Error( 'nao', 'denúncia não encontrada', array( 'status' => 404 ) );
		$corpo = $req->get_body();
		$arqs = $req->get_file_params();
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$tmp = wp_tempnam( 'den-capa' );
		if ( ! empty( $arqs['imagem']['tmp_name'] ) ) copy( $arqs['imagem']['tmp_name'], $tmp );
		elseif ( $corpo ) file_put_contents( $tmp, $corpo );
		else return new WP_Error( 'vazio', 'mande a imagem no corpo da requisição', array( 'status' => 400 ) );
		$cid = po_denuncia_salvar_capa( $id, $tmp );
		@unlink( $tmp );
		if ( ! $cid ) return new WP_Error( 'imagem', 'não consegui ler a imagem (mande JPG ou PNG)', array( 'status' => 400 ) );
		return array( 'ok' => true, 'capa' => wp_get_attachment_url( $cid ) );
	} ) );
} );
function po_denuncia_metabox_detalhes( $post ) {
	$protocolo  = get_post_meta( $post->ID, 'dc_protocolo', true );
	$local      = get_post_meta( $post->ID, 'dc_local', true );
	$identidade = get_post_meta( $post->ID, 'dc_identidade', true );
	$nome       = get_post_meta( $post->ID, 'dc_nome', true );
	$insta      = get_post_meta( $post->ID, 'dc_insta', true );
	$relato     = $post->post_content;
	$anexos     = $post->ID ? get_attached_media( '', $post->ID ) : array();
	?>
	<style>
		.dc-box{font-size:14px;line-height:1.6;color:#1d2327}
		.dc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:18px}
		.dc-campo b{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;margin-bottom:3px;font-weight:600}
		.dc-relato{background:#f6f7f9;border:1px solid #e2e4e9;border-radius:8px;padding:14px 16px;white-space:pre-wrap;margin:6px 0 20px;max-width:640px}
		.dc-midia h3{font-size:14px;margin:0 0 10px}
		.dc-anexos{display:flex;flex-wrap:wrap;gap:14px}
		.dc-anexo{border:1px solid #e2e4e9;border-radius:8px;padding:10px;background:#fff}
		.dc-anexo img{max-width:220px;max-height:220px;display:block;border-radius:5px}
		.dc-anexo video{max-width:300px;display:block;border-radius:5px}
		.dc-anexo audio{width:300px}
	</style>
	<div class="dc-box">
		<?php
		// guarda o texto original do leitor na primeira vez que o Israel editar (nunca se perde)
		$original = get_post_meta( $post->ID, 'dc_relato_original', true );
		?>
		<div class="dc-grid">
			<div class="dc-campo"><b>Protocolo</b><?php echo esc_html( $protocolo ?: '—' ); ?></div>
			<div class="dc-campo"><b>Recebido em</b><?php echo $post->ID ? esc_html( get_the_date( 'd/m/Y \à\s H:i', $post ) ) : '—'; ?></div>
		</div>

		<div class="dc-edit">
			<label class="dc-campo"><b>Onde (bairro / cidade)</b>
				<input type="text" name="dc_ed_local" value="<?php echo esc_attr( $local ); ?>" placeholder="Ex.: Bairro Imperial, Santa Luzia">
			</label>
			<label class="dc-campo"><b>Tipo do envio</b>
				<?php $tp_at = po_den_tipo( $post->ID ); ?>
				<select name="dc_tipo"><?php foreach ( po_den_tipos() as $tk => $tx ) : ?><option value="<?php echo esc_attr( $tk ); ?>" <?php selected( $tp_at, $tk ); ?>><?php echo esc_html( $tx['nome'] ); ?></option><?php endforeach; ?></select>
				<small style="color:#646970">Mandou sugestão de pauta como denúncia? Troque aqui e clique em Atualizar (se já publicou, depois em Refazer as artes).</small>
			</label>
			<label class="dc-campo"><b>Quem mandou</b>
				<select name="dc_ed_identidade" id="dc_ed_identidade">
					<option value="anonimo" <?php selected( 'credito' !== $identidade ); ?>>Denúncia anônima</option>
					<option value="credito" <?php selected( 'credito', $identidade ); ?>>Com o nome da pessoa</option>
				</select>
			</label>
			<label class="dc-campo dc-so-nome"><b>Nome</b>
				<input type="text" name="dc_ed_nome" value="<?php echo esc_attr( $nome ); ?>" placeholder="Nome que aparece na arte e na matéria">
			</label>
			<label class="dc-campo dc-so-nome"><b>Instagram da pessoa</b>
				<input type="text" name="dc_ed_insta" value="<?php echo esc_attr( $insta ); ?>" placeholder="@usuario (opcional)">
			</label>
		</div>

		<label class="dc-campo" style="display:block"><b>Relato (texto da denúncia)</b></label>
		<?php if ( ! trim( $relato ) ) : ?>
			<p style="margin:0 0 6px;color:#996800"><b>O leitor não mandou texto.</b> Escreva aqui o relato — ele vai para a matéria, para a legenda do Instagram e o robô usa para criar o título.</p>
		<?php endif; ?>
		<textarea name="dc_ed_relato" rows="8" class="dc-relato-ed" placeholder="Escreva aqui o que aconteceu, onde e quando."><?php echo esc_textarea( $relato ); ?></textarea>
		<?php if ( $original && $original !== $relato ) : ?>
			<details style="margin:-12px 0 20px;max-width:640px"><summary style="cursor:pointer;color:#646970">Ver o texto original que o leitor mandou</summary>
				<div class="dc-relato" style="margin-top:8px"><?php echo esc_html( $original ); ?></div>
			</details>
		<?php endif; ?>
		<p style="margin:-10px 0 20px;color:#646970;font-size:12px">Depois de mudar, clique em <b>Atualizar</b> (botão azul no topo/lateral). Se a denúncia já foi publicada, a matéria do site é atualizada na hora. O que já foi postado no Instagram não muda.</p>
		<style>
			.dc-edit{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:18px;max-width:900px}
			.dc-edit input,.dc-edit select{width:100%;font-size:16px}
			.dc-relato-ed{width:100%;max-width:640px;font-size:16px;line-height:1.6;border-radius:8px;padding:12px 14px;margin:0 0 20px}
		</style>
		<script>
		(function () {
			var s = document.getElementById('dc_ed_identidade');
			function v() { document.querySelectorAll('.dc-so-nome').forEach(function (e) { e.style.display = s.value === 'credito' ? '' : 'none'; }); }
			s.addEventListener('change', v); v();
			document.querySelectorAll('[name^="dc_ed_"]').forEach(function (e) { e.addEventListener('input', function () { window.dcSujo = true; }); });
		})();
		</script>

		<div class="dc-midia">
			<h3>Anexos<?php echo $anexos ? ' (' . count( $anexos ) . ')' : ''; ?></h3>
			<?php if ( ! $anexos ) : ?>
				<p style="color:#6b7280">Nenhum arquivo enviado com essa denúncia.</p>
			<?php else : ?>
				<div class="dc-anexos">
					<?php foreach ( $anexos as $a ) :
						$url  = wp_get_attachment_url( $a->ID );
						$mime = get_post_mime_type( $a->ID );
						if ( ! $url ) continue;
						?>
						<div class="dc-anexo">
							<?php if ( 0 === strpos( $mime, 'image/' ) ) : ?>
								<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( $url ); ?>" alt=""></a>
							<?php elseif ( 0 === strpos( $mime, 'video/' ) ) : ?>
								<video controls preload="metadata"><source src="<?php echo esc_url( $url ); ?>" type="<?php echo esc_attr( 'video/quicktime' === $mime ? 'video/mp4' : $mime ); ?>"></video><a href="<?php echo esc_url( $url ); ?>" download style="display:block;font-size:12px;margin-top:4px">Baixar o vídeo (se não abrir aqui)</a>
							<?php elseif ( 0 === strpos( $mime, 'audio/' ) ) : ?>
								<audio controls><source src="<?php echo esc_url( $url ); ?>" type="<?php echo esc_attr( $mime ); ?>"></audio>
							<?php else : ?>
								<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( basename( $url ) ); ?></a>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/* aceita os formatos que normalmente chegam de celular (foto HEIC do iPhone, áudio/vídeo gravado no navegador) */
add_filter( 'upload_mimes', function ( $mimes ) {
	$mimes['webm'] = 'video/webm';
	$mimes['heic'] = 'image/heic';
	$mimes['heif'] = 'image/heif';
	$mimes['mov']  = 'video/quicktime';
	return $mimes;
} );

/* colunas da lista, pra bater o olho e já entender do que se trata */
add_filter( 'manage_po_denuncia_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => 'Protocolo', 'dc_situacao' => 'Situação', 'dc_resumo' => 'Relato', 'dc_local' => 'Onde', 'dc_quem' => 'Quem mandou', 'dc_midia' => 'Anexos', 'date' => 'Recebido em' );
} );
add_action( 'manage_po_denuncia_posts_custom_column', function ( $col, $id ) {
	if ( 'dc_resumo' === $col ) {
		$t = get_post_field( 'post_content', $id );
		echo esc_html( mb_strlen( $t ) > 110 ? mb_substr( $t, 0, 110 ) . '…' : $t );
	}
	if ( 'dc_situacao' === $col ) {
		if ( get_post_meta( $id, 'dc_aprovada', true ) ) echo '<b style="color:#1e7e34">✅ Concluída</b><br><small>' . ( 'postado' === get_post_meta( $id, 'dc_insta_status', true ) ? 'Instagram: postado' : 'Instagram: aguardando o robô' ) . '</small>';
		elseif ( get_post_meta( $id, 'dc_liberada', true ) ) echo '<b style="color:#135e96">✅ Aprovada</b><br><small>robô publicando</small>';
		else { $m = po_denuncia_midias( $id ); echo ( $m['foto'] || $m['video'] ) ? '<b style="color:#996800">⏳ Aguardando sua aprovação</b>' : '<b style="color:#b32d2e">Falta foto ou vídeo</b>'; }
	}
	if ( 'dc_local' === $col ) echo esc_html( get_post_meta( $id, 'dc_local', true ) ?: '—' );
	if ( 'dc_quem' === $col ) {
		$identidade = get_post_meta( $id, 'dc_identidade', true );
		if ( 'credito' === $identidade ) {
			$nome = get_post_meta( $id, 'dc_nome', true ); $insta = get_post_meta( $id, 'dc_insta', true );
			echo '<strong>' . esc_html( $nome ?: 'Sem nome' ) . '</strong>' . ( $insta ? ' · ' . esc_html( $insta ) : '' );
		} else { echo '<em>Anônimo</em>'; }
	}
	if ( 'dc_midia' === $col ) {
		$anexos = get_attached_media( '', $id );
		echo $anexos ? count( $anexos ) . ' arquivo(s)' : '—';
	}
}, 10, 2 );

/* e-mail de aviso: uma aba de configuração simples, dentro do próprio menu de Denúncias */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=po_denuncia', 'Configurações', 'Configurações', 'manage_options', 'po-denuncia-config', 'po_denuncia_pagina_config' );
} );
function po_denuncia_pagina_config() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( isset( $_POST['po_denuncia_email_nonce'] ) && wp_verify_nonce( $_POST['po_denuncia_email_nonce'], 'po_denuncia_email' ) ) {
		update_option( 'po_denuncia_email', sanitize_email( $_POST['po_denuncia_email'] ) );
		echo '<div class="updated"><p>E-mail salvo.</p></div>';
	}
	$email = get_option( 'po_denuncia_email', get_option( 'admin_email' ) );
	?>
	<div class="wrap">
		<h1>Configurações — Denúncias</h1>
		<p>Toda vez que alguém mandar uma denúncia ou sugestão de pauta pela página do site, um aviso é enviado para este e-mail.</p>
		<form method="post">
			<?php wp_nonce_field( 'po_denuncia_email', 'po_denuncia_email_nonce' ); ?>
			<table class="form-table"><tr>
				<th><label for="po_denuncia_email">E-mail de aviso</label></th>
				<td><input type="email" id="po_denuncia_email" name="po_denuncia_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text" required></td>
			</tr></table>
			<?php submit_button( 'Salvar' ); ?>
		</form>
		<h2 style="margin-top:30px">Ligação com o robô (Instagram)</h2>
		<p>O robô lê as denúncias aprovadas neste endereço. Não compartilhe a chave com ninguém além do robô.</p>
		<p><b>Endereço:</b><br><code style="user-select:all"><?php echo esc_html( rest_url( 'portalone/v1/denuncias' ) . '?chave=' . po_denuncia_chave() ); ?></code></p>
	</div>
	<?php
}

/* salva o arquivo enviado (foto, vídeo ou áudio gravado) como anexo da denúncia */
function po_denuncia_salvar_anexo( $tmp_name, $nome_arquivo, $post_id ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$conteudo = @file_get_contents( $tmp_name );
	if ( false === $conteudo ) return 0;
	$bits = wp_upload_bits( sanitize_file_name( $nome_arquivo ), null, $conteudo );
	if ( ! empty( $bits['error'] ) ) return 0;
	$tipo = wp_check_filetype( $bits['file'] );
	$anexo_id = wp_insert_attachment( array(
		'post_mime_type' => $tipo['type'] ?: 'application/octet-stream',
		'post_title'     => sanitize_file_name( $nome_arquivo ),
		'post_status'    => 'inherit',
	), $bits['file'], $post_id );
	if ( ! is_wp_error( $anexo_id ) && $anexo_id ) {
		wp_update_attachment_metadata( $anexo_id, wp_generate_attachment_metadata( $anexo_id, $bits['file'] ) );
	}
	return $anexo_id;
}

/* recebe o envio da página pública (visitante não precisa estar logado) */
add_action( 'wp_ajax_nopriv_po_denuncia_submit', 'po_denuncia_receber' );
add_action( 'wp_ajax_po_denuncia_submit', 'po_denuncia_receber' );
function po_denuncia_receber() {
	check_ajax_referer( 'po_denuncia', 'nonce' );

	/* campo-isca: só bot preenche isso, gente de verdade nunca vê esse campo */
	if ( ! empty( $_POST['site_web'] ) ) {
		wp_send_json_success( array( 'protocolo' => 'OC-' . wp_date( 'Y' ) . '-0000' ) );
	}

	$relato = isset( $_POST['relato'] ) ? sanitize_textarea_field( wp_unslash( $_POST['relato'] ) ) : '';
	$local  = isset( $_POST['local'] ) ? sanitize_text_field( wp_unslash( $_POST['local'] ) ) : '';
	$identidade = ( isset( $_POST['identidade'] ) && 'credito' === $_POST['identidade'] ) ? 'credito' : 'anonimo';
	$nome  = sanitize_text_field( wp_unslash( $_POST['nome'] ?? '' ) );
	$insta = sanitize_text_field( wp_unslash( $_POST['insta'] ?? '' ) );

	if ( '' === $relato && empty( $_FILES['midia']['name'][0] ) ) {
		wp_send_json_error( array( 'mensagem' => 'Escreva (ou fale) o relato, ou envie uma foto/vídeo antes de enviar.' ) );
	}

	$autores = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	$autor_id = $autores ? $autores[0] : 1;

	$titulo = 'Denúncia' . ( $local ? ' · ' . $local : '' ) . ' · ' . wp_date( 'd/m/Y H:i' );
	$post_id = wp_insert_post( array(
		'post_type'    => 'po_denuncia',
		'post_status'  => 'publish',
		'post_title'   => $titulo,
		'post_content' => $relato,
		'post_author'  => $autor_id,
	), true );

	if ( is_wp_error( $post_id ) ) {
		wp_send_json_error( array( 'mensagem' => 'Não deu pra salvar agora, tenta de novo em alguns minutos.' ) );
	}

	update_post_meta( $post_id, 'dc_local', $local );
	update_post_meta( $post_id, 'dc_identidade', $identidade );
	if ( 'credito' === $identidade ) {
		update_post_meta( $post_id, 'dc_nome', $nome );
		update_post_meta( $post_id, 'dc_insta', $insta );
	}

	$total_anexos = 0;
	if ( ! empty( $_FILES['midia']['name'][0] ) ) {
		foreach ( $_FILES['midia']['name'] as $i => $nome_arquivo ) {
			if ( UPLOAD_ERR_OK !== $_FILES['midia']['error'][ $i ] ) continue;
			$anexo_id = po_denuncia_salvar_anexo( $_FILES['midia']['tmp_name'][ $i ], $nome_arquivo, $post_id );
			if ( $anexo_id && 0 === $total_anexos && wp_attachment_is_image( $anexo_id ) ) set_post_thumbnail( $post_id, $anexo_id );
			if ( $anexo_id ) $total_anexos++;
		}
	}
	$protocolo = 'OC-' . wp_date( 'Y' ) . '-' . str_pad( $post_id, 4, '0', STR_PAD_LEFT );
	update_post_meta( $post_id, 'dc_protocolo', $protocolo );

	$para = get_option( 'po_denuncia_email', get_option( 'admin_email' ) );
	if ( $para ) {
		$quem = 'credito' === $identidade ? ( $nome ?: 'Se identificou, sem nome' ) . ( $insta ? " ({$insta})" : '' ) : 'Anônimo';
		$corpo  = "Chegou uma denúncia/pauta pelo site.\n\n";
		$corpo .= "Protocolo: {$protocolo}\n";
		$corpo .= "Onde: " . ( $local ?: '—' ) . "\n";
		$corpo .= "Quem mandou: {$quem}\n";
		$corpo .= "Anexos: {$total_anexos}\n\n";
		$corpo .= "Relato:\n" . ( $relato ?: '(sem texto — ver anexos)' ) . "\n\n";
		$corpo .= "Ver no painel: " . admin_url( 'post.php?post=' . $post_id . '&action=edit' ) . "\n";
		wp_mail( $para, '[Portal ONE News] Nova denúncia recebida · ' . $protocolo, $corpo );
	}

	wp_send_json_success( array( 'protocolo' => $protocolo ) );
}

/* Painel Instagram — atalho no admin pro painel de métricas do Instagram (Portal ONE News) */
add_action( 'admin_menu', 'po_instagram_painel_menu' );
function po_instagram_painel_menu() {
	add_menu_page(
		'Instagram',
		'Instagram',
		'edit_posts',
		'po-instagram-painel',
		'po_instagram_painel_pagina',
		'dashicons-chart-area',
		5
	);
}

function po_instagram_painel_pagina() {
	$link = 'https://claude.ai/artifact/SEyiRS3tf7PtL4GBJisKzv';
	?>
	<div class="wrap" style="max-width:720px">
		<h1>Painel do Instagram</h1>
		<p>Alcance, seguidores, idade e cidade do público, tudo puxado direto da conta do Instagram do Portal ONE News. Abre numa aba separada e atualiza toda vez que você abre.</p>
		<p>
			<a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener" class="button button-primary button-hero">
				Abrir painel do Instagram
			</a>
		</p>
		<p style="color:#666">Dica: pode deixar essa aba favoritada no navegador do celular ou do computador pra abrir rapidinho todo dia.</p>
	</div>
	<?php
}

/* ---------- Placar em tempo real (Atlético-MG, Cruzeiro, América-MG) ----------
   Busca os jogos de hoje numa fonte pública e gratuita (ESPN) e serve pronto
   pro site, já filtrado pelos 3 times. Guarda em cache 20s pra não bater na
   fonte toda hora, mesmo com muita gente vendo ao mesmo tempo. Custo: R$ 0. */

function po_placar_times() {
	return array(
		'7632' => array( 'nome' => 'Atlético-MG', 'escudo' => 'https://a.espncdn.com/i/teamlogos/soccer/500/7632.png', 'categoria' => 'atletico' ),
		'2022' => array( 'nome' => 'Cruzeiro', 'escudo' => 'https://a.espncdn.com/i/teamlogos/soccer/500/2022.png', 'categoria' => 'cruzeiro' ),
		'6154' => array( 'nome' => 'América-MG', 'escudo' => 'https://a.espncdn.com/i/teamlogos/soccer/500/6154.png', 'categoria' => 'america' ),
	);
}

function po_placar_competicoes() {
	return array(
		'bra.1'               => 'Brasileirão Série A',
		'bra.2'                => 'Brasileirão Série B',
		'bra.copa_do_brazil'   => 'Copa do Brasil',
		'conmebol.sudamericana'  => 'Copa Sul-Americana',
		'conmebol.libertadores'  => 'Copa Libertadores',
	);
}

function po_placar_busca_remota( $url ) {
	$r = wp_remote_get( $url, array(
		'timeout'    => 8,
		'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
	) );
	if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 200 ) return null;
	$d = json_decode( wp_remote_retrieve_body( $r ), true );
	return is_array( $d ) ? $d : null;
}

add_action( 'wp_ajax_po_placar_dados', 'po_placar_dados' );
add_action( 'wp_ajax_nopriv_po_placar_dados', 'po_placar_dados' );
function po_placar_dados() {
	$cache = get_transient( 'po_placar_hoje' );
	if ( $cache !== false ) {
		wp_send_json_success( $cache );
	}

	$hoje  = wp_date( 'Ymd' );
	$times = po_placar_times();
	$jogos  = array(); // jogos do Atlético, Cruzeiro e América — card completo, com lances
	$outros = array(); // demais jogos do dia nas mesmas competições — só placar, pra preencher o espaço

	$situacoes_pt = array(
		'Scheduled'         => 'Agendado',
		'In Progress'       => 'Em andamento',
		'Halftime'          => 'Intervalo',
		'Full Time'         => 'Encerrado',
		'Postponed'         => 'Adiado',
		'Canceled'          => 'Cancelado',
		'Suspended'         => 'Suspenso',
		'Abandoned'         => 'Abandonado',
		'Extra Time'        => 'Prorrogação',
		'Penalty Shootout'  => 'Pênaltis',
	);

	foreach ( po_placar_competicoes() as $slug => $nome ) {
		$d = po_placar_busca_remota( 'https://site.api.espn.com/apis/site/v2/sports/soccer/' . $slug . '/scoreboard?dates=' . $hoje );
		if ( ! $d || empty( $d['events'] ) ) continue;

		foreach ( $d['events'] as $ev ) {
			$comp = isset( $ev['competitions'][0] ) ? $ev['competitions'][0] : null;
			if ( ! $comp ) continue;
			$time_acompanhado = null;
			foreach ( $comp['competitors'] as $c ) {
				$tid = (string) $c['team']['id'];
				if ( isset( $times[ $tid ] ) ) { $time_acompanhado = $times[ $tid ]; break; }
			}

			$casa = null; $fora = null;
			foreach ( $comp['competitors'] as $c ) {
				if ( $c['homeAway'] === 'home' ) $casa = $c; else $fora = $c;
			}
			$tipo = $comp['status']['type'];
			$situacao_pt = isset( $situacoes_pt[ $tipo['description'] ] ) ? $situacoes_pt[ $tipo['description'] ] : $tipo['description'];

			if ( $time_acompanhado ) {
				$jogos[] = array(
					'id'          => $comp['id'],
					'competicao'  => $nome,
					'competicao_slug' => $slug,
					'data'        => $ev['date'],
					'casa'        => $casa['team']['shortDisplayName'],
					'fora'        => $fora['team']['shortDisplayName'],
					'placar_casa' => $casa['score'],
					'placar_fora' => $fora['score'],
					'estado'      => $tipo['state'],
					'situacao'    => $situacao_pt,
					'relogio'     => isset( $comp['status']['displayClock'] ) ? $comp['status']['displayClock'] : '',
					'time_nome'      => $time_acompanhado['nome'],
					'time_escudo'    => $time_acompanhado['escudo'],
					'time_categoria' => $time_acompanhado['categoria'],
				);
			} else {
				$outros[] = array(
					'competicao'  => $nome,
					'data'        => $ev['date'],
					'casa'        => $casa['team']['shortDisplayName'],
					'fora'        => $fora['team']['shortDisplayName'],
					'placar_casa' => $casa['score'],
					'placar_fora' => $fora['score'],
					'estado'      => $tipo['state'],
					'situacao'    => $situacao_pt,
					'relogio'     => isset( $comp['status']['displayClock'] ) ? $comp['status']['displayClock'] : '',
				);
			}
		}
	}

	/* ao vivo primeiro, depois agendado, depois encerrado; limita pra não ficar enorme */
	$peso = array( 'in' => 0, 'pre' => 1, 'post' => 2 );
	usort( $outros, function ( $a, $b ) use ( $peso ) {
		return ( $peso[ $a['estado'] ] ?? 3 ) <=> ( $peso[ $b['estado'] ] ?? 3 );
	} );
	$outros = array_slice( $outros, 0, 10 );

	$resultado = array( 'times' => $jogos, 'outros' => $outros );
	set_transient( 'po_placar_hoje', $resultado, 20 );
	wp_send_json_success( $resultado );
}

add_action( 'wp_ajax_po_placar_lances', 'po_placar_lances' );
add_action( 'wp_ajax_nopriv_po_placar_lances', 'po_placar_lances' );
function po_placar_lances() {
	$comp = isset( $_GET['comp'] ) ? sanitize_text_field( wp_unslash( $_GET['comp'] ) ) : '';
	$id   = isset( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : '';
	$competicoes = po_placar_competicoes();
	if ( ! isset( $competicoes[ $comp ] ) || ! preg_match( '/^\d+$/', $id ) ) {
		wp_send_json_success( array() );
	}

	$chave = 'po_placar_lances_' . $comp . '_' . $id;
	$cache = get_transient( $chave );
	if ( $cache !== false ) {
		wp_send_json_success( $cache );
	}

	$d = po_placar_busca_remota( 'https://site.api.espn.com/apis/site/v2/sports/soccer/' . $comp . '/summary?event=' . $id );
	$lances = array();
	if ( $d && ! empty( $d['keyEvents'] ) ) {
		$tipos_pt = array(
			'goal'              => 'Gol',
			'own-goal'          => 'Gol contra',
			'penalty'           => 'Gol de pênalti',
			'missed-penalty'    => 'Pênalti perdido',
			'yellow-card'       => 'Cartão amarelo',
			'red-card'          => 'Cartão vermelho',
			'yellow-red-card'   => 'Segundo amarelo (vermelho)',
			'substitution-in'   => 'Substituição',
			'substitution'      => 'Substituição',
		);
		$eventos = array_slice( $d['keyEvents'], -8 );
		$eventos = array_reverse( $eventos );
		foreach ( $eventos as $ev ) {
			$chave_tipo = isset( $ev['type']['type'] ) ? $ev['type']['type'] : '';
			$tipo_pt    = isset( $tipos_pt[ $chave_tipo ] ) ? $tipos_pt[ $chave_tipo ] : ( isset( $ev['type']['text'] ) ? $ev['type']['text'] : '' );
			$jogador    = ! empty( $ev['participants'][0]['athlete']['displayName'] ) ? $ev['participants'][0]['athlete']['displayName'] : '';
			$time       = isset( $ev['team']['displayName'] ) ? $ev['team']['displayName'] : '';
			$texto      = trim( $jogador . ( $time ? ' (' . $time . ')' : '' ) . ' — ' . $tipo_pt, ' —' );
			$lances[]   = array(
				'minuto' => isset( $ev['clock']['displayValue'] ) ? $ev['clock']['displayValue'] : '',
				'texto'  => $texto,
			);
		}
	}

	set_transient( $chave, $lances, 15 );
	wp_send_json_success( $lances );
}

/* === SEO: ajustes da auditoria claude-seo (23/11/2026) === */

// 1) Canonical único: o tema já imprime o seu em po_meta_canonical().
remove_action( 'wp_head', 'rel_canonical' );

// 3) Título das matérias no Google sem o " – Portal ONE News" (o Google já mostra o nome do site).
add_filter( 'document_title_parts', function ( $partes ) {
	if ( is_singular( 'post' ) ) {
		unset( $partes['site'], $partes['tagline'] );
	}
	return $partes;
} );

// 6) Não listar os usuários (logins) no sitemap.
add_filter( 'wp_sitemaps_add_provider', function ( $provedor, $nome ) {
	return 'users' === $nome ? false : $provedor;
}, 10, 2 );

// 2) Sitemap do Google Notícias: matérias das últimas 48 horas.
add_action( 'template_redirect', function () {
	$caminho = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ), '/' );
	if ( 'news-sitemap.xml' !== $caminho ) {
		return;
	}
	$q = new WP_Query( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 1000,
		'no_found_rows'  => true,
		'date_query'     => array( array( 'after' => '48 hours ago' ) ),
	) );
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
	foreach ( $q->posts as $p ) {
		echo '<url><loc>' . esc_url( get_permalink( $p ) ) . '</loc><news:news><news:publication><news:name>Portal ONE News</news:name><news:language>pt</news:language></news:publication><news:publication_date>' . esc_html( get_post_time( 'c', true, $p ) ) . '</news:publication_date><news:title>' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</news:title></news:news></url>' . "\n";
	}
	echo '</urlset>';
	exit;
}, 0 );

add_filter( 'robots_txt', function ( $txt ) {
	return rtrim( $txt ) . "\nSitemap: " . home_url( '/news-sitemap.xml' ) . "\n";
}, 20 );

// 4) Reserva de espaço das imagens do tema (evita a página "pular") e 5) título principal da home.
add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start( 'po_seo_ajusta_html' );
}, 1 );

function po_seo_ajusta_html( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$html = preg_replace_callback( '/<img\b[^>]*>/i', function ( $m ) {
		$tag = $m[0];
		if ( preg_match( '/\swidth=/i', $tag ) || preg_match( '/\sstyle=/i', $tag ) ) {
			return $tag;
		}
		if ( ! preg_match( '/\ssrc=["\']([^"\']+)["\']/i', $tag, $s ) ) {
			return $tag;
		}
		$src = $s[1];
		$w   = 0;
		$h   = 0;
		if ( preg_match( '#i\.ytimg\.com/vi/[^/]+/hqdefault#', $src ) ) {
			$w = 480;
			$h = 360;
		} else {
			$base = get_template_directory_uri();
			if ( 0 === strpos( $src, $base ) ) {
				$arquivo = get_template_directory() . substr( strtok( $src, '?' ), strlen( $base ) );
				static $cache = array();
				if ( ! array_key_exists( $arquivo, $cache ) ) {
					$cache[ $arquivo ] = is_readable( $arquivo ) ? @getimagesize( $arquivo ) : false;
				}
				if ( $cache[ $arquivo ] ) {
					$w = (int) $cache[ $arquivo ][0];
					$h = (int) $cache[ $arquivo ][1];
				}
			}
		}
		if ( ! $w || ! $h ) {
			return $tag;
		}
		return preg_replace( '/^<img\b/i', '<img style="aspect-ratio:' . $w . '/' . $h . '"', $tag );
	}, $html );

	if ( is_front_page() && false !== strpos( $html, '<div class="sobre">' ) ) {
		$html = preg_replace( '#(<div class="sobre">.*?)<h1>(.*?)</h1>#s', '$1<h2 class="h1">$2</h2>', $html, 1 );
		$h1   = '<h1 style="position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0">Portal ONE News: notícias de Belo Horizonte e região metropolitana</h1>';
		$html = preg_replace( '/(<body\b[^>]*>)/i', '$1' . $h1, $html, 1 );
	}
	return $html;
}
/* === fim SEO === */

/* === Denúncias v2 (Israel, 23/11/2026): até 3 fotos/vídeos por envio, cada arquivo sobe em partes de 4 MB
   (não trava mais em vídeo grande nem em internet fraca), foto reduzida no celular, e aba "Sugestão de pauta".
   O envio antigo (po_denuncia_submit) continua funcionando para quem estiver com a página velha aberta. === */
function po_dc_mimes() {
	return array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
		'heic' => 'image/heic', 'heif' => 'image/heif', 'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'mov' => 'video/quicktime',
		'3gp' => 'video/3gpp', 'webm' => 'video/webm', 'avi' => 'video/x-msvideo', 'mkv' => 'video/x-matroska' );
}
function po_dc_tmp_dir() {
	$up = wp_upload_dir();
	$d  = trailingslashit( $up['basedir'] ) . 'dc-tmp';
	if ( ! is_dir( $d ) ) wp_mkdir_p( $d );
	if ( ! file_exists( $d . '/.htaccess' ) ) {
		@file_put_contents( $d . '/.htaccess', "Require all denied\nDeny from all\n" );
		@file_put_contents( $d . '/index.php', "<?php\n// silencio\n" );
	}
	return $d;
}
function po_dc_limpar( $dir ) {
	foreach ( array_merge( (array) glob( $dir . '/*.part' ), (array) glob( $dir . '/*.json' ) ) as $f ) {
		if ( $f && @filemtime( $f ) < time() - DAY_IN_SECONDS ) @unlink( $f );
	}
}
function po_dc_token( $t ) { $t = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $t ) ); return strlen( $t ) >= 20 && strlen( $t ) <= 40 ? $t : ''; }

add_action( 'wp_ajax_nopriv_po_denuncia_nonce', 'po_dc_nonce' );
add_action( 'wp_ajax_po_denuncia_nonce', 'po_dc_nonce' );
function po_dc_nonce() {
	nocache_headers();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'po_denuncia' ) ) );
}

add_action( 'wp_ajax_nopriv_po_denuncia_parte', 'po_dc_parte' );
add_action( 'wp_ajax_po_denuncia_parte', 'po_dc_parte' );
function po_dc_parte() {
	if ( ! check_ajax_referer( 'po_denuncia', 'nonce', false ) ) wp_send_json_error( array( 'mensagem' => 'nonce' ), 403 );
	$tok   = po_dc_token( $_POST['token'] ?? '' );
	$idx   = isset( $_POST['idx'] ) ? (int) $_POST['idx'] : -1;
	$total = isset( $_POST['total'] ) ? (int) $_POST['total'] : 0;
	$tam   = isset( $_POST['tamanho'] ) ? (int) $_POST['tamanho'] : 0;
	$nome  = sanitize_file_name( wp_unslash( $_POST['nome'] ?? 'arquivo' ) );
	$ext   = strtolower( pathinfo( $nome, PATHINFO_EXTENSION ) );
	if ( ! $tok || $idx < 0 || $total < 1 || $idx >= $total || $total > 300 ) wp_send_json_error( array( 'mensagem' => 'Envio inválido, escolha o arquivo de novo.', 'fatal' => 1 ) );
	if ( ! isset( po_dc_mimes()[ $ext ] ) ) wp_send_json_error( array( 'mensagem' => 'Esse tipo de arquivo não é aceito. Mande foto ou vídeo.', 'fatal' => 1 ) );
	if ( $tam > 1073741824 ) wp_send_json_error( array( 'mensagem' => 'Arquivo muito grande (máximo 1 GB).', 'fatal' => 1 ) );
	if ( empty( $_FILES['parte']['tmp_name'] ) || UPLOAD_ERR_OK !== $_FILES['parte']['error'] ) wp_send_json_error( array( 'mensagem' => 'a parte não chegou' ) );
	$dir = po_dc_tmp_dir();
	if ( 0 === $idx ) po_dc_limpar( $dir );
	$arq  = $dir . '/' . $tok . '.part';
	$info = $dir . '/' . $tok . '.json';
	$st = file_exists( $info ) ? json_decode( (string) file_get_contents( $info ), true ) : null;
	if ( ! is_array( $st ) ) $st = array( 'feitas' => 0 );
	if ( $idx < (int) $st['feitas'] ) wp_send_json_success( array( 'feitas' => (int) $st['feitas'] ) ); // a mesma parte chegou de novo (reenvio): já está gravada
	if ( $idx !== (int) $st['feitas'] ) wp_send_json_error( array( 'mensagem' => 'parte fora de ordem' ) );
	$in  = @fopen( $_FILES['parte']['tmp_name'], 'rb' );
	$out = @fopen( $arq, 0 === $idx ? 'wb' : 'ab' );
	if ( ! $in || ! $out ) wp_send_json_error( array( 'mensagem' => 'não deu pra gravar' ) );
	stream_copy_to_stream( $in, $out );
	fclose( $in ); fclose( $out );
	clearstatcache();
	if ( filesize( $arq ) > 1073741824 ) { @unlink( $arq ); @unlink( $info ); wp_send_json_error( array( 'mensagem' => 'Arquivo muito grande (máximo 1 GB).', 'fatal' => 1 ) ); }
	file_put_contents( $info, wp_json_encode( array( 'feitas' => $idx + 1, 'total' => $total, 'nome' => $nome, 'tam' => $tam ) ) );
	wp_send_json_success( array( 'feitas' => $idx + 1 ) );
}

/* passa o arquivo já montado para a pasta de uploads e cria o anexo (sem carregar o vídeo na memória) */
function po_dc_anexar( $arq, $nome, $post_id ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$nome = sanitize_file_name( $nome );
	$ext  = strtolower( pathinfo( $nome, PATHINFO_EXTENSION ) );
	$mapa = po_dc_mimes();
	if ( ! isset( $mapa[ $ext ] ) ) { @unlink( $arq ); return 0; }
	$mime = $mapa[ $ext ];
	if ( 0 === strpos( $mime, 'image/' ) && ! in_array( $ext, array( 'heic', 'heif' ), true ) && false === @getimagesize( $arq ) ) { @unlink( $arq ); return 0; }
	$up = wp_upload_dir();
	$final = wp_unique_filename( $up['path'], $nome );
	$dest  = trailingslashit( $up['path'] ) . $final;
	if ( ! @rename( $arq, $dest ) ) {
		if ( ! @copy( $arq, $dest ) ) return 0;
		@unlink( $arq );
	}
	@chmod( $dest, 0644 );
	$aid = wp_insert_attachment( array(
		'post_mime_type' => $mime,
		'post_title'     => preg_replace( '/\.[^.]+$/', '', $final ),
		'post_status'    => 'inherit',
	), $dest, $post_id );
	if ( ! $aid || is_wp_error( $aid ) ) return 0;
	wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $dest ) );
	return $aid;
}

add_action( 'wp_ajax_nopriv_po_denuncia_enviar', 'po_dc_enviar' );
add_action( 'wp_ajax_po_denuncia_enviar', 'po_dc_enviar' );
function po_dc_enviar() {
	if ( ! check_ajax_referer( 'po_denuncia', 'nonce', false ) ) wp_send_json_error( array( 'mensagem' => 'nonce' ), 403 );
	/* campo-isca: só bot preenche */
	if ( ! empty( $_POST['site_web'] ) ) wp_send_json_success( array( 'protocolo' => 'OC-' . wp_date( 'Y' ) . '-0000' ) );
	@set_time_limit( 300 );
	$tipo   = ( isset( $_POST['tipo'] ) && 'pauta' === $_POST['tipo'] ) ? 'pauta' : 'denuncia';
	$relato = isset( $_POST['relato'] ) ? sanitize_textarea_field( wp_unslash( $_POST['relato'] ) ) : '';
	$local  = isset( $_POST['local'] ) ? sanitize_text_field( wp_unslash( $_POST['local'] ) ) : '';
	$identidade = ( isset( $_POST['identidade'] ) && 'credito' === $_POST['identidade'] ) ? 'credito' : 'anonimo';
	$nome  = sanitize_text_field( wp_unslash( $_POST['nome'] ?? '' ) );
	$insta = sanitize_text_field( wp_unslash( $_POST['insta'] ?? '' ) );

	$dir = po_dc_tmp_dir();
	$prontos = array();
	foreach ( array_slice( array_unique( array_filter( array_map( 'po_dc_token', (array) ( $_POST['arquivos'] ?? array() ) ) ) ), 0, 5 ) as $t ) {
		$arq = $dir . '/' . $t . '.part'; $info = $dir . '/' . $t . '.json';
		if ( ! file_exists( $arq ) || ! file_exists( $info ) ) continue;
		$st = json_decode( (string) file_get_contents( $info ), true );
		if ( is_array( $st ) && (int) $st['feitas'] === (int) $st['total'] ) $prontos[] = array( $arq, $info, (string) $st['nome'] );
	}
	if ( '' === $relato && ! $prontos ) {
		wp_send_json_error( array( 'mensagem' => 'pauta' === $tipo ? 'Escreva (ou fale) a sua sugestão de pauta antes de enviar.' : 'Escreva (ou fale) o relato, ou envie uma foto/vídeo antes de enviar.' ) );
	}

	$autores  = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	$autor_id = $autores ? $autores[0] : 1;
	$rotulo   = 'pauta' === $tipo ? 'Sugestão de pauta' : 'Denúncia';
	$post_id  = wp_insert_post( array(
		'post_type'    => 'po_denuncia',
		'post_status'  => 'publish',
		'post_title'   => $rotulo . ( $local ? ' · ' . $local : '' ) . ' · ' . wp_date( 'd/m/Y H:i' ),
		'post_content' => $relato,
		'post_author'  => $autor_id,
	), true );
	if ( is_wp_error( $post_id ) ) wp_send_json_error( array( 'mensagem' => 'Não deu pra salvar agora, tenta de novo em alguns minutos.' ) );

	update_post_meta( $post_id, 'dc_tipo', $tipo );
	update_post_meta( $post_id, 'dc_local', $local );
	update_post_meta( $post_id, 'dc_identidade', $identidade );
	if ( 'credito' === $identidade ) {
		update_post_meta( $post_id, 'dc_nome', $nome );
		update_post_meta( $post_id, 'dc_insta', $insta );
	}

	$total_anexos = 0; $capa = false;
	foreach ( $prontos as $p ) {
		$aid = po_dc_anexar( $p[0], $p[2], $post_id );
		@unlink( $p[1] );
		if ( ! $aid ) continue;
		$total_anexos++;
		if ( ! $capa && wp_attachment_is_image( $aid ) ) { set_post_thumbnail( $post_id, $aid ); $capa = true; }
	}
	$protocolo = 'OC-' . wp_date( 'Y' ) . '-' . str_pad( $post_id, 4, '0', STR_PAD_LEFT );
	update_post_meta( $post_id, 'dc_protocolo', $protocolo );

	$para = get_option( 'po_denuncia_email', get_option( 'admin_email' ) );
	if ( $para ) {
		$quem  = 'credito' === $identidade ? ( $nome ?: 'Se identificou, sem nome' ) . ( $insta ? " ({$insta})" : '' ) : 'Anônimo';
		$corpo  = ( 'pauta' === $tipo ? 'Chegou uma SUGESTÃO DE PAUTA pelo site.' : 'Chegou uma DENÚNCIA pelo site.' ) . "\n\n";
		$corpo .= "Protocolo: {$protocolo}\nOnde: " . ( $local ?: '—' ) . "\nQuem mandou: {$quem}\nAnexos: {$total_anexos}\n\n";
		$corpo .= "Relato:\n" . ( $relato ?: '(sem texto — ver anexos)' ) . "\n\n";
		$corpo .= 'Ver no painel: ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' ) . "\n";
		wp_mail( $para, '[Portal ONE News] ' . ( 'pauta' === $tipo ? 'Nova sugestão de pauta' : 'Nova denúncia' ) . ' recebida · ' . $protocolo, $corpo );
	}
	wp_send_json_success( array( 'protocolo' => $protocolo ) );
}
/* quando a página da denúncia muda, limpa o cache do LiteSpeed uma vez, para todo mundo pegar a página nova */
add_action( 'init', function () {
	if ( isset( $_GET['wp_scrape_key'] ) || wp_doing_ajax() || is_admin() ) return; // não roda na checagem do editor de temas nem no painel
	$m = (int) @filemtime( get_template_directory() . '/page-denuncia.php' );
	if ( (int) get_option( 'po_dc_v2_cache' ) === $m ) return;
	update_option( 'po_dc_v2_cache', $m );
	do_action( 'litespeed_purge_all' );
} );
/* === fim Denúncias v2 === */

/* === Denúncia: até 3 fotos e 3 vídeos escolhidos no painel (Israel, 24/11/2026) === */
// lista de ids escolhidos (dc_fotos_pub / dc_videos_pub); sem escolha, usa os que o leitor mandou
function po_denuncia_lista_pub( $id, $k ) {
	$ids = array_values( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $id, 'dc_' . $k . 's_pub', true ) ) ) ) );
	if ( ! metadata_exists( 'post', $id, 'dc_' . $k . 's_pub' ) ) {
		$um = (int) get_post_meta( $id, 'dc_' . $k . '_pub', true );
		if ( $um ) $ids[] = $um;
		foreach ( get_attached_media( '', $id ) as $a ) {
			if ( 0 !== strpos( $a->post_mime_type, 'foto' === $k ? 'image' : 'video' ) || in_array( (int) $a->ID, $ids, true ) ) continue;
			if ( count( $ids ) >= ( 'video' === $k ? 5 : 3 ) ) break;
			$ids[] = (int) $a->ID;
		}
	}
	$tipo = 'foto' === $k ? 'image/' : 'video/'; // só foto na lista de fotos e só vídeo na de vídeos
	return array_slice( array_values( array_filter( $ids, function ( $i ) use ( $tipo ) { return wp_get_attachment_url( $i ) && 0 === strpos( (string) get_post_mime_type( $i ), $tipo ); } ) ), 0, ( 'video' === $k ? 5 : 3 ) );
}
add_action( 'save_post_po_denuncia', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) ) return;
	if ( ! isset( $_POST['dc_midia_nonce'] ) || ! wp_verify_nonce( $_POST['dc_midia_nonce'], 'dc_midia_pub' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	foreach ( array( 'foto', 'video' ) as $k ) {
		if ( ! isset( $_POST[ 'dc_' . $k . 's_pub' ] ) ) continue;
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $_POST[ 'dc_' . $k . 's_pub' ] ) ) ) ) ), 0, ( 'video' === $k ? 5 : 3 ) );
		update_post_meta( $post_id, 'dc_' . $k . 's_pub', implode( ',', $ids ) );
	}
}, 5 );
/* === fim fotos e vídeos === */

/* ---------- comentários com moderação automática e sem avisos (Israel, 30/11/2026) ---------- */
add_filter( 'comments_open', function ( $aberto, $post_id ) { return get_post_type( $post_id ) === 'post' ? true : $aberto; }, 10, 2 );
add_filter( 'pings_open', '__return_false' );
add_action( 'init', function () {
	if ( get_option( 'po_comentarios_v1' ) ) return;
	update_option( 'comment_moderation', 0 );          // comentário normal aparece na hora
	update_option( 'comment_previously_approved', 0 );
	update_option( 'comments_notify', 0 );             // sem e-mail de aviso
	update_option( 'moderation_notify', 0 );
	update_option( 'comment_max_links', 1 );           // com 2+ links, fica segurado
	update_option( 'require_name_email', 1 );
	update_option( 'thread_comments', 1 );
	update_option( 'thread_comments_depth', 2 );
	update_option( 'show_avatars', 1 );
	update_option( 'avatar_default', 'mystery' );
	update_option( 'moderation_keys', implode( "\n", array( 'ladrão', 'ladrao', 'bandido', 'corrupto', 'safado', 'vagabundo', 'vagabunda', 'canalha', 'pilantra', 'estelionatário', 'estuprador', 'assassino', 'traficante', 'pedófilo', 'pedofilo', 'genocida', 'idiota', 'imbecil', 'otário', 'otario', 'burro', 'nojento', 'macaco', 'viado', 'bicha', 'sapatão', 'piranha', 'vadia', 'puta', 'porra', 'caralho', 'merda', 'bosta', 'foder', 'fdp', 'pqp', 'vtnc', 'vsf', 'whatsapp', 'wa.me', 'ganhe dinheiro', 'renda extra', 'cassino' ) ) );
	update_option( 'po_comentarios_v1', 1 );
} );
add_filter( 'preprocess_comment', function ( $c ) {
	if ( is_admin() ) return $c;
	if ( ! empty( $_POST['po_site'] ) ) wp_die( 'Comentário bloqueado.', '', array( 'response' => 403 ) );          // robô de spam
	$t = isset( $_POST['po_t'] ) ? (int) $_POST['po_t'] : 0;
	if ( $t && time() - $t < 4 ) wp_die( 'Comentário enviado rápido demais. Volte e tente de novo.', '', array( 'response' => 403 ) );
	if ( isset( $c['comment_content'] ) && mb_strlen( $c['comment_content'] ) > 1500 ) $c['comment_content'] = mb_substr( $c['comment_content'], 0, 1500 );
	return $c;
} );
add_filter( 'comment_form_default_fields', function ( $f ) { unset( $f['url'], $f['cookies'] ); return $f; } );

/* giro dos banners (3 s cada) */
add_action( 'wp_footer', function () {
	echo '<style>.po-giro>a[hidden]{display:none!important}</style><script>document.querySelectorAll(".po-giro").forEach(function(g){var a=g.children,i=0;if(a.length<2)return;setInterval(function(){a[i].hidden=true;i=(i+1)%a.length;a[i].hidden=false;},+g.dataset.tempo||3000);});</script>';
}, 99 );

/* ===================== YOUTUBE SHORTS: envio automático dos Reels (custo zero, API oficial do YouTube) ===================== */
define( 'PO_YT_RET', 'https://portalonenews.com.br/wp-json/po/v1/youtube-retorno' );
function po_yt_opt( $k ) { $o = get_option( 'po_youtube', array() ); return isset( $o[ $k ] ) ? $o[ $k ] : ''; }
function po_yt_set( $a ) { $o = get_option( 'po_youtube', array() ); update_option( 'po_youtube', array_merge( (array) $o, $a ), false ); }
function po_yt_log( $linha ) { $l = (array) get_option( 'po_youtube_log', array() ); array_unshift( $l, $linha ); update_option( 'po_youtube_log', array_slice( $l, 0, 40 ), false ); }

function po_yt_token() {
	$t = get_transient( 'po_yt_acesso' );
	if ( $t ) return $t;
	$rt = po_yt_opt( 'refresh' );
	if ( ! $rt ) return new WP_Error( 'yt', 'YouTube não conectado' );
	$r = wp_remote_post( 'https://oauth2.googleapis.com/token', array( 'timeout' => 30, 'body' => array( 'client_id' => po_yt_opt( 'cid' ), 'client_secret' => po_yt_opt( 'csec' ), 'refresh_token' => $rt, 'grant_type' => 'refresh_token' ) ) );
	if ( is_wp_error( $r ) ) return $r;
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $j['access_token'] ) ) return new WP_Error( 'yt', 'Falha ao renovar o acesso: ' . ( isset( $j['error'] ) ? $j['error'] : 'sem resposta' ) );
	set_transient( 'po_yt_acesso', $j['access_token'], max( 60, intval( $j['expires_in'] ) - 120 ) );
	return $j['access_token'];
}

add_action( 'admin_menu', function () {
	add_menu_page( 'YouTube Shorts', 'YouTube Shorts', 'manage_options', 'po-youtube', 'po_yt_pagina', 'dashicons-video-alt3', 58 );
} );

function po_yt_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	echo '<div class="wrap"><h1>YouTube Shorts</h1>';
	if ( isset( $_POST['po_yt_acao'] ) && check_admin_referer( 'po_yt' ) ) {
		$acao = sanitize_key( $_POST['po_yt_acao'] );
		if ( 'salvar' === $acao ) {
			$n   = array();
			$cid = isset( $_POST['cid'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['cid'] ) ) ) : '';
			$sec = isset( $_POST['csec'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['csec'] ) ) ) : '';
			if ( $cid ) $n['cid'] = $cid;
			if ( $sec ) $n['csec'] = $sec;
			po_yt_set( $n );
			echo '<div class="notice notice-success"><p>Dados salvos.</p></div>';
		} elseif ( 'conectar' === $acao ) {
			$st = wp_generate_password( 32, false );
			set_transient( 'po_yt_estado_' . $st, get_current_user_id(), 900 );
			$url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query( array(
				'client_id' => po_yt_opt( 'cid' ), 'redirect_uri' => PO_YT_RET, 'response_type' => 'code',
				'scope' => 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly',
				'access_type' => 'offline', 'prompt' => 'consent select_account', 'state' => $st,
			) );
			echo '<p>Abrindo o Google...</p><script>location.href=' . wp_json_encode( $url ) . ';</script></div>';
			return;
		} elseif ( 'desconectar' === $acao ) {
			po_yt_set( array( 'refresh' => '', 'canal' => '' ) );
			delete_transient( 'po_yt_acesso' );
			echo '<div class="notice notice-warning"><p>YouTube desconectado.</p></div>';
		}
	}
	if ( isset( $_GET['yt'] ) ) {
		$m = sanitize_text_field( wp_unslash( $_GET['yt'] ) );
		echo 'ok' === $m ? '<div class="notice notice-success"><p>Canal conectado com sucesso!</p></div>' : '<div class="notice notice-error"><p>Não deu certo: ' . esc_html( $m ) . '</p></div>';
	}
	$tem_id = (bool) po_yt_opt( 'cid' ); $tem_sec = (bool) po_yt_opt( 'csec' ); $canal = po_yt_opt( 'canal' );
	echo '<h2>1. Chaves do Google</h2><form method="post">';
	wp_nonce_field( 'po_yt' );
	echo '<input type="hidden" name="po_yt_acao" value="salvar"><table class="form-table">';
	echo '<tr><th>ID do cliente</th><td><input type="text" name="cid" class="large-text" placeholder="' . ( $tem_id ? 'Já salvo (cole de novo só se for trocar)' : 'Cole aqui o ID do cliente' ) . '"></td></tr>';
	echo '<tr><th>Chave secreta do cliente</th><td><input type="password" name="csec" class="large-text" autocomplete="off" placeholder="' . ( $tem_sec ? 'Já salva (cole de novo só se for trocar)' : 'Cole aqui a chave secreta' ) . '"></td></tr>';
	echo '</table><p><button class="button button-primary">Salvar</button></p></form>';
	echo '<h2>2. Canal do YouTube</h2>';
	if ( $canal ) {
		echo '<p>Conectado ao canal: <strong>' . esc_html( $canal ) . '</strong></p>';
		echo '<form method="post">'; wp_nonce_field( 'po_yt' ); echo '<input type="hidden" name="po_yt_acao" value="desconectar"><button class="button">Desconectar</button></form>';
	} elseif ( $tem_id && $tem_sec ) {
		echo '<form method="post">'; wp_nonce_field( 'po_yt' ); echo '<input type="hidden" name="po_yt_acao" value="conectar"><button class="button button-primary button-hero">Conectar YouTube</button></form>';
	} else {
		echo '<p>Salve primeiro as duas chaves acima.</p>';
	}
	$log = (array) get_option( 'po_youtube_log', array() );
	if ( $log ) {
		echo '<h2>Últimos envios</h2><ul>';
		foreach ( $log as $l ) echo '<li>' . esc_html( $l ) . '</li>';
		echo '</ul>';
	}
	echo '</div>';
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'po/v1', '/youtube-retorno', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => 'po_yt_retorno' ) );
	register_rest_route( 'po/v1', '/youtube-enviar', array( 'methods' => 'POST', 'callback' => 'po_yt_enviar',
		'permission_callback' => function ( $req ) { return current_user_can( 'manage_options' ) || hash_equals( po_denuncia_chave(), (string) $req->get_param( 'chave' ) ); } ) );
	register_rest_route( 'po/v1', '/youtube-status', array( 'methods' => 'GET', 'callback' => function () {
		return array( 'conectado' => (bool) po_yt_opt( 'refresh' ), 'canal' => po_yt_opt( 'canal' ), 'log' => array_slice( (array) get_option( 'po_youtube_log', array() ), 0, 10 ) );
	}, 'permission_callback' => function ( $req ) { return hash_equals( po_denuncia_chave(), (string) $req->get_param( 'chave' ) ); } ) );
} );

function po_yt_retorno( $req ) {
	$volta = admin_url( 'admin.php?page=po-youtube' );
	$st    = (string) $req->get_param( 'state' );
	if ( ! $st || ! get_transient( 'po_yt_estado_' . $st ) ) { wp_redirect( add_query_arg( 'yt', rawurlencode( 'pedido expirado, tente de novo' ), $volta ) ); exit; }
	delete_transient( 'po_yt_estado_' . $st );
	if ( $req->get_param( 'error' ) ) { wp_redirect( add_query_arg( 'yt', rawurlencode( 'autorização cancelada' ), $volta ) ); exit; }
	$r = wp_remote_post( 'https://oauth2.googleapis.com/token', array( 'timeout' => 30, 'body' => array(
		'code' => (string) $req->get_param( 'code' ), 'client_id' => po_yt_opt( 'cid' ), 'client_secret' => po_yt_opt( 'csec' ),
		'redirect_uri' => PO_YT_RET, 'grant_type' => 'authorization_code' ) ) );
	$j = is_wp_error( $r ) ? array() : json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $j['refresh_token'] ) ) { wp_redirect( add_query_arg( 'yt', rawurlencode( 'o Google não liberou o acesso (' . ( isset( $j['error'] ) ? $j['error'] : 'sem resposta' ) . ')' ), $volta ) ); exit; }
	set_transient( 'po_yt_acesso', $j['access_token'], max( 60, intval( $j['expires_in'] ) - 120 ) );
	$canal = 'conectado';
	$c = wp_remote_get( 'https://www.googleapis.com/youtube/v3/channels?part=snippet&mine=true', array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . $j['access_token'] ) ) );
	if ( ! is_wp_error( $c ) ) { $cj = json_decode( wp_remote_retrieve_body( $c ), true ); if ( ! empty( $cj['items'][0]['snippet']['title'] ) ) $canal = $cj['items'][0]['snippet']['title']; }
	po_yt_set( array( 'refresh' => $j['refresh_token'], 'canal' => $canal ) );
	wp_redirect( add_query_arg( 'yt', 'ok', $volta ) );
	exit;
}

function po_yt_enviar( $req ) {
	@set_time_limit( 900 );
	$url = esc_url_raw( (string) $req->get_param( 'url' ) );
	$tit = trim( wp_strip_all_tags( (string) $req->get_param( 'titulo' ) ) );
	$des = trim( wp_strip_all_tags( (string) $req->get_param( 'descricao' ) ) );
	$pri = in_array( $req->get_param( 'privacidade' ), array( 'public', 'unlisted', 'private' ), true ) ? $req->get_param( 'privacidade' ) : 'public';
	if ( ! $url || ! $tit ) return new WP_Error( 'yt', 'Faltou url ou titulo', array( 'status' => 400 ) );
	$feitos = (array) get_option( 'po_youtube_feitos', array() );
	$h = md5( $url );
	if ( isset( $feitos[ $h ] ) && ! $req->get_param( 'forcar' ) ) return array( 'ok' => true, 'repetido' => true, 'id' => $feitos[ $h ] );
	$tit = str_replace( array( '<', '>' ), '', $tit );
	if ( false === stripos( $tit, '#shorts' ) ) $tit = mb_substr( $tit, 0, 91 ) . ' #Shorts';
	$tit = mb_substr( $tit, 0, 100 );
	$des = mb_substr( str_replace( array( '<', '>' ), '', $des ), 0, 4900 );
	$tok = po_yt_token();
	if ( is_wp_error( $tok ) ) return $tok;
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$url = preg_replace( '#^https://cdn\.jsdelivr\.net/gh/([^/]+/[^@/]+)@([^/]+)/#', 'https://raw.githubusercontent.com/$1/$2/', $url ); /* jsDelivr recusa arquivo > 20 MB (Forbidden) */
	$arq = download_url( $url, 300 );
	if ( is_wp_error( $arq ) ) return $arq;
	$tam = filesize( $arq );
	$meta = array(
		'snippet' => array( 'title' => $tit, 'description' => $des, 'categoryId' => '25', 'defaultLanguage' => 'pt-BR', 'defaultAudioLanguage' => 'pt-BR', 'tags' => array( 'Portal ONE News', 'notícias', 'Santa Luzia', 'Minas Gerais' ) ),
		'status'  => array( 'privacyStatus' => $pri, 'selfDeclaredMadeForKids' => false ),
	);
	$ini = wp_remote_post( 'https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', array(
		'timeout' => 60,
		'headers' => array( 'Authorization' => 'Bearer ' . $tok, 'Content-Type' => 'application/json; charset=UTF-8', 'X-Upload-Content-Length' => $tam, 'X-Upload-Content-Type' => 'video/mp4' ),
		'body'    => wp_json_encode( $meta ),
	) );
	$loc = is_wp_error( $ini ) ? '' : wp_remote_retrieve_header( $ini, 'location' );
	if ( ! $loc && ! is_wp_error( $ini ) && preg_match( '/quotaExceeded|uploadLimitExceeded|exceeded the number of videos/', wp_remote_retrieve_body( $ini ) ) ) { @unlink( $arq ); return new WP_Error( 'yt_quota', 'Limite diário do YouTube atingido (tenta de novo mais tarde)', array( 'status' => 429 ) ); }
	if ( ! $loc ) { @unlink( $arq ); $e = is_wp_error( $ini ) ? $ini->get_error_message() : wp_remote_retrieve_body( $ini ); po_yt_log( current_time( 'd/m H:i' ) . ' ERRO ao iniciar: ' . mb_substr( $e, 0, 200 ) ); return new WP_Error( 'yt', 'Falha ao iniciar envio', array( 'status' => 500, 'detalhe' => $e ) ); }
	$up = wp_remote_request( $loc, array( 'method' => 'PUT', 'timeout' => 600, 'headers' => array( 'Authorization' => 'Bearer ' . $tok, 'Content-Type' => 'video/mp4', 'Content-Length' => $tam ), 'body' => file_get_contents( $arq ) ) );
	@unlink( $arq );
	$j = is_wp_error( $up ) ? array() : json_decode( wp_remote_retrieve_body( $up ), true );
	if ( empty( $j['id'] ) ) { $e = is_wp_error( $up ) ? $up->get_error_message() : wp_remote_retrieve_body( $up ); po_yt_log( current_time( 'd/m H:i' ) . ' ERRO no envio: ' . mb_substr( $e, 0, 200 ) ); return new WP_Error( 'yt', 'Falha no envio', array( 'status' => 500, 'detalhe' => $e ) ); }
	$feitos[ $h ] = $j['id'];
	update_option( 'po_youtube_feitos', array_slice( $feitos, -300, null, true ), false );
	$vis = isset( $j['status']['privacyStatus'] ) ? $j['status']['privacyStatus'] : $pri;
	po_yt_log( current_time( 'd/m H:i' ) . ' ' . $tit . ' | youtu.be/' . $j['id'] . ' | ' . $vis );
	return array( 'ok' => true, 'id' => $j['id'], 'link' => 'https://youtube.com/shorts/' . $j['id'], 'privacidade' => $vis );
}

/* ===== YouTube Shorts: fila para postar aos poucos (1 vídeo por hora, pelo próprio site) ===== */
add_filter( 'cron_schedules', function ( $s ) { $s['po_yt_hora'] = array( 'interval' => 3600, 'display' => 'A cada hora (YouTube)' ); return $s; } );
add_action( 'init', function () { if ( ! wp_next_scheduled( 'po_yt_fila_tick' ) ) wp_schedule_event( time() + 120, 'po_yt_hora', 'po_yt_fila_tick' ); } );
add_action( 'po_yt_fila_tick', 'po_yt_fila_rodar' );
function po_yt_fila_rodar() {
	$f = (array) get_option( 'po_youtube_fila', array() );
	if ( ! $f ) return;
	$item = array_shift( $f );
	update_option( 'po_youtube_fila', $f, false );
	$req = new WP_REST_Request( 'POST', '/po/v1/youtube-enviar' );
	foreach ( (array) $item as $k => $v ) $req->set_param( $k, $v );
	$r = po_yt_enviar( $req );
	if ( is_wp_error( $r ) && 'yt_quota' === $r->get_error_code() ) {
		array_unshift( $f, $item ); update_option( 'po_youtube_fila', $f, false );
	} elseif ( is_wp_error( $r ) ) {
		po_yt_log( current_time( 'd/m H:i' ) . ' ERRO (fila): ' . $r->get_error_message() . ' | ' . ( isset( $item['titulo'] ) ? $item['titulo'] : '' ) );
	}
}
add_action( 'rest_api_init', function () {
	register_rest_route( 'po/v1', '/youtube-fila', array( 'methods' => 'POST', 'callback' => function ( $req ) {
		$itens = $req->get_param( 'itens' );
		if ( ! is_array( $itens ) ) return new WP_Error( 'yt', 'Mande itens', array( 'status' => 400 ) );
		$f = (array) get_option( 'po_youtube_fila', array() );
		$frente = array();
		foreach ( $itens as $i ) {
			if ( empty( $i['url'] ) || empty( $i['titulo'] ) ) continue;
			$frente[] = array( 'url' => esc_url_raw( $i['url'] ), 'titulo' => sanitize_text_field( $i['titulo'] ), 'descricao' => sanitize_textarea_field( isset( $i['descricao'] ) ? $i['descricao'] : '' ) );
		}
		$f = $req->get_param( 'frente' ) ? array_merge( $frente, $f ) : array_merge( $f, $frente );
		update_option( 'po_youtube_fila', $f, false );
		return array( 'ok' => true, 'na_fila' => count( $f ), 'proximo' => wp_next_scheduled( 'po_yt_fila_tick' ) );
	}, 'permission_callback' => function ( $req ) { return current_user_can( 'manage_options' ) || hash_equals( po_denuncia_chave(), (string) $req->get_param( 'chave' ) ); } ) );
} );

/* ===== TikTok: arquivo de verificação do site (exigido pelo TikTok for Developers) ===== */
add_action( 'init', function () {
	$u = strtok( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', '?' );
	$arq = array( '/tiktok2eZMkCtzfrnnZb4Bv2WDXDd7iEQUVUqu.txt' => 'tiktok-developers-site-verification=2eZMkCtzfrnnZb4Bv2WDXDd7iEQUVUqu' );
	if ( isset( $arq[ $u ] ) ) { header( 'Content-Type: text/plain; charset=utf-8' ); echo $arq[ $u ]; exit; }
}, 0 );

/* ===================== TIKTOK: envio automático dos Reels (API oficial de publicação, custo zero) ===================== */
define( 'PO_TT_RET', 'https://portalonenews.com.br/wp-json/po/v1/tiktok-retorno' );
function po_tt_opt( $k ) { $o = get_option( 'po_tiktok', array() ); return isset( $o[ $k ] ) ? $o[ $k ] : ''; }
function po_tt_set( $a ) { $o = get_option( 'po_tiktok', array() ); update_option( 'po_tiktok', array_merge( (array) $o, $a ), false ); }
function po_tt_log( $l ) { $x = (array) get_option( 'po_tiktok_log', array() ); array_unshift( $x, $l ); update_option( 'po_tiktok_log', array_slice( $x, 0, 40 ), false ); }

function po_tt_token() {
	if ( po_tt_opt( 'access' ) && intval( po_tt_opt( 'exp' ) ) > time() + 120 ) return po_tt_opt( 'access' );
	if ( ! po_tt_opt( 'refresh' ) ) return new WP_Error( 'tt', 'TikTok não conectado' );
	$r = wp_remote_post( 'https://open.tiktokapis.com/v2/oauth/token/', array( 'timeout' => 30, 'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ), 'body' => array(
		'client_key' => po_tt_opt( 'ckey' ), 'client_secret' => po_tt_opt( 'csec' ), 'grant_type' => 'refresh_token', 'refresh_token' => po_tt_opt( 'refresh' ) ) ) );
	$j = is_wp_error( $r ) ? array() : json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $j['access_token'] ) ) return new WP_Error( 'tt', 'Falha ao renovar o acesso do TikTok: ' . ( isset( $j['error_description'] ) ? $j['error_description'] : ( isset( $j['error'] ) ? $j['error'] : 'sem resposta' ) ) );
	po_tt_set( array( 'access' => $j['access_token'], 'exp' => time() + intval( $j['expires_in'] ), 'refresh' => ! empty( $j['refresh_token'] ) ? $j['refresh_token'] : po_tt_opt( 'refresh' ) ) );
	return $j['access_token'];
}
function po_tt_api( $url, $body, $tok ) {
	$r = wp_remote_post( $url, array( 'timeout' => 60, 'headers' => array( 'Authorization' => 'Bearer ' . $tok, 'Content-Type' => 'application/json; charset=UTF-8' ), 'body' => wp_json_encode( $body ) ) );
	return is_wp_error( $r ) ? array( 'error' => array( 'code' => 'http', 'message' => $r->get_error_message() ) ) : json_decode( wp_remote_retrieve_body( $r ), true );
}

add_action( 'admin_menu', function () {
	add_menu_page( 'TikTok', 'TikTok', 'manage_options', 'po-tiktok', 'po_tt_pagina', 'dashicons-format-video', 59 );
} );

function po_tt_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	echo '<div class="wrap"><h1>TikTok</h1>';
	if ( isset( $_POST['po_tt_acao'] ) && check_admin_referer( 'po_tt' ) ) {
		$acao = sanitize_key( $_POST['po_tt_acao'] );
		if ( 'salvar' === $acao ) {
			$n = array();
			foreach ( array( 'ckey', 'csec' ) as $k ) { $v = isset( $_POST[ $k ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) ) : ''; if ( $v ) $n[ $k ] = $v; }
			po_tt_set( $n );
			echo '<div class="notice notice-success"><p>Dados salvos.</p></div>';
		} elseif ( 'conectar' === $acao ) {
			$st = wp_generate_password( 32, false );
			set_transient( 'po_tt_estado_' . $st, get_current_user_id(), 900 );
			$url = 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query( array( 'client_key' => po_tt_opt( 'ckey' ), 'scope' => 'user.info.basic,video.publish,video.upload', 'response_type' => 'code', 'redirect_uri' => PO_TT_RET, 'state' => $st ) );
			echo '<p>Abrindo o TikTok...</p><script>location.href=' . wp_json_encode( $url ) . ';</script></div>';
			return;
		} elseif ( 'desconectar' === $acao ) {
			po_tt_set( array( 'refresh' => '', 'access' => '', 'exp' => 0, 'conta' => '' ) );
			echo '<div class="notice notice-warning"><p>TikTok desconectado.</p></div>';
		}
	}
	if ( isset( $_GET['tt'] ) ) {
		$m = sanitize_text_field( wp_unslash( $_GET['tt'] ) );
		echo 'ok' === $m ? '<div class="notice notice-success"><p>Conta do TikTok conectada com sucesso!</p></div>' : '<div class="notice notice-error"><p>Não deu certo: ' . esc_html( $m ) . '</p></div>';
	}
	$tk = (bool) po_tt_opt( 'ckey' ); $ts = (bool) po_tt_opt( 'csec' ); $conta = po_tt_opt( 'conta' );
	echo '<h2>1. Chaves do TikTok</h2><form method="post">'; wp_nonce_field( 'po_tt' );
	echo '<input type="hidden" name="po_tt_acao" value="salvar"><table class="form-table">';
	echo '<tr><th>Chave do cliente</th><td><input type="text" name="ckey" class="large-text" placeholder="' . ( $tk ? 'Já salva (cole de novo só se for trocar)' : 'Cole aqui a chave do cliente' ) . '"></td></tr>';
	echo '<tr><th>Segredo do cliente</th><td><input type="password" name="csec" class="large-text" autocomplete="off" placeholder="' . ( $ts ? 'Já salvo (cole de novo só se for trocar)' : 'Cole aqui o segredo do cliente' ) . '"></td></tr>';
	echo '</table><p><button class="button button-primary">Salvar</button></p></form><h2>2. Conta do TikTok</h2>';
	if ( $conta ) {
		echo '<p>Conectado à conta: <strong>' . esc_html( $conta ) . '</strong></p><form method="post">'; wp_nonce_field( 'po_tt' ); echo '<input type="hidden" name="po_tt_acao" value="desconectar"><button class="button">Desconectar</button></form>';
	} elseif ( $tk && $ts ) {
		echo '<form method="post">'; wp_nonce_field( 'po_tt' ); echo '<input type="hidden" name="po_tt_acao" value="conectar"><button class="button button-primary button-hero">Conectar TikTok</button></form>';
	} else {
		echo '<p>Salve primeiro as duas chaves acima.</p>';
	}
	if ( $conta ) po_tt_painel_publicar();
	$log = (array) get_option( 'po_tiktok_log', array() );
	if ( $log ) { echo '<h2>Últimos envios</h2><ul>'; foreach ( $log as $l ) echo '<li>' . esc_html( $l ) . '</li>'; echo '</ul>'; }
	echo '</div>';
}

add_action( 'rest_api_init', function () {
	$perm = function ( $req ) { return current_user_can( 'manage_options' ) || hash_equals( po_denuncia_chave(), (string) $req->get_param( 'chave' ) ); };
	register_rest_route( 'po/v1', '/tiktok-retorno', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => 'po_tt_retorno' ) );
	register_rest_route( 'po/v1', '/tiktok-enviar', array( 'methods' => 'POST', 'permission_callback' => $perm, 'callback' => 'po_tt_enviar' ) );
	register_rest_route( 'po/v1', '/tiktok-status', array( 'methods' => 'GET', 'permission_callback' => $perm, 'callback' => function () {
		return array( 'conectado' => (bool) po_tt_opt( 'refresh' ), 'conta' => po_tt_opt( 'conta' ), 'fila' => count( (array) get_option( 'po_tiktok_fila', array() ) ), 'log' => array_slice( (array) get_option( 'po_tiktok_log', array() ), 0, 10 ) );
	} ) );
	register_rest_route( 'po/v1', '/tiktok-fila', array( 'methods' => 'POST', 'permission_callback' => $perm, 'callback' => function ( $req ) {
		$itens = $req->get_param( 'itens' );
		if ( ! is_array( $itens ) ) return new WP_Error( 'tt', 'Mande itens', array( 'status' => 400 ) );
		$f = (array) get_option( 'po_tiktok_fila', array() );
		$frente = array();
		foreach ( $itens as $i ) { if ( empty( $i['legenda'] ) && ! empty( $i['titulo'] ) ) $i['legenda'] = $i['titulo']; if ( ! empty( $i['url'] ) && ! empty( $i['legenda'] ) ) $frente[] = array( 'url' => esc_url_raw( $i['url'] ), 'legenda' => sanitize_textarea_field( $i['legenda'] ) ); }
		$f = $req->get_param( 'frente' ) ? array_merge( $frente, $f ) : array_merge( $f, $frente );
		update_option( 'po_tiktok_fila', $f, false );
		return array( 'ok' => true, 'na_fila' => count( $f ) );
	} ) );
} );

function po_tt_retorno( $req ) {
	$volta = admin_url( 'admin.php?page=po-tiktok' );
	$st = (string) $req->get_param( 'state' );
	if ( ! $st || ! get_transient( 'po_tt_estado_' . $st ) ) { wp_redirect( add_query_arg( 'tt', rawurlencode( 'pedido expirado, tente de novo' ), $volta ) ); exit; }
	delete_transient( 'po_tt_estado_' . $st );
	if ( $req->get_param( 'error' ) ) { wp_redirect( add_query_arg( 'tt', rawurlencode( 'autorização cancelada' ), $volta ) ); exit; }
	$r = wp_remote_post( 'https://open.tiktokapis.com/v2/oauth/token/', array( 'timeout' => 30, 'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ), 'body' => array(
		'client_key' => po_tt_opt( 'ckey' ), 'client_secret' => po_tt_opt( 'csec' ), 'code' => (string) $req->get_param( 'code' ), 'grant_type' => 'authorization_code', 'redirect_uri' => PO_TT_RET ) ) );
	$j = is_wp_error( $r ) ? array() : json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $j['access_token'] ) ) { wp_redirect( add_query_arg( 'tt', rawurlencode( 'o TikTok não liberou o acesso (' . ( isset( $j['error_description'] ) ? $j['error_description'] : ( isset( $j['error'] ) ? $j['error'] : 'sem resposta' ) ) . ')' ), $volta ) ); exit; }
	$conta = 'conectada';
	$u = wp_remote_get( 'https://open.tiktokapis.com/v2/user/info/?fields=display_name', array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . $j['access_token'] ) ) );
	if ( ! is_wp_error( $u ) ) { $uj = json_decode( wp_remote_retrieve_body( $u ), true ); if ( ! empty( $uj['data']['user']['display_name'] ) ) $conta = $uj['data']['user']['display_name']; }
	po_tt_set( array( 'access' => $j['access_token'], 'exp' => time() + intval( $j['expires_in'] ), 'refresh' => $j['refresh_token'], 'conta' => $conta ) );
	wp_redirect( add_query_arg( 'tt', 'ok', $volta ) );
	exit;
}

function po_tt_enviar( $req ) {
	@set_time_limit( 900 );
	$url = esc_url_raw( (string) $req->get_param( 'url' ) );
	$leg = trim( wp_strip_all_tags( (string) $req->get_param( 'legenda' ) ) );
	if ( ! $url || ! $leg ) return new WP_Error( 'tt', 'Faltou url ou legenda', array( 'status' => 400 ) );
	$feitos = (array) get_option( 'po_tiktok_feitos', array() );
	$h = md5( $url );
	if ( isset( $feitos[ $h ] ) && ! $req->get_param( 'forcar' ) ) return array( 'ok' => true, 'repetido' => true, 'id' => $feitos[ $h ] );
	$tok = po_tt_token();
	if ( is_wp_error( $tok ) ) return $tok;
	$ci = po_tt_api( 'https://open.tiktokapis.com/v2/post/publish/creator_info/query/', new stdClass(), $tok );
	$ops = isset( $ci['data']['privacy_level_options'] ) ? (array) $ci['data']['privacy_level_options'] : array();
	if ( ! $ops ) { $e = isset( $ci['error']['message'] ) ? $ci['error']['message'] : 'sem resposta'; po_tt_log( current_time( 'd/m H:i' ) . ' ERRO (conta): ' . $e ); return new WP_Error( 'tt', 'TikTok recusou: ' . $e, array( 'status' => 500 ) ); }
	$escolha = (string) $req->get_param( 'privacidade' );
	$priv = ( $escolha && in_array( $escolha, $ops, true ) ) ? $escolha : ( in_array( 'PUBLIC_TO_EVERYONE', $ops, true ) ? 'PUBLIC_TO_EVERYONE' : $ops[0] );
	$sem_coment = (bool) $req->get_param( 'sem_comentario' ); $sem_duet = (bool) $req->get_param( 'sem_duet' ); $sem_stitch = (bool) $req->get_param( 'sem_stitch' );
	$marca = (bool) $req->get_param( 'conteudo_marca' ); $propria = (bool) $req->get_param( 'marca_propria' );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$url = preg_replace( '#^https://cdn\.jsdelivr\.net/gh/([^/]+/[^@/]+)@([^/]+)/#', 'https://raw.githubusercontent.com/$1/$2/', $url ); /* jsDelivr recusa arquivo > 20 MB (Forbidden) */
	$arq = download_url( $url, 300 );
	if ( is_wp_error( $arq ) ) return $arq;
	$tam = filesize( $arq );
	$max = 64 * 1024 * 1024;
	if ( $tam <= $max ) { $chunk = $tam; $n = 1; } else { $chunk = 10 * 1024 * 1024; $n = (int) floor( $tam / $chunk ); }
	$leg = mb_substr( $leg, 0, 2150 );
	$ini = po_tt_api( 'https://open.tiktokapis.com/v2/post/publish/video/init/', array(
		'post_info'   => array( 'title' => $leg, 'privacy_level' => $priv, 'disable_comment' => $sem_coment, 'disable_duet' => $sem_duet, 'disable_stitch' => $sem_stitch, 'brand_content_toggle' => $marca, 'brand_organic_toggle' => $propria ),
		'source_info' => array( 'source' => 'FILE_UPLOAD', 'video_size' => $tam, 'chunk_size' => $chunk, 'total_chunk_count' => $n ),
	), $tok );
	if ( empty( $ini['data']['upload_url'] ) && isset( $ini['error']['code'] ) && 'unaudited_client_can_only_post_to_private_accounts' === $ini['error']['code'] ) {
		/* app ainda sem aprovação do TikTok: manda como rascunho para a caixa de entrada do app (publica com 1 toque no celular) */
		$ini = po_tt_api( 'https://open.tiktokapis.com/v2/post/publish/inbox/video/init/', array( 'source_info' => array( 'source' => 'FILE_UPLOAD', 'video_size' => $tam, 'chunk_size' => $chunk, 'total_chunk_count' => $n ) ), $tok );
		$priv = 'RASCUNHO';
	}
	if ( empty( $ini['data']['upload_url'] ) ) { @unlink( $arq ); $e = ( isset( $ini['error']['code'] ) ? $ini['error']['code'] . ': ' : '' ) . ( isset( $ini['error']['message'] ) ? $ini['error']['message'] : 'sem resposta' ); po_tt_log( current_time( 'd/m H:i' ) . ' ERRO ao iniciar: ' . $e ); return new WP_Error( 'tt', 'Falha ao iniciar: ' . $e, array( 'status' => 500 ) ); }
	$up = $ini['data']['upload_url']; $pid = $ini['data']['publish_id'];
	$fh = fopen( $arq, 'rb' );
	for ( $i = 0; $i < $n; $i++ ) {
		$ini_b = $i * $chunk;
		$fim_b = ( $i === $n - 1 ) ? $tam - 1 : $ini_b + $chunk - 1;
		fseek( $fh, $ini_b );
		$dados = fread( $fh, $fim_b - $ini_b + 1 );
		$r = wp_remote_request( $up, array( 'method' => 'PUT', 'timeout' => 600, 'headers' => array( 'Content-Type' => 'video/mp4', 'Content-Length' => strlen( $dados ), 'Content-Range' => 'bytes ' . $ini_b . '-' . $fim_b . '/' . $tam ), 'body' => $dados ) );
		$c = is_wp_error( $r ) ? 0 : wp_remote_retrieve_response_code( $r );
		if ( $c < 200 || $c >= 300 ) { fclose( $fh ); @unlink( $arq ); po_tt_log( current_time( 'd/m H:i' ) . ' ERRO no envio (parte ' . ( $i + 1 ) . ', código ' . $c . ')' ); return new WP_Error( 'tt', 'Falha no envio do vídeo', array( 'status' => 500 ) ); }
	}
	fclose( $fh ); @unlink( $arq );
	$feitos[ $h ] = $pid;
	update_option( 'po_tiktok_feitos', array_slice( $feitos, -300, null, true ), false );
	$tit = strtok( $leg, "\n" );
	po_tt_log( current_time( 'd/m H:i' ) . ' ' . mb_substr( $tit, 0, 90 ) . ' | ' . ( 'RASCUNHO' === $priv ? 'rascunho no app do TikTok (falta aprovação do TikTok)' : ( 'SELF_ONLY' === $priv ? 'privado (app ainda sem aprovação do TikTok)' : 'público' ) ) );
	return array( 'ok' => true, 'publish_id' => $pid, 'privacidade' => $priv );
}

/* fila do TikTok: 1 vídeo por hora */
add_action( 'init', function () { if ( ! wp_next_scheduled( 'po_tt_fila_tick' ) ) wp_schedule_event( time() + 300, 'po_yt_hora', 'po_tt_fila_tick' ); } );
add_action( 'po_tt_fila_tick', function () {
	if ( ! po_tt_opt( 'refresh' ) ) return;
	$f = (array) get_option( 'po_tiktok_fila', array() );
	if ( ! $f ) return;
	$item = array_shift( $f );
	update_option( 'po_tiktok_fila', $f, false );
	$req = new WP_REST_Request( 'POST', '/po/v1/tiktok-enviar' );
	foreach ( (array) $item as $k => $v ) $req->set_param( $k, $v );
	$r = po_tt_enviar( $req );
	if ( is_wp_error( $r ) ) {
		if ( false !== strpos( $r->get_error_message(), 'too_many_pending' ) ) {
			/* limite do TikTok: no máximo 5 rascunhos esperando publicação; volta pra fila e tenta na próxima hora */
			array_unshift( $f, $item ); update_option( 'po_tiktok_fila', $f, false );
			po_tt_log( current_time( 'd/m H:i' ) . ' AGUARDANDO: já há 5 rascunhos no app do TikTok esperando publicação' );
		} else {
			po_tt_log( current_time( 'd/m H:i' ) . ' ERRO (fila): ' . $r->get_error_message() );
		}
	}
} );


/* Painel: o editor revisa cada vídeo da fila e publica (privacidade, interações, aviso de conteúdo de marca e consentimento) */
function po_tt_painel_publicar() {
	$f = (array) get_option( 'po_tiktok_fila', array() );
	if ( isset( $_POST['po_tt_pub'] ) && check_admin_referer( 'po_tt_pub' ) ) {
		$k = intval( $_POST['po_tt_pub'] );
		if ( isset( $f[ $k ] ) ) {
			$req = new WP_REST_Request( 'POST', '/po/v1/tiktok-enviar' );
			$req->set_param( 'url', $f[ $k ]['url'] );
			$req->set_param( 'legenda', isset( $_POST['legenda'] ) ? sanitize_textarea_field( wp_unslash( $_POST['legenda'] ) ) : $f[ $k ]['legenda'] );
			$req->set_param( 'privacidade', isset( $_POST['privacidade'] ) ? sanitize_text_field( wp_unslash( $_POST['privacidade'] ) ) : '' );
			$req->set_param( 'sem_comentario', empty( $_POST['comentario'] ) );
			$req->set_param( 'sem_duet', empty( $_POST['duet'] ) );
			$req->set_param( 'sem_stitch', empty( $_POST['stitch'] ) );
			$req->set_param( 'conteudo_marca', ! empty( $_POST['marca_terceiro'] ) );
			$req->set_param( 'marca_propria', ! empty( $_POST['marca_propria'] ) );
			$r = po_tt_enviar( $req );
			if ( is_wp_error( $r ) ) {
				echo '<div class="notice notice-error"><p>Não foi possível publicar: ' . esc_html( $r->get_error_message() ) . '</p></div>';
			} else {
				array_splice( $f, $k, 1 ); update_option( 'po_tiktok_fila', $f, false );
				echo '<div class="notice notice-success"><p>Enviado ao TikTok (' . esc_html( isset( $r['privacidade'] ) ? $r['privacidade'] : '' ) . '). Pode levar alguns minutos para o vídeo aparecer no perfil.</p></div>';
			}
		}
	}
	$tok = po_tt_token();
	if ( is_wp_error( $tok ) ) return;
	$ci = po_tt_api( 'https://open.tiktokapis.com/v2/post/publish/creator_info/query/', new stdClass(), $tok );
	$d = isset( $ci['data'] ) ? $ci['data'] : array();
	$ops = isset( $d['privacy_level_options'] ) ? (array) $d['privacy_level_options'] : array();
	$nomes = array( 'PUBLIC_TO_EVERYONE' => 'Todos', 'MUTUAL_FOLLOW_FRIENDS' => 'Amigos', 'FOLLOWER_OF_CREATOR' => 'Seguidores', 'SELF_ONLY' => 'Somente eu' );
	echo '<h2>3. Publicar no TikTok</h2>';
	echo '<p>Publicando como <strong>' . esc_html( isset( $d['creator_nickname'] ) ? $d['creator_nickname'] : po_tt_opt( 'conta' ) ) . '</strong>' . ( isset( $d['max_video_post_duration_sec'] ) ? ' · vídeos de até ' . intval( $d['max_video_post_duration_sec'] ) . ' s' : '' ) . '</p>';
	if ( ! $f ) { echo '<p>Nenhum vídeo esperando publicação.</p>'; return; }
	foreach ( array_slice( $f, 0, 5, true ) as $k => $it ) {
		echo '<form method="post" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px;margin:14px 0;display:flex;gap:18px;flex-wrap:wrap">';
		wp_nonce_field( 'po_tt_pub' );
		echo '<input type="hidden" name="po_tt_pub" value="' . intval( $k ) . '">';
		echo '<video src="' . esc_url( $it['url'] ) . '" controls preload="metadata" style="width:200px;border-radius:6px;background:#000"></video><div style="flex:1;min-width:280px">';
		echo '<p><label><strong>Legenda</strong><br><textarea name="legenda" rows="5" class="large-text">' . esc_textarea( $it['legenda'] ) . '</textarea></label></p>';
		echo '<p><label><strong>Quem pode ver este vídeo</strong><br><select name="privacidade" required><option value="">Escolha…</option>';
		foreach ( $ops as $o ) echo '<option value="' . esc_attr( $o ) . '">' . esc_html( isset( $nomes[ $o ] ) ? $nomes[ $o ] : $o ) . '</option>';
		echo '</select></label></p><p><strong>Permitir que outros usuários:</strong> ';
		echo '<label><input type="checkbox" name="comentario"' . ( ! empty( $d['comment_disabled'] ) ? ' disabled' : '' ) . '> Comentem</label> &nbsp; ';
		echo '<label><input type="checkbox" name="duet"' . ( ! empty( $d['duet_disabled'] ) ? ' disabled' : '' ) . '> Façam dueto</label> &nbsp; ';
		echo '<label><input type="checkbox" name="stitch"' . ( ! empty( $d['stitch_disabled'] ) ? ' disabled' : '' ) . '> Façam costura</label></p>';
		echo '<p><strong>Divulgação de conteúdo:</strong> <label><input type="checkbox" name="marca_propria"> Promove a minha própria marca</label> &nbsp; <label><input type="checkbox" name="marca_terceiro"> Conteúdo de marca (parceria paga)</label></p>';
		echo '<p style="color:#50575e">Ao publicar, você concorda com a <a href="https://www.tiktok.com/legal/page/global/music-usage-confirmation/en" target="_blank" rel="noopener">Confirmação de Uso de Música</a> do TikTok.</p>';
		echo '<p><button class="button button-primary">Publicar no TikTok</button></p></div></form>';
	}
}



/* ==========================================================================
   E-MAIL AUTOMÁTICO (04/12/2026)
   - O site envia todos os e-mails pela caixa redacao@portalonenews.com.br (SMTP da Hostinger)
     depois que o Israel salva a senha em Denúncias → E-mail automático.
   - Denúncia de Santa Luzia aprovada que fale de serviço da Prefeitura → o pedido de
     posicionamento sai sozinho para o contato da Prefeitura na agenda.
   ========================================================================== */
define( 'PO_SMTP_USER', 'redacao@portalonenews.com.br' );

function po_auto_palavras_padrao() {
	return "prefeitura\nprefeito\nsecretaria\nmunicipal\nupa\nposto de saúde\nubs\nsaúde\nmédico\nhospital\nescola\ncreche\ncmei\nburaco\nasfalto\ncalçamento\npavimentação\nrua\navenida\niluminação\nposte\nlâmpada\nlixo\nentulho\ncapina\nmato\nbueiro\nboca de lobo\nônibus\ntransporte\nguarda municipal\npraça\nárvore\npoda\nalagamento\nenchente\nobra\nfiscalização\nassistência social\ncras";
}

/* 1) todo e-mail do site sai autenticado pela caixa redacao@ */
add_action( 'phpmailer_init', function ( $m ) {
	$senha = (string) get_option( 'po_smtp_senha', '' );
	if ( '' === $senha ) return;
	if ( ! get_option( 'po_smtp_ok' ) && empty( $GLOBALS['po_smtp_testando'] ) ) return; // só usa depois de um teste certo
	$m->isSMTP();
	$m->Host       = 'smtp.hostinger.com';
	$m->Port       = 465;
	$m->SMTPSecure = 'ssl';
	$m->SMTPAuth   = true;
	$m->Username   = PO_SMTP_USER;
	$m->Password   = $senha;
	$m->CharSet    = 'UTF-8';
	try { $m->setFrom( PO_SMTP_USER, 'Portal ONE News', false ); } catch ( Exception $e ) {}
	$m->Sender = PO_SMTP_USER;
	if ( ! $m->getReplyToAddresses() ) { try { $m->addReplyTo( PO_SMTP_USER, 'Redação Portal ONE News' ); } catch ( Exception $e ) {} }
} );
add_action( 'wp_mail_failed', function ( $err ) {
	update_option( 'po_smtp_ultimo_erro', wp_date( 'd/m H\hi' ) . ' — ' . $err->get_error_message(), false );
} );

/* 2) contato da Prefeitura na agenda */
function po_auto_contato_prefeitura() {
	if ( ! function_exists( 'po_agenda' ) ) return null;
	$ag = po_agenda(); $achou = null;
	foreach ( $ag as $c ) {
		if ( empty( $c['email'] ) || ! is_email( $c['email'] ) ) continue;
		if ( 'imprensa@santaluzia.mg.gov.br' === strtolower( $c['email'] ) ) return $c;
		if ( ! $achou && false !== stripos( $c['inst'] . ' ' . $c['nome'], 'prefeitura de santa luzia' ) ) $achou = $c;
	}
	return $achou;
}

/* 3) a denúncia é sobre a Prefeitura? */
function po_auto_e_prefeitura( $id ) {
	if ( 'one' === get_post_meta( $id, 'dc_portal_pub', true ) ) return false; // só Santa Luzia (moldura Luziense)
	$txt = mb_strtolower( get_post_meta( $id, 'dc_titulo_pub', true ) . ' ' . get_post_meta( $id, 'dc_local', true ) . ' ' . wp_strip_all_tags( get_post_field( 'post_content', $id ) ) );
	foreach ( preg_split( '/\r\n|\r|\n/', (string) get_option( 'po_auto_palavras', po_auto_palavras_padrao() ) ) as $p ) {
		$p = trim( mb_strtolower( $p ) );
		if ( '' !== $p && preg_match( '/(^|[^\p{L}])' . preg_quote( $p, '/' ) . '/u', $txt ) ) return $p;
	}
	return false;
}

/* 4) envia o pedido de posicionamento automático */
function po_auto_enviar( $id ) {
	$id = (int) $id;
	if ( ! $id || 'po_denuncia' !== get_post_type( $id ) ) return;
	if ( ! get_option( 'po_auto_ligado' ) || ! get_option( 'po_smtp_ok' ) ) return;
	if ( get_post_meta( $id, 'dc_posic_auto', true ) ) return;
	$apr = get_post_meta( $id, 'dc_aprovada', true );
	if ( ! $apr || (string) $apr < (string) get_option( 'po_auto_desde', '9999' ) ) return; // nada de antes de ligar
	if ( 'pauta' === get_post_meta( $id, 'dc_tipo', true ) ) return;
	$motivo = po_auto_e_prefeitura( $id );
	if ( ! $motivo ) { update_post_meta( $id, 'dc_posic_auto', 'nao-prefeitura' ); return; }
	$c = po_auto_contato_prefeitura();
	if ( ! $c ) { update_post_meta( $id, 'dc_posic_auto', 'sem-contato' ); return; }
	if ( ! function_exists( 'po_posic_email_html' ) ) return;
	$horas = (int) get_option( 'po_auto_horas', 24 );
	po_posic_iniciar( $id, $c, $horas );
	list( , $arq ) = po_posic_imagem( $id );
	$prot = get_post_meta( $id, 'dc_protocolo', true );
	$headers = array( 'Content-Type: text/html; charset=UTF-8', 'From: Portal ONE News <' . PO_SMTP_USER . '>', 'Reply-To: Redação Portal ONE News <' . PO_SMTP_USER . '>' );
	$html = po_posic_email_html( $id, $c );
	$banner = 'https://raw.githubusercontent.com/estudioeleve/portal-artes-feed/main/materiais/email/assinatura-banner.png';
	$html = str_replace( 'portalonenews.com.br</a></p></div>', 'portalonenews.com.br</a></p><p><img src="' . esc_url( $banner ) . '" alt="Portal ONE News" style="max-width:100%;width:600px"></p></div>', $html );
	$ok = wp_mail( $c['email'], 'Pedido de posicionamento · Portal ONE News · Protocolo ' . $prot, $html, $headers, ( $arq && file_exists( $arq ) ) ? array( $arq ) : array() );
	if ( $ok ) po_posic_marcar_envio( $id, 'email', $c );
	update_post_meta( $id, 'dc_posic_auto', $ok ? 'enviado' : 'erro' );
	$log = (array) get_option( 'po_auto_log', array() );
	array_unshift( $log, array( 't' => time(), 'id' => $id, 'prot' => $prot, 'para' => $c['email'], 'ok' => $ok, 'motivo' => $motivo ) );
	update_option( 'po_auto_log', array_slice( $log, 0, 30 ), false );
}

/* quando a denúncia é aprovada, agenda o envio para 3 minutos depois (dá tempo das artes ficarem prontas) */
function po_auto_ao_aprovar( $mid, $obj, $key ) {
	if ( 'dc_aprovada' === $key && 'po_denuncia' === get_post_type( $obj ) ) wp_schedule_single_event( time() + 180, 'po_auto_enviar_evento', array( (int) $obj ) );
}
add_action( 'added_post_meta', 'po_auto_ao_aprovar', 10, 3 );
add_action( 'updated_post_meta', 'po_auto_ao_aprovar', 10, 3 );
add_action( 'po_auto_enviar_evento', 'po_auto_enviar' );

/* rede de segurança: de hora em hora confere as aprovadas nos últimos 3 dias */
add_action( 'init', function () { if ( ! wp_next_scheduled( 'po_auto_varredura' ) ) wp_schedule_event( time() + 300, 'hourly', 'po_auto_varredura' ); } );
add_action( 'po_auto_varredura', function () {
	if ( ! get_option( 'po_auto_ligado' ) ) return;
	$q = get_posts( array( 'post_type' => 'po_denuncia', 'post_status' => 'any', 'posts_per_page' => 50, 'fields' => 'ids', 'meta_query' => array( array( 'key' => 'dc_aprovada', 'compare' => 'EXISTS' ), array( 'key' => 'dc_posic_auto', 'compare' => 'NOT EXISTS' ) ), 'date_query' => array( array( 'after' => '3 days ago' ) ) ) );
	foreach ( $q as $id ) po_auto_enviar( $id );
} );

/* 5) página: Denúncias → E-mail automático */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=po_denuncia', 'E-mail automático', 'E-mail automático', 'manage_options', 'po-email-auto', 'po_auto_pagina' );
} );
function po_auto_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$msg = '';
	if ( isset( $_POST['po_auto_nonce'] ) && wp_verify_nonce( $_POST['po_auto_nonce'], 'po_auto' ) ) {
		$s = (string) wp_unslash( $_POST['po_smtp_senha'] ?? '' );
		if ( '' !== $s ) { update_option( 'po_smtp_senha', trim( $s ), false ); update_option( 'po_smtp_ok', 0, false ); $msg .= 'Senha salva. '; }
		$lig = ! empty( $_POST['po_auto_ligado'] );
		if ( $lig && ! get_option( 'po_auto_ligado' ) ) update_option( 'po_auto_desde', current_time( 'mysql' ), false );
		update_option( 'po_auto_ligado', $lig ? 1 : 0, false );
		update_option( 'po_auto_horas', in_array( (int) $_POST['po_auto_horas'], array( 2, 24, 48 ), true ) ? (int) $_POST['po_auto_horas'] : 24, false );
		update_option( 'po_auto_palavras', sanitize_textarea_field( wp_unslash( $_POST['po_auto_palavras'] ?? '' ) ), false );
		$msg .= 'Configurações salvas.';
		if ( ! empty( $_POST['po_teste'] ) ) {
			delete_option( 'po_smtp_ultimo_erro' );
			$GLOBALS['po_smtp_testando'] = true;
			$ok = wp_mail( PO_SMTP_USER, 'Teste do e-mail automático · Portal ONE News', '<p>Se você recebeu este e-mail, o site está enviando pela caixa redacao@portalonenews.com.br. ✅</p>', array( 'Content-Type: text/html; charset=UTF-8' ) );
			$GLOBALS['po_smtp_testando'] = false;
			update_option( 'po_smtp_ok', $ok ? 1 : 0, false );
			$msg .= $ok ? ' ✅ E-mail de teste ENVIADO para redacao@ — a senha está certa.' : ' ❌ O teste NÃO saiu: ' . esc_html( get_option( 'po_smtp_ultimo_erro', 'senha errada?' ) );
		}
	}
	$tem = '' !== (string) get_option( 'po_smtp_senha', '' );
	$c = po_auto_contato_prefeitura();
	?>
	<div class="wrap" style="max-width:820px">
		<h1>E-mail automático</h1>
		<?php if ( $msg ) echo '<div class="notice notice-info"><p>' . wp_kses_post( $msg ) . '</p></div>'; ?>
		<form method="post">
			<?php wp_nonce_field( 'po_auto', 'po_auto_nonce' ); ?>
			<h2>1. Caixa que envia os e-mails</h2>
			<table class="form-table">
				<tr><th>E-mail</th><td><b><?php echo esc_html( PO_SMTP_USER ); ?></b> <span style="color:#646970">(Hostinger)</span></td></tr>
				<tr><th><label for="po_smtp_senha">Senha do e-mail</label></th><td>
					<input type="password" id="po_smtp_senha" name="po_smtp_senha" class="regular-text" autocomplete="new-password" placeholder="<?php echo $tem ? '•••••••• (já salva — deixe em branco para manter)' : 'digite a senha da caixa redacao@'; ?>">
					<p class="description"><?php echo ! $tem ? '<b style="color:#b32d2e">Ainda sem senha.</b>' : ( get_option( 'po_smtp_ok' ) ? '<b style="color:#1e7e34">✅ Senha salva e testada: funcionando.</b>' : '<b style="color:#b32d2e">❌ Senha salva, mas a Hostinger recusou. Digite de novo.</b>' ); ?> É a mesma senha que você usa no webmail da Hostinger.</p>
				</td></tr>
			</table>
			<h2>2. Pedido de posicionamento automático para a Prefeitura</h2>
			<table class="form-table">
				<tr><th>Ligado</th><td><label><input type="checkbox" name="po_auto_ligado" value="1" <?php checked( get_option( 'po_auto_ligado' ) ); ?>> Enviar sozinho quando eu aprovar uma denúncia de Santa Luzia sobre serviço da Prefeitura</label></td></tr>
				<tr><th>Para quem</th><td><?php echo $c ? '<b>' . esc_html( po_agenda_rotulo( $c ) ) . '</b> — ' . esc_html( $c['email'] ) : '<b style="color:#b32d2e">Nenhum contato da Prefeitura com e-mail na Agenda de contatos.</b>'; ?></td></tr>
				<tr><th>Prazo para responder</th><td><select name="po_auto_horas"><?php foreach ( array( 2, 24, 48 ) as $h ) echo '<option value="' . $h . '"' . selected( (int) get_option( 'po_auto_horas', 24 ), $h, false ) . '>' . $h . ' horas</option>'; ?></select></td></tr>
				<tr><th>Palavras que indicam a Prefeitura</th><td><textarea name="po_auto_palavras" rows="8" class="large-text"><?php echo esc_textarea( get_option( 'po_auto_palavras', po_auto_palavras_padrao() ) ); ?></textarea><p class="description">Uma por linha. Se a denúncia citar qualquer uma, o pedido vai para a Prefeitura.</p></td></tr>
			</table>
			<p><label><input type="checkbox" name="po_teste" value="1" checked> Mandar um e-mail de teste para redacao@ ao salvar</label></p>
			<?php submit_button( 'Salvar' ); ?>
		</form>
		<h2>Últimos envios automáticos</h2>
		<?php $log = (array) get_option( 'po_auto_log', array() );
		if ( ! $log ) echo '<p style="color:#646970">Nenhum ainda.</p>';
		else { echo '<ul>'; foreach ( $log as $l ) echo '<li>' . esc_html( wp_date( 'd/m H\hi', $l['t'] ) . ' · ' . $l['prot'] . ' · ' . $l['para'] . ' · ' . ( $l['ok'] ? 'enviado' : 'ERRO' ) . ' (palavra: ' . $l['motivo'] . ')' ) . '</li>'; echo '</ul>'; } ?>
	</div>
	<?php
}
