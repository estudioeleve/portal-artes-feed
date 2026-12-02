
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
		array_unshift( $f, $item ); update_option( 'po_youtube_fila', $f, false ); /* cota do dia acabou: tenta de novo mais tarde */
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
