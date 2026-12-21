<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__.'/../public/conexao.php';
function ins(mysqli $c,string $table,array $data): int {
 $cols=implode(',',array_map(fn($k)=>'`'.$k.'`',array_keys($data)));
 $q=$c->prepare("INSERT INTO `$table` ($cols) VALUES (".implode(',',array_fill(0,count($data),'?')).")");
 $q->execute(array_values($data)); return $c->insert_id;
}
$conn->begin_transaction();
try {
 if ($conn->query("SELECT id FROM empresas WHERE slug='comandaria-demo'")->num_rows) throw new RuntimeException('Empresa demo ja existe; nenhuma alteracao.');
 $p=$conn->query("SELECT id FROM planos WHERE nome='PRO' AND ativo=1 AND limite_mesas>=20 AND limite_pedidos_mes>=300")->fetch_assoc();
 if (!$p) throw new RuntimeException('Plano PRO adequado nao encontrado.');
 $e=ins($conn,'empresas',['nome'=>'Comandaria Demo','slug'=>'comandaria-demo','plano_id'=>$p['id'],'is_admin_plataforma'=>0,'ultimo_numero_pedido'=>300]);
 $users=[]; foreach(['admin','atendente','atendente','cozinha','caixa','caixa'] as $i=>$role) $users[]=ins($conn,'usuarios',['empresa_id'=>$e,'nome'=>'Comandaria Demo '.($i+1),'email'=>'comandaria-demo-'.($i+1).'@example.invalid','senha'=>password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'tipo'=>$role]);
 $menu=['Hamburgueres'=>['Classico','Cheddar','Bacon','Duplo','Frango','Vegetariano'],'Pizzas'=>['Mussarela','Calabresa','Marguerita','Frango','Portuguesa','Quatro queijos'],'Porcoes'=>['Batata','Mandioca','Onion rings','Frango','Polenta','Iscas'],'Bebidas'=>['Agua','Cola','Guarana','Limonada','Cha gelado','Agua com gas'],'Sucos'=>['Laranja','Manga','Maracuja','Abacaxi','Acerola','Goiaba'],'Sobremesas'=>['Pudim','Brownie','Sorvete','Mousse','Torta','Brigadeiro'],'Pratos'=>['Frango grelhado','Bife','Peixe','Feijoada','Massa','Risoto'],'Saladas'=>['Caesar','Verde','Tropical','Caprese','Grega','Mista'],'Sanduiches'=>['Natural','Queijo','Presunto','Atum','Omelete','Carne'],'Cafeteria'=>['Cafe','Cappuccino','Chocolate','Pao de queijo','Bolo','Torrada']];
 $products=[]; foreach($menu as $cat=>$names){$cid=ins($conn,'categorias',['empresa_id'=>$e,'nome'=>$cat]);foreach($names as $i=>$name){$price=($cat==='Bebidas'||$cat==='Cafeteria'?5:15)+$i*3.5;$id=ins($conn,'produtos',['empresa_id'=>$e,'categoria_id'=>$cid,'nome'=>$name,'preco'=>$price]);$products[]=[$id,$price];}}
 for($i=1;$i<=20;$i++) ins($conn,'mesas_qr',['empresa_id'=>$e,'mesa'=>$i,'token'=>bin2hex(random_bytes(32))]);
 $today=new DateTimeImmutable('today'); $cash=[];$money=[];
 for($d=0;$d<30;$d++){ $date=$today->modify('-'.(29-$d).' days')->format('Y-m-d');$cash[$d]=ins($conn,'caixas',['empresa_id'=>$e,'status'=>$d===29?'aberto':'fechado','saldo_inicial'=>100,'aberto_em'=>"$date 08:00:00",'aberto_por_usuario_id'=>$users[4],'fechado_em'=>$d===29?null:"$date 23:00:00",'fechado_por_usuario_id'=>$d===29?null:$users[4]]);$money[$d]=100; }
 for($i=1;$i<=300;$i++){ $paid=$i<=280;$d=$paid?intdiv(($i-1)*29,280):29;$date=$today->modify('-'.(29-$d).' days')->format('Y-m-d').' 12:00:00';$status=$paid?'pago':($i<=292?'pendente':'pronto');$method=$paid?['dinheiro','pix','cartao'][$i%3]:null;$items=[];$total=0;for($j=0;$j<3;$j++){[$pid,$price]=$products[($i*7+$j*13)%60];$items[]=[$pid,$price];$total+=$price;}
 $id=ins($conn,'pedidos',['empresa_id'=>$e,'numero_pedido'=>$i,'mesa'=>1+(($i-1)%20),'cliente'=>'Cliente Demo '.(1+$i%50),'status'=>$status,'forma_pagamento'=>$method,'usuario_id'=>$users[1],'subtotal'=>$total,'total'=>$total,'quantidade_itens'=>3,'created_at'=>$date,'updated_at'=>$date]);
 foreach($items as [$pid,$price]) ins($conn,'pedido_itens',['empresa_id'=>$e,'pedido_id'=>$id,'produto_id'=>$pid,'quantidade'=>1,'preco_unitario'=>$price,'quantidade_pronta'=>$status==='pendente'?0:1,'created_at'=>$date,'updated_at'=>$date]);
 if($paid){ins($conn,'caixa_movimentos',['empresa_id'=>$e,'caixa_id'=>$cash[$d],'tipo'=>'venda','forma_pagamento'=>$method,'valor'=>$total,'pedido_id'=>$id,'usuario_id'=>$users[4],'created_at'=>$date]);if($method==='dinheiro')$money[$d]+=$total;}}
 for($d=0;$d<29;$d++){ $q=$conn->prepare('UPDATE caixas SET saldo_final_informado=?,saldo_esperado_dinheiro=?,diferenca_dinheiro=0 WHERE id=? AND empresa_id=?');$q->execute([$money[$d],$money[$d],$cash[$d],$e]); }
 $conn->commit(); echo "Empresa demo criada: $e\n"; foreach(['usuarios','categorias','produtos','mesas_qr','pedidos','pedido_itens','caixas','caixa_movimentos'] as $t){$q=$conn->prepare("SELECT COUNT(*) FROM `$t` WHERE empresa_id=?");$q->execute([$e]);echo "$t: ".$q->get_result()->fetch_row()[0]."\n";}
} catch(Throwable $ex){$conn->rollback();fwrite(STDERR,$ex->getMessage()."\n");exit(1);}
