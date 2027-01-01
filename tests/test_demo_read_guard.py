#!/usr/bin/env python3
"""Teste isolado do guard da demonstração, sem banco ou rede."""
import json
import subprocess
import tempfile
from pathlib import Path

RUNNER = r'''<?php
ini_set('display_errors', 'stderr');
error_reporting(E_ALL);
$c = json_decode($argv[1], true, 512, JSON_THROW_ON_ERROR);
session_save_path(__DIR__ . '/sessions');
session_start();
$_SESSION = $c['session'];
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/public/' . $c['route'];
$_SERVER['REQUEST_METHOD'] = $c['method'];
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_GET = $c['query'];
register_shutdown_function(static function() {
    fwrite(STDERR, 'GUARD_HTTP=' . (http_response_code() ?: 200) . PHP_EOL);
});
require __DIR__ . '/public/auth.php';
requireRole(['atendente', 'admin']);
require __DIR__ . '/core/tenant_core.php';
echo json_encode(['allowed' => true, 'empresa' => tenantResolverEmpresaId(authEmpresaId())]);
'''

def run_guard_tests(php, auth, tenant):
    demo={"comandaria_demo":True,"user_id":123,"user_tipo":"admin","empresa_id":16,
          "empresa_slug":"comandaria-demo"}
    clients="listar_clientes_abertos.php"
    tables="listar_mesas.php"
    cases=[
        ("clientes_get",clients,"GET",demo,{},200),
        ("clientes_head",clients,"HEAD",demo,{},200),
        ("mesas_get",tables,"GET",demo,{},200),
        ("mesas_head",tables,"HEAD",demo,{},200),
        ("clientes_post",clients,"POST",demo,{},403),
        ("mesas_post",tables,"POST",demo,{},403),
        ("clientes_put",clients,"PUT",demo,{},403),
        ("mesas_delete",tables,"DELETE",demo,{},403),
        ("salvar_get","salvar_pedido.php","GET",demo,{},403),
        ("salvar_post","salvar_pedido.php","POST",demo,{},403),
        ("usuarios_get","usuarios.php","GET",demo,{},403),
        ("empresa_invalida",clients,"GET",demo,{"empresa_id":"0"},403),
        ("tenant_invalido",tables,"GET",demo,{"tenant_id":"0"},403),
        ("empresa_array",clients,"GET",demo,{"empresaId":["16"]},403),
        ("sessao_empresa_invalida",clients,"GET",dict(demo,empresa_id=0),{},403),
        ("slug_invalido",tables,"GET",dict(demo,empresa_slug="invalido"),{},403),
        ("sem_login",clients,"GET",{}, {},401),
        ("sem_papel",clients,"GET",dict(demo,user_tipo="cozinha"),{},403),
        ("atendente",tables,"GET",dict(demo,user_tipo="atendente"),{},200),
        ("sessao_normal",clients,"GET",{"user_id":124,"user_tipo":"admin","empresa_id":99}, {},200),
        ("flag_desativada",clients,"GET",demo,{},403),
    ]
    with tempfile.TemporaryDirectory(prefix="comandaria-guard-test-") as tmp:
        p=Path(tmp)
        for name in ("public","core","sessions"):
            (p/name).mkdir()
        (p/"public/auth.php").write_bytes(auth)
        (p/"core/tenant_core.php").write_bytes(tenant)
        (p/"runner.php").write_text(RUNNER)
        flag=p/".demo-v5-enabled"
        flag.touch()
        for name,route,method,session,query,expected in cases:
            if name=="flag_desativada":
                flag.unlink()
            config={"route":route,"method":method,"session":session,"query":query}
            r=subprocess.run([php,str(p/"runner.php"),json.dumps(config)],capture_output=True,timeout=15)
            status_line=f"GUARD_HTTP={expected}".encode()
            if r.returncode or status_line not in r.stderr.splitlines():
                raise RuntimeError(f"Teste do guard falhou: {name}, esperado HTTP {expected}")
            if expected==200:
                data=json.loads(r.stdout)
                if data!={"allowed":True,"empresa":session["empresa_id"]}:
                    raise RuntimeError(f"Contexto divergente: {name}")
            else:
                if b'"allowed":true' in r.stdout:
                    raise RuntimeError(f"Bloqueio não aplicado: {name}")
            print(f"GUARD_OK: {name} | HTTP {expected}")
    print(f"GUARD_DEMO_TESTES_OK: {len(cases)}/{len(cases)} (sem banco e sem rede)")

if __name__=="__main__":
    import shutil
    php=shutil.which("php")
    if not php:
        raise RuntimeError("PHP CLI indisponível")
    run_guard_tests(php,Path("public/auth.php").read_bytes(),Path("core/tenant_core.php").read_bytes())
