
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
		foreach ( $itens as $i ) { if ( ! empty( $i['url'] ) && ! empty( $i['legenda'] ) ) $frente[] = array( 'url' => esc_url_raw( $i['url'] ), 'legenda' => sanitize_textarea_field( $i['legenda'] ) ); }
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
