<?php
/* Arte da denúncia no PRIMEIRO PADRÃO (o original do site: foto cheia, aba do portal, editoria,
 * título, selo branco "Denúncia anônima" + Protocolo, rodapé do site). Israel, 10/12/2026: "volta o primeiro padrão".
 * É o MESMO código do tema (inc/denuncia-arte.php, cópia sem mudança), rodado aqui pelo robô.
 * uso: php gerar.php <feed|reels> <luz|one> "<editoria>" "<título>" "<selo>" "<protocolo>" "<foto ou ''>" <saida>
 *   feed  -> saida .jpg (fundo azul do Portal por baixo, como o site fazia)
 *   reels -> saida .png transparente (sem foto: vai por cima do vídeo) */
require __DIR__ . '/inc/denuncia-arte.php';
list( , $fmt, $portal, $cat, $tit, $selo, $prot, $foto, $saida ) = $argv;
$png = preg_replace( '/\.jpe?g$/i', '', $saida ) . '.tmp.png';
$ok = po_arte_denuncia( array( 'formato' => $fmt, 'portal' => $portal, 'foto' => $foto, 'cat' => $cat, 'titulo' => $tit,
	'anonima' => true, 'nome' => '', 'protocolo' => $prot, 'selo' => $selo ), $png );
if ( ! $ok ) { fwrite( STDERR, "ERRO ao gerar a arte\n" ); exit( 1 ); }
if ( preg_match( '/\.jpe?g$/i', $saida ) ) {
	$p = imagecreatefrompng( $png ); $f = imagecreatetruecolor( imagesx( $p ), imagesy( $p ) );
	imagefill( $f, 0, 0, imagecolorallocate( $f, 12, 30, 74 ) ); imagecopy( $f, $p, 0, 0, 0, 0, imagesx( $p ), imagesy( $p ) );
	imagejpeg( $f, $saida, 92 ); unlink( $png );
} else { rename( $png, $saida ); }
echo "OK $saida\n";
