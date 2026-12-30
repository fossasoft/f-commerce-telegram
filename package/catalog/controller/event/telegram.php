<?php
namespace Fcommerce\Catalog\Controller\Extension\Telegram\Event;

use Fcommerce\System\Library\Extension\Telegram\TelegramClient;

/**
 * Class Telegram
 *
 * Messages go out after the customer has their answer, so a slow Telegram does not slow the shop.
 */
class Telegram extends \Fcommerce\System\Engine\Controller {
	/**
	 * Trigger: catalog/model/checkout/order.addHistory/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function order(string &$route, array &$args, &$output): void {
		if (!$this->wants('order') && !$this->wants('stock')) {
			return;
		}

		$order_id = (int)($args[0] ?? 0);

		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($order_id);

		if (!$order_info || !$order_info['order_status_id']) {
			return;
		}

		// An edited order is void for a moment, before it gets its status back: that is no news
		$rows = $this->db->query("SELECT `order_status_id` FROM `" . DB_PREFIX . "order_history` WHERE `order_id` = '" . $order_id . "' AND `order_status_id` != '" . (int)$this->config->get('config_void_status_id') . "' ORDER BY `order_history_id` DESC LIMIT 2")->rows;

		$active = array_merge((array)$this->config->get('config_processing_status'), (array)$this->config->get('config_complete_status'));

		$first = count($rows) < 2;

		// The order starts to count now: it is new and good, or it failed before and is paid now
		$started = in_array($order_info['order_status_id'], $active) && ($first || !in_array($rows[1]['order_status_id'], $active));

		if (!$first && !$started) {
			return;
		}

		$products = $this->model_checkout_order->getProducts($order_id);

		if ($this->wants('order')) {
			$lines = ['🛒 <b>' . $this->escape($first ? sprintf($this->text('order'), $order_id) : sprintf($this->text('paid'), $order_id, $order_info['order_status'])) . '</b>'];

			if ($first) {
				$lines[] = $this->escape($order_info['order_status']);
			}

			$lines[] = '';

			foreach (array_slice($products, 0, 20) as $product) {
				$options = array_map(static fn (array $option): string => $option['value'], $this->model_checkout_order->getOptions($order_id, (int)$product['order_product_id']));

				$lines[] = (int)$product['quantity'] . ' × ' . $this->escape($product['name'] . ($options ? ' (' . implode(', ', $options) . ')' : ''), 150);
			}

			if (count($products) > 20) {
				$lines[] = $this->escape(sprintf($this->text('more'), count($products) - 20));
			}

			$lines[] = '';
			$lines[] = '💰 <b>' . $this->escape($this->text('total') . ': ' . $this->currency->format((float)$order_info['total'], $order_info['currency_code'], (float)$order_info['currency_value'])) . '</b>';

			foreach (['💳' => 'payment_method', '🚚' => 'shipping_method'] as $icon => $key) {
				if (!empty($order_info[$key]['name'])) {
					$lines[] = $icon . ' ' . $this->escape($order_info[$key]['name']);
				}
			}

			if ($this->config->get('other_telegram_personal')) {
				$type = $order_info['shipping_city'] ? 'shipping' : 'payment';

				$lines[] = '';
				$lines[] = '👤 ' . $this->escape($order_info['firstname'] . ' ' . $order_info['lastname']);
				$lines[] = implode(' · ', array_filter([$this->escape((string)$order_info['telephone']), $this->escape((string)$order_info['email'])]));
				$lines[] = $this->escape(implode(', ', array_filter([$order_info[$type . '_address_1'], trim($order_info[$type . '_postcode'] . ' ' . $order_info[$type . '_city']), $order_info[$type . '_country']])));

				if ($order_info['comment']) {
					$lines[] = $this->escape($this->text('comment') . ': ' . $order_info['comment'], 600);
				}
			}

			$this->send($lines);
		}

		if ($this->wants('stock') && $started) {
			$this->stock($products);
		}
	}

	/**
	 * Trigger: catalog/controller/information/contact.send/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function contact(string &$route, array &$args, &$output): void {
		// The page sends the customer on only when the message was good
		if (!$this->wants('contact') || empty(((array)json_decode((string)$this->response->getOutput(), true))['redirect'])) {
			return;
		}

		$post = $this->request->post;

		$lines = ['✉️ <b>' . $this->escape($this->text('contact')) . '</b>'];

		if ($this->config->get('other_telegram_personal')) {
			$lines[] = $this->escape((string)$post['name'], 100) . ' · ' . $this->escape((string)$post['email'], 100);
			$lines[] = '';
			$lines[] = $this->escape((string)$post['enquiry'], 2500);
		}

		$this->send($lines);
	}

	/**
	 * Trigger: catalog/model/account/customer.addCustomer/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function customer(string &$route, array &$args, &$output): void {
		if (!$this->wants('customer')) {
			return;
		}

		$lines = ['🙋 <b>' . $this->escape($this->text('customer')) . '</b>'];

		if ($this->config->get('other_telegram_personal')) {
			$lines[] = $this->escape(($args[0]['firstname'] ?? '') . ' ' . ($args[0]['lastname'] ?? '')) . ' · ' . $this->escape((string)($args[0]['email'] ?? ''));
		}

		$this->send($lines);
	}

	/**
	 * Trigger: catalog/model/account/returns.addReturn/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function returns(string &$route, array &$args, &$output): void {
		if (!$this->wants('returns')) {
			return;
		}

		$data = $args[0] ?? [];

		$lines = [
			'↩️ <b>' . $this->escape(sprintf($this->text('returns'), (int)$output)) . '</b>',
			$this->escape(sprintf($this->text('order_number'), (int)($data['order_id'] ?? 0))),
			(int)($data['quantity'] ?? 1) . ' × ' . $this->escape((string)($data['product'] ?? ''), 200)
		];

		if ($this->config->get('other_telegram_personal')) {
			$lines[] = $this->escape(($data['firstname'] ?? '') . ' ' . ($data['lastname'] ?? '')) . ' · ' . $this->escape((string)($data['telephone'] ?? '')) . ' · ' . $this->escape((string)($data['email'] ?? ''));
			$lines[] = $this->escape((string)($data['comment'] ?? ''), 1000);
		}

		$this->send($lines);
	}

	/**
	 * Trigger: catalog/model/catalog/review.addReview/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function review(string &$route, array &$args, &$output): void {
		if (!$this->wants('review')) {
			return;
		}

		$this->load->model('catalog/product');

		$product_info = $this->model_catalog_product->getProduct((int)($args[0] ?? 0));

		$lines = [
			'⭐ <b>' . $this->escape(sprintf($this->text('review'), (int)($args[1]['rating'] ?? 0))) . '</b>',
			$this->escape((string)($product_info['name'] ?? ''), 200)
		];

		if ($this->config->get('other_telegram_personal')) {
			$lines[] = $this->escape((string)($args[1]['author'] ?? ''), 100) . ': ' . $this->escape((string)($args[1]['text'] ?? ''), 1500);
		}

		$this->send($lines);
	}

	/**
	 * Products that this order brought to the level in the settings
	 *
	 * @param array<int, array<string, mixed>> $products of the order
	 *
	 * @return void
	 */
	private function stock(array $products): void {
		$level = (int)$this->config->get('other_telegram_stock');

		$sold = [];

		foreach ($products as $product) {
			$sold[(int)$product['product_id']] = ($sold[(int)$product['product_id']] ?? 0) + (int)$product['quantity'];
		}

		if (!$sold) {
			return;
		}

		$lines = [];

		foreach ($this->db->query("SELECT `p`.`product_id`, `p`.`model`, `p`.`quantity`, `pd`.`name` FROM `" . DB_PREFIX . "product` `p` INNER JOIN `" . DB_PREFIX . "product_description` `pd` ON (`pd`.`product_id` = `p`.`product_id` AND `pd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') WHERE `p`.`subtract` = '1' AND `p`.`quantity` <= '" . $level . "' AND `p`.`product_id` IN (" . implode(',', array_keys($sold)) . ")")->rows as $row) {
			// It was already low before this order
			if ((int)$row['quantity'] + $sold[(int)$row['product_id']] <= $level) {
				continue;
			}

			$lines[] = $this->escape($row['name'] . ' (' . $row['model'] . ')', 200) . ((int)$row['quantity'] > 0 ? ': ' . $this->escape(sprintf($this->text('left'), (int)$row['quantity'])) : '');
		}

		if ($lines) {
			$this->send(array_merge(['📦 <b>' . $this->escape($this->text($level > 0 ? 'low' : 'stock')) . '</b>'], $lines));
		}
	}

	/**
	 * @param string $event
	 *
	 * @return bool
	 */
	private function wants(string $event): bool {
		return $this->config->get('other_telegram_status') && $this->config->get('other_telegram_token') && in_array($event, (array)$this->config->get('other_telegram_events'));
	}

	/**
	 * Texts in the language of the admin, whatever language the customer reads
	 *
	 * @param string $key
	 *
	 * @return string
	 */
	private function text(string $key): string {
		static $loaded = false;

		if (!$loaded) {
			// English first, for languages that the extension does not have
			$this->load->language('extension/telegram/event/telegram', 'telegram', 'en-gb');
			$this->load->language('extension/telegram/event/telegram', 'telegram', (string)$this->config->get('config_language_admin'));

			$loaded = true;
		}

		return (string)$this->language->get('telegram_text_' . $key);
	}

	/**
	 * What Telegram allows in a message: the shop's own tags, everything else as text
	 *
	 * @param string $text   as it is in the database, with HTML entities
	 * @param int    $length
	 *
	 * @return string
	 */
	private function escape(string $text, int $length = 300): string {
		$text = trim(html_entity_decode($text, ENT_QUOTES, 'UTF-8'));

		if (mb_strlen($text, 'UTF-8') > $length) {
			$text = mb_substr($text, 0, $length - 1, 'UTF-8') . '…';
		}

		return htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8');
	}

	/**
	 * @param array<int, string> $lines
	 *
	 * @return void
	 */
	private function send(array $lines): void {
		if ($this->config->get('config_store_id')) {
			array_unshift($lines, $this->escape((string)$this->config->get('config_name')));
		}

		$client = new TelegramClient((string)$this->config->get('other_telegram_token'));
		$chats = array_filter(array_map('trim', explode(',', (string)$this->config->get('other_telegram_chats'))));
		$message = trim(implode("\n", $lines));
		$log = $this->log;

		fc_defer(static function () use ($client, $chats, $message, $log): void {
			foreach ($chats as $chat) {
				$error = $client->send($chat, $message);

				if ($error !== '') {
					$log->write('Telegram: ' . $chat . ': ' . $error);
				}
			}
		});
	}
}
