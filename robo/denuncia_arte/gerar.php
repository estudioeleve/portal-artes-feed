<?php
/* ARTE DE DENÚNCIA / SUGESTÃO / DIREITO DE RESPOSTA — PADRÃO 2026 (Israel, 20-21/12/2026).
 * Moldura = Canva "Portal One News | Canal do leitor" (feed e Reels). Texto no padrão do modelo do Papai Noel:
 * Montserrat Bold, ALINHADO À ESQUERDA, mesma margem dos dois lados, até 3 linhas / 82 caracteres.
 * Mesma chamada de antes (o robô não muda nada):
 *   php gerar.php <feed|reels> <luz|one> "<editoria>" "<título>" "<selo>" "<protocolo>" "<foto ou ''>" <saida> ["<bairro>"]
 * O antigo está em gerar_2025.php. */
if ( time() < 1797843600 ) { passthru( 'php ' . implode( ' ', array_map( 'escapeshellarg', array_merge( array( __DIR__ . '/gerar_2025.php' ), array_slice( $argv, 1, 8 ) ) ) ), $rc ); exit( $rc ); } // até 21/12/2026 06h: padrão antigo
list( , $fmt, $portal, $cat, $tit, $selo, $prot, $foto, $saida ) = $argv;
$bairro = isset( $argv[9] ) && trim( $argv[9] ) !== '' ? $argv[9] : '';
$s = mb_strtolower( $selo ); $c = mb_strtolower( $cat );
if ( strpos( $s, 'resposta' ) !== false || strpos( $c, 'resposta' ) !== false ) {
	$tipo = 'direito_resposta';
	$nome = trim( preg_replace( '/^resposta\s+d[aoe]s?\s+/iu', '', $selo ) );
	if ( $nome === '' || mb_strtolower( $nome ) === 'prefeitura' ) $nome = 'Prefeitura de Santa Luzia';
} elseif ( strpos( $s, 'anônima' ) !== false || strpos( $s, 'anonima' ) !== false ) {
	$tipo = 'denuncia_anonima'; $nome = 'Denúncia anônima';
} elseif ( strpos( $s, 'sugest' ) !== false ) {
	$tipo = 'sugestao_leitor'; $nome = 'Leitor do portal';
} elseif ( strpos( $s, 'enviada por leitor' ) !== false || strpos( $s, 'pauta' ) !== false ) {
	$tipo = 'sugestao_pauta'; $nome = 'Leitor do portal';
} else {
	$tipo = 'denuncia'; $nome = trim( preg_replace( '/^den[úu]ncia\s+feita\s+por\s+/iu', '', $selo ) );
}
if ( $bairro === '' ) {
	$p = preg_split( '/\s*[·|]\s*/u', $cat );
	$bairro = count( $p ) > 1 ? end( $p ) : 'Santa Luzia';
	if ( preg_match( '/^(den[úu]ncia|direito de resposta|sugest)/iu', $bairro ) ) $bairro = 'Santa Luzia';
}
$png = preg_match( '/\.jpe?g$/i', $saida ) ? preg_replace( '/\.jpe?g$/i', '', $saida ) . '.tmp.png' : $saida;
$cmd = array( 'python3', __DIR__ . '/../molduras2026/gerar.py', 'leitor', $fmt, $tipo, $tit, ( $foto !== '' ? $foto : 'nada' ), $png,
	'--bairro', $bairro, '--nome', $nome, '--protocolo', $prot );
if ( $fmt === 'reels' || $foto === '' ) $cmd[] = '--sem-foto';
exec( implode( ' ', array_map( 'escapeshellarg', $cmd ) ) . ' 2>&1', $out, $rc );
echo implode( "\n", $out ) . "\n";
if ( $rc !== 0 || ! file_exists( $png ) ) { fwrite( STDERR, "ERRO ao gerar a arte\n" ); exit( 1 ); }
if ( $png !== $saida ) {
	$p = imagecreatefrompng( $png ); $f = imagecreatetruecolor( imagesx( $p ), imagesy( $p ) );
	imagefill( $f, 0, 0, imagecolorallocate( $f, 36, 57, 90 ) ); imagecopy( $f, $p, 0, 0, 0, 0, imagesx( $p ), imagesy( $p ) );
	imagejpeg( $f, $saida, 92 ); unlink( $png );
}
echo "OK $saida\n";
