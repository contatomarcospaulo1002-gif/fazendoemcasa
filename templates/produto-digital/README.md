# Template de produto digital

Rascunho reutilizável para uma nova landing page de PDF, curso ou material
próprio. Esta pasta não é uma página publicada e não entra no catálogo até
ser copiada para uma pasta de produto real.

## Como usar

1. Copie a pasta para um slug novo, por exemplo `meu-novo-produto/`.
2. Edite `product.json` com nome, idioma, preço e descrição.
3. Cadastre a mesma pasta no CMS em **Produtos**.
4. Escolha Hotmart, Cakto, Kiwify ou próprio/outro e informe o checkout HTTPS.
5. Informe o pixel Meta do produto ou deixe vazio.
6. Só depois de testar a prévia publique o produto.

A landing chama o mesmo runtime de checkout/pixel usado pelas páginas atuais.
Os placeholders `#checkout-pending-funil-b3` permanecem inofensivos até o
produto ter uma oferta configurada.

## Produtos já estruturados com este template

| Produto | Pasta | `product.json` | Preço | Checkout |
|---|---|---|---|---|
| 28 Dias em Casa (Treino) | raiz do site (`product.json` na raiz) | slug `28-dias-em-casa` | 14,90 € | Hotmart `T108490682Y` |
| Kit d'activités TEA | `kit-activites-tea/` | slug `kit-activites-tea` | 17 € | Hotmart `G108507678N` |
| Reliure Artisanale | `reliure-artisanale/` | (sem `product.json` ainda) | — | Hotmart `T108507485P` |

O `product.json` é também o fallback do `product-config.php`: se a tabela
`cms_products` ainda não existir no servidor, a página usa o checkout e o
pixel do ficheiro. Os valores no ficheiro são os mesmos que a migration
de produtos semeia na base de dados — nunca inventar outro checkout.

## Vídeos de um produto

Os vídeos MP4 de um produto vão para a pasta `assets/` dele, por exemplo
`kit-activites-tea/assets/video-personagens.mp4`. Há duas formas de subir:

1. **Pelo painel (Central CMS):** Mídia do projeto → "Enviar mídia"
   (aceita imagem e MP4/WebM até 12 MB). É o caminho certo para o Kit TEA.
2. **Pelo endpoint legado:** `POST /admin/api/upload-video.php` com
   `{"projectSlug":"kit-activites-tea","filename":"video-personagens.mp4","fieldId":"video-personagens","dataUrl":"data:video/mp4;base64,…"}`.
   Sem `projectSlug`, o vídeo cai em `video/cms/` na raiz — página errada.
