# CMS multi-produto — runbook (após o merge)

Site: fazendoemcasa.com — VPS PHP 8.2 + MySQL, deploy por GitHub Actions
(`git pull` na `main`). Nada aqui apaga produtos: Treino (28 Dias em Casa,
14,90 €) e Kit TEA (17 €) continuam, mais Reliure Artisanale como estava.

## 1. Depois do merge (no servidor, via SSH)

```sh
cd /caminho/do/site
php admin/cms/bin/migrate.php --status   # vê o que falta
php admin/cms/bin/migrate.php            # aplica as pendentes
```

Ou, sem SSH: abre a Central → Produtos. Se aparecer "Configuração
pendente", carrega em **"Aplicar migrations agora"**.

O que a nova migration faz:

- `20261118130000_permissions_seed` — dá owner global a cada admin ativo
  que ainda não tem nenhuma linha em `cms_users_permissions`. É isto que
  desbloqueia "Analisar projeto" (antes: "Sem permissão para este
  projeto"). A migration de produtos (`20261118120000_products`) já
  semeia os 3 produtos com checkout Hotmart e pixel.

Verifica:

```sh
php admin/cms/bin/migrate.php --status   # deve dizer "Nada pendente."
curl -s "https://fazendoemcasa.com/admin/api/product-config.php?slug=kit-activites-tea"
# deve devolver {"ok":true,"product":{"checkout_url":"https://pay.hotmart.com/G108507678N",...}}
curl -s "https://fazendoemcasa.com/admin/api/product-config.php?slug=28-dias-em-casa"
# checkout_url https://pay.hotmart.com/T108490682Y
```

Se a base de dados estiver em baixo, o `product-config.php` usa o
`product.json` da pasta do produto como fallback (mesmos valores).

## 2. Treino na Central

O Treino é a página inicial, na raiz do site. Depois deste PR a Central
aceita-o: em **Descobrir projetos** aparece "Página inicial" (rel_path
vazio), ou em **+ Adicionar projeto** deixa a pasta vazia e põe o nome
"28 Dias em Casa". Não é preciso mover a página para subpasta nem
quebrar a página inicial.

## 3. Vídeos do Kit TEA (6 MP4, ~5 MB cada, 10 s)

O GitHub não aceita push de binários, por isso os vídeos NÃO vêm neste
PR. Sobe-os pelo painel:

1. Central → Kit TEA → **Mídia** → **Enviar mídia**.
2. Escolhe os 6 ficheiros (aceita MP4/WebM até 12 MB):
   `video-personagens.mp4`, `video-livretos.mp4`, `video-coloriage.mp4`,
   `video-jeux.mp4`, `video-avion.mp4`, `video-voiture.mp4`.
   (Atenção ao nome: `video-livretos.mp4`, com "o".)
3. Os ficheiros ficam em `kit-activites-tea/uploads/` e entram na
   biblioteca do projeto, com prévia de vídeo na grade.

Alternativa (endpoint legado, com o corpo em JSON):

```json
{"projectSlug":"kit-activites-tea","filename":"video-personagens.mp4","fieldId":"video-personagens","dataUrl":"data:video/mp4;base64,…"}
```

`POST /admin/api/upload-video.php` — grava em
`kit-activites-tea/assets/video-personagens.mp4`. Sem `projectSlug`,
o vídeo cai em `video/cms/` na raiz (página errada) — não usar.

Depois do upload, a página do Kit TEA ainda mostra imagens no hero e
na galeria: é preciso trocar as imagens pelos `<video>` em
`kit-activites-tea/index.html` (PR à parte, quando os vídeos já
estiverem em `assets/` ou `uploads/`).

## 4. O que foi corrigido neste PR

1. **Permissão de análise** — `Auth::canEditProject()`: admin único
   sem linhas de permissão passa a ser tratado como dono (antes era
   sempre `false` quando a tabela existia, mesmo para o dono). Com
   linhas atribuídas, a regra estrita continua (owner/editor).
2. **Mídia sem JSON** — `cms-media.php` agora devolve sempre JSON
   (try/catch); `ReferenceIndex` tolera a tabela de referências por
   aplicar; o JS (`cms-media-core.js`) lê a resposta sem rebentar com
   "Unexpected end of JSON input".
3. **Vídeo na biblioteca** — `UploadValidator` aceita MP4/WebM até
   12 MB; a Mídia tem botão "Enviar mídia" (imagem + vídeo) e prévia
   de vídeo na grade e no detalhe.
4. **Migração pelo painel** — novo `POST /admin/api/cms-migrate.php`
   (admin + CSRF) e botão na página de Produtos quando a configuração
   está pendente. O SSH continua a funcionar.
5. **Treino na raiz** — `PathGuard`, `ProjectRepository` e
   `DiscoveryEngine` aceitam rel_path vazio (a raiz); o formulário da
   Central aceita pasta vazia e deriva o slug do nome.
6. **Produtos como templates** — `product.json` no Kit TEA e na raiz
   (Treino), com preço e checkout Hotmart por produto; o
   `product-config.php` usa-os como fallback sem base de dados.

## 5. Testes

```sh
php admin/cms/tests/run.php --skip-db   # testes sem base de dados
php admin/cms/tests/run.php             # com DB_DATABASE de teste
```

`UploadValidatorTest` passa a esperar o limite de 12 MB e inclui um
ficheiro MP4 mínimo; `ProjectRepositoryTest` inclui a criação de um
projeto de raiz.
