=== Facilitated Routines ===
Tested up to: 6.8
Contributors: lucasferrazseo
Tags: images, media, webp, cleanup, security
Requires at least: 6.8
Stable tag: 2.6.30
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Automatiza imagens WebP limpeza verificação segurança e ajustes de WordPress com foco em desempenho.

== Description ==

Facilitated Routines reúne rotinas úteis para sites que publicam muito conteúdo.
* Renomeia a imagem destacada para o slug do título ao publicar ou atualizar.
* Renomeia em massa imagens destacadas com barra de progresso e lotes.
* Limpa mídias não usadas com proteção para logo e ícone do site.
* Encontra posts sem imagem destacada e lista com link de edição.
* Encontra e remove imagens quebradas no conteúdo e nas destacadas.
* Gera versões WebP quando possível.
* Ajustes de WordPress com checkboxes: esconder versão, desabilitar heartbeat, embeds, shortlink, dashicons no front, XML-RPC, feeds, global styles, emojis e mais.
* Aba Segurança para escrever .htaccess em uploads, wp-content e wp-includes e remover o readme padrão.
* Modular, com checagens de capacidade e nonces nas ações AJAX.

== Installation ==

1. Envie a pasta do plugin para /wp-content/plugins/ ou instale pelo painel.
1. Ative em Plugins.
1. Abra Configurações → Facilitated Routines para configurar.

== Frequently Asked Questions ==

= As rotinas têm barra de progresso? =
Sim. As operações longas usam AJAX paginado com contadores para evitar timeout.

= Posso desativar recursos específicos? =
Sim. Todos os recursos possuem checkboxes; marque apenas o que precisa.

= O plugin altera regras existentes do meu .htaccess? =
Não. Escrevemos apenas arquivos marcados com a assinatura do plugin e não sobrescrevemos regras de terceiros.

= Como desinstalo completamente? =
Desative e exclua o plugin. As opções são removidas via uninstall.php.

== Screenshots ==
1. Aba Imagens com renomeação, limpeza e verificações.
1. Aba WordPress com ajustes de desempenho e importação e exportação.
1. Aba Segurança com criação de .htaccess e remoção do readme.html.

== Changelog ==
= 2.5.2 =
* Adicionada translators comment em wp-hardening para string com placeholder.
* Ajustado clean-unused para usar $wpdb->prepare in-line no get_var.

= 2.5.1 =
* Corrigido aviso de i18n para strings dinâmicas na interface de opções.

= 2.5.0 =
* Removido autoatualizador GitHub e adequações para diretório do WordPress.
* Adicionado readme.txt, uninstall.php e load_plugin_textdomain.

= 2.5.3 =
* security.php agora usa wp_delete_file e sanitiza SERVER_SOFTWARE com wp_unslash + sanitize_text_field.
* find-missing-featured.php passou a usar consulta preparada in-line sem variável intermediária.
* rename-on-save.php usa WP_Filesystem::move com fallback seguro.

= 2.5.4 =
* Substituídas consultas diretas por WP_Query e filtro posts_where para evitar avisos de DirectQuery.

= 2.5.5 =
* Corrigido erro de sintaxe em clean-unused.php removendo código residual e padronizando WP_Query.

= 2.5.6 =
* Adequações do readme para o validador do diretório do WordPress.

= 2.5.7 =
* Troca final de unlink por wp_delete_file e remoção do load_plugin_textdomain.
* Substituição abrangente de rename por WP_Filesystem::move com fallback seguro.

= 2.5.8 =
* Substituído rename remanescente por WP_Filesystem::move no rename-on-save.
* Removido uso de variável $sql no bulk-rename com prepare inline.
* Reforçado uso de WP_Query em find-missing-featured sem chamadas diretas ao banco.

= 2.5.9 =
* Adicionados comentários phpcs:ignore justificados para consultas meta intensivas e troca do meta_key por meta_query EXISTS.
* Corrigido cabeçalho do readme com Tested up to, License e Stable tag compatíveis.

= 2.6.0 =
* Carregamento seguro adiado para plugins_loaded e mitigação do aviso de JIT do ACF.

= 2.6.1 =
* Corrigido find-missing-featured.php com comentários phpcs e sem tokens inválidos.

= 2.6.8 =
* Substituído rename remanescente por WP_Filesystem::move e eliminadas consultas diretas no bulk-rename.
* Comentários phpcs:ignore justificados para meta_query onde não há alternativa performática segura.

= 2.6.3 =
* Removido fallback com rename, agora usa copy + wp_delete_file.
* Eliminada consulta direta no bulk-rename com contagem via WP_Query.
* Comentários phpcs em meta_query ajustados no clean-unused.
= 2.6.6 =
* Encontrar posts sem destaque agora captura meta vazia e zero e calcula total com no_found_rows falso.

= 2.6.7 =
* Find posts without featured image agora percorre todos os posts e filtra em PHP, incluindo destaques inválidos.

= 2.6.8 =
* Removido suppress_filters das consultas para atender ao WordPressVIPMinimum.
