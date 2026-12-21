<?php
ini_set('display_errors','0');
header('Cache-Control: no-store');
if(!is_file(__DIR__.'/../.demo-v5-enabled')){ http_response_code(404); exit('Demonstracao ainda indisponivel.'); }
if(($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'){ http_response_code(405); exit; }
if(session_status() === PHP_SESSION_NONE){
    ini_set('session.use_strict_mode','1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
$token = $_POST['demo_csrf'] ?? '';
$expected = $_SESSION['demo_csrf'] ?? '';

if (
    !is_string($token) ||
    !is_string($expected) ||
    $expected === '' ||
    !hash_equals($expected, $token)
) {
    http_response_code(403);
    exit('Solicitacao invalida.');
}
if(!empty($_SESSION['user_id'])){ header('Location: login.php'); exit; }
try {
    require __DIR__.'/conexao.php';
    $sql = "SELECT u.id,u.nome,u.email,u.tipo,e.nome AS empresa_nome,e.slug,e.plano_id,p.nome AS plano_nome FROM usuarios u JOIN empresas e ON e.id=u.empresa_id LEFT JOIN planos p ON p.id=e.plano_id WHERE e.id=16 AND e.slug='comandaria-demo' AND e.is_admin_plataforma=0 AND e.status='ativa' AND e.status_assinatura='ativa' AND u.status='ativo' AND u.tipo='admin' ORDER BY u.id LIMIT 1";
    $u=$conn->query($sql)->fetch_assoc();
    if(!$u){ throw new RuntimeException('Demo indisponivel'); }
    session_regenerate_id(true);
    $_SESSION=['comandaria_demo'=>true,'user_id'=>(int)$u['id'],'user_nome'=>$u['nome'],'user_email'=>$u['email'],'user_tipo'=>$u['tipo'],'user_role'=>$u['tipo'],'empresa_id'=>16,'empresa_nome'=>$u['empresa_nome'],'empresa_slug'=>$u['slug'],'plano_id'=>(int)$u['plano_id'],'plano_nome'=>$u['plano_nome']];
    header('Location: dashboard.php'); exit;
} catch(Throwable $e){ error_log('[DEMO V5] '.$e->getMessage()); http_response_code(503); exit('Demonstracao indisponivel.'); }
