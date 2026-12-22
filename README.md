# Comandaria Express

[![PHP - sintaxe](https://github.com/domgaga79/comandaria/actions/workflows/php-lint.yml/badge.svg)](https://github.com/domgaga79/comandaria/actions/workflows/php-lint.yml)

Sistema de comandas para restaurantes, bares e lanchonetes. A equipe registra pedidos no atendimento ou recebe pedidos feitos pelo cliente via QR Code. A cozinha acompanha o preparo, e o caixa fecha a comanda.

[Abrir a Comandaria](https://comandaria.bacuridigital.com/) e selecionar **Experimentar demonstração** para conhecer o painel administrativo.

## Telas do sistema

Capturas da interface com dados fictícios.

### Atendimento

![Tela de atendimento com a marca Comandaria Express no topo, mesas, catálogo e carrinho](docs/telas/atendimento-com-logo.png)

Selecione uma mesa ou abra uma comanda por cliente. O total fica ao lado do carrinho.

### Cozinha

![Painel da cozinha com três pedidos, tempos de espera e itens em preparo](docs/telas/cozinha.png)

### Dashboard

![Dashboard administrativo com os atalhos da operação e o uso do plano Pro](docs/telas/dashboard.png)

### Relatórios

![Relatório com faturamento, ticket médio, produtos mais vendidos e pedidos do período](docs/telas/relatorios.png)

### Pedido por QR Code e login

| Mesaria Express — pedido por QR Code | Comandaria Express — entrada da equipe |
| --- | --- |
| <img src="docs/telas/pedido-qr.png" width="270" alt="Cardápio da Mesaria Express por QR Code com um item no carrinho"> | ![Tela de login da Comandaria Express](docs/telas/login.png) |

## Fluxo de trabalho

1. **Administração.** Cadastre produtos e categorias, gere os QR Codes das mesas e consulte os relatórios. No plano Pro ativo, administradores também podem cadastrar usuários e atribuir perfis de atendimento, cozinha, caixa e administração.
2. **Atendimento.** Abra a comanda, selecione os produtos e registre observações, pontos ou adicionais quando disponíveis. O carrinho fica em destaque enquanto houver itens.
3. **Cozinha.** Acompanhe os pedidos recebidos, confira as observações e marque as quantidades preparadas.
4. **Caixa.** Consulte as comandas em aberto, registre pagamentos e acompanhe a abertura e o fechamento do caixa.

## Configuração

A aplicação usa PHP, MySQL ou MariaDB, JavaScript e Bootstrap. O login Google usa a biblioteca instalada pelo Composer.

1. Instale PHP com a extensão MySQLi e tenha o Composer disponível.
2. Execute na raiz do projeto:

   ```bash
   composer install
   ```

3. Configure as variáveis abaixo no ambiente do PHP. A instalação legada em `burguershake/` pode usar um ambiente próprio se estiver ligada a outro banco.

| Variável | Finalidade |
| --- | --- |
| `DB_HOST` | Host do banco. O padrão é `localhost`. |
| `DB_USER` | Usuário do banco. |
| `DB_PASSWORD` | Senha do banco. |
| `DB_NAME` | Nome do banco. |
| `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` | Credenciais OAuth para habilitar o login Google. |
| `GOOGLE_REDIRECT_URI` | URL opcional do callback OAuth. |

4. Aponte para um banco com o esquema da Comandaria já migrado. O repositório contém correções SQL pontuais. A inicialização do banco depende de um esquema compatível obtido separadamente.
5. Configure o servidor web com as regras de roteamento e proteção de `.htaccess`. Em uma instalação Apache usando essas regras, a entrada da equipe fica em `/login.php`.

## Estrutura do projeto

| Caminho | Conteúdo |
| --- | --- |
| `public/` | Telas, APIs e recursos da aplicação principal. |
| `core/` | Regras de pedidos, caixa, impressão, mesas e planos. |
| `config/` e `helpers/` | Configuração e utilitários PHP. |
| `database/` e `sql/` | Correções e scripts SQL auxiliares. |
| `burguershake/` | Variante legada da aplicação. |

## Validação automatizada

O workflow [PHP lint](.github/workflows/php-lint.yml) verifica a sintaxe dos arquivos PHP versionados com PHP 8.4. Não executa o sistema, não acessa bancos e não faz deploy. A validação funcional e a compatibilidade com o ambiente de hospedagem são etapas separadas.


<!-- BACURI-COPYRIGHT-BEGIN -->

## Direitos autorais e licenciamento

**Copyright (c) 2026 Bacuri Digital - Iuri Abreu Garcia.**

Todos os direitos reservados sobre o codigo
proprietario de titularidade de seus autores.

O uso comercial do codigo proprietario depende
de autorizacao expressa ou licenciamento.

Consulte [Direitos autorais](COPYRIGHT.md).

Licencas de terceiros e direitos anteriormente
concedidos permanecem respeitados.

**Contratacao e demonstracoes:**
https://bacuridigital.com

<!-- BACURI-COPYRIGHT-END -->
