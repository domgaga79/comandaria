# Comandaria legada

Esta pasta preserva três folhas de estilo da instalação em `/comandaria/`. Os caminhos do [manifesto](manifesto.json) são relativos a esta pasta. A aplicação do subdomínio continua usando seus próprios arquivos.

| Arquivo | Uso na instalação legada | Páginas PHP |
| --- | --- | ---: |
| [staff.css](public/assets/staff.css) | Equipe, atendimento e gestão | 11 |
| [management.css](public/assets/management.css) | Cadastros e geração de QR Codes | 5 |
| [dashboard.css](public/assets/dashboard.css) | Painel | 1 |

As páginas podem combinar duas folhas de estilo. O inventário cobre 11 páginas distintas. Cada CSS inclui um bloco `BACURI-SCROLLBAR-V1` para manter o espaço da barra de rolagem ao alternar entre páginas curtas e longas. A contagem de duas ocorrências de `scrollbar-gutter` inclui a condição de suporte e a declaração.

## Conferência

Na raiz do repositório, execute o comando abaixo para comparar os arquivos com os hashes SHA-256 da coleta.

```sh
cd legado
python3 - <<'PY'
import hashlib, json, pathlib
for item in json.loads(pathlib.Path('manifesto.json').read_text()):
    path = pathlib.Path(item['arquivo'])
    if hashlib.sha256(path.read_bytes()).hexdigest() != item['sha256']:
        raise SystemExit(f'Divergência em {path}')
    print('OK', path)
PY
```

O recorte contém somente estilos e metadados. Para atualizar a instalação legada, confira o destino de cada arquivo e preserve os demais recursos do servidor.
