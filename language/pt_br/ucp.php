<?php
/**
 *
 * Marketplace UCP language (Português Brasil)
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'UCP_MARKETPLACE_TITLE'   => 'Classificados',
	'UCP_MARKETPLACE_OVERVIEW' => 'Resumo do Marketplace',
	'UCP_MARKETPLACE_ADS' => 'Meus anúncios',
	'UCP_MARKETPLACE_PROMOTIONS' => 'Minhas promoções',
	'UCP_MARKETPLACE_FAVORITES' => 'Favoritos',
	'UCP_MARKETPLACE_PAYMENTS' => 'Histórico de pagamentos',
	'UCP_MARKETPLACE_NOTIFICATIONS' => 'Notificações do Marketplace',

	// Marketplace sales/orders v1.4.19
	'UCP_MARKETPLACE_PURCHASES' => 'Histórico de compras',
	'UCP_MARKETPLACE_SALES' => 'Histórico de vendas',
	'UCP_MARKETPLACE_CONVERSATIONS' => 'Conversas do Marketplace',
	'UCP_MARKETPLACE_SEARCHES' => 'Buscas salvas',
	'UCP_MARKETPLACE_OFFERS' => 'Ofertas',
	'MP_NEG_TITLE' => 'Central de negociação',
	'MP_NEG_EXPLAIN' => 'Atividade recente (até 30 itens de registros recentes limitados). As situações de ofertas e pedidos são atuais, não um histórico completo de auditoria.',
	'MP_NEG_EMPTY' => 'Nenhuma atividade recente de negociação.',
	'MP_NEG_OFFER' => 'Última atualização da oferta',
	'MP_NEG_ORDER' => 'Pedido criado (situação atual)',
	'MP_NEG_SHIPMENT' => 'Postagem registrada',
	'MP_NEG_RECEIPT' => 'Recebimento confirmado',
	'MP_NEG_MESSAGE' => 'Última atividade da conversa',
	'MP_PERF_TITLE' => 'Desempenho do vendedor',
	'MP_PERF_EXPLAIN' => 'Contadores acumulados dos seus anúncios existentes e pedidos de venda registrados.',
	'MP_PERF_VIEWS' => 'Visualizações',
	'MP_PERF_CONTACTS' => 'Ações de contato',
	'MP_PERF_FAVORITES' => 'Favoritos atuais',
	'MP_PERF_APPROVED' => 'Pedidos aprovados',
	'MP_PERF_COMPLETED' => 'Pedidos concluídos',
	'MP_PERF_CONTACT_RATE' => 'Contatos por 100 visualizações',
	'MP_PERF_NOTE' => 'Ações de contato podem se repetir; este indicador não representa visitantes únicos nem conversão em vendas. Anúncios excluídos não entram nos contadores. Os pedidos são contados separadamente.',
	'MP_PERF_TOP' => 'Anúncios mais visualizados (até cinco)',
	'MP_PERF_ROW' => '%1$d visualizações · %2$d ações de contato',
	'MP_PERF_EMPTY' => 'Nenhum anúncio com visualizações registradas.',
	'MP_PERF_RATIO' => '%s',
]);
