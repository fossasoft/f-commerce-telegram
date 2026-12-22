<?php
namespace Fcommerce\Admin\Controller\Extension\Telegram\Other;

use Fcommerce\System\Library\SettingForm;

/**
 * Class Telegram
 *
 * Settings, for each store
 */
class Telegram extends \Fcommerce\System\Engine\Controller {
	private const ROUTE = 'extension/telegram/other/telegram';
	private const CODE = 'other_telegram';

	/**
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function tabs(): array {
		return ['general' => [
			'other_telegram_status'   => ['type' => 'switch'],
			'other_telegram_token'    => ['type' => 'secret', 'required' => true],
			'other_telegram_chats'    => ['type' => 'text', 'required' => true],
			'other_telegram_events'   => ['type' => 'checkboxes', 'options' => ['order' => $this->language->get('text_order'), 'stock' => $this->language->get('text_stock'), 'contact' => $this->language->get('text_contact'), 'customer' => $this->language->get('text_customer'), 'returns' => $this->language->get('text_returns'), 'review' => $this->language->get('text_review')], 'default' => ['order', 'stock', 'contact', 'returns']],
			'other_telegram_personal' => ['type' => 'switch'],
			'other_telegram_stock'    => ['type' => 'number', 'default' => 0]
		]];
	}

	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language(self::ROUTE);

		$this->document->setTitle($this->language->get('heading_title'));

		$store_id = (int)($this->request->get['store_id'] ?? 0);
		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [
			['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token)],
			['text' => $this->language->get('text_extension'), 'href' => $this->url->link('plugin/extension', $token . '&type=other')],
			['text' => $this->language->get('heading_title'), 'href' => $this->url->link(self::ROUTE, $token . '&store_id=' . $store_id)]
		];

		$this->load->model('setting/store');
		$this->load->model('setting/setting');

		$data['stores'] = array_merge([['store_id' => 0, 'name' => $this->config->get('config_name')]], $this->model_setting_store->getStores());
		$data['store_id'] = $store_id;
		$data['store_url'] = $this->url->link(self::ROUTE, $token . '&store_id=', true);

		$data['setting_tabs'] = SettingForm::build($this->language, $this->tabs(), $this->model_setting_setting->getSetting(self::CODE, $store_id), self::CODE . '_');

		$data['save'] = $this->url->link(self::ROUTE . '.save', $token . '&store_id=' . $store_id);
		$data['back'] = $this->url->link('plugin/extension', $token . '&type=other');

		$data['test'] = $this->url->link(self::ROUTE . '.test', $token . '&store_id=' . $store_id, true);
		$data['find'] = $this->url->link(self::ROUTE . '.find', $token . '&store_id=' . $store_id, true);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view(self::ROUTE, $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language(self::ROUTE);
		$this->load->model('setting/setting');

		$store_id = (int)($this->request->get['store_id'] ?? 0);

		$json = [];

		if (!$this->user->hasPermission('modify', self::ROUTE)) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$values = SettingForm::values($this->tabs(), $this->request->post, $this->model_setting_setting->getSetting(self::CODE, $store_id));

		if (!isset($json['error']['warning'])) {
			if (!preg_match('/^\d{6,12}:[\w-]{30,60}$/', $values['other_telegram_token'])) {
				$json['error']['other_telegram_token'] = $this->language->get('error_token');
			}

			// 123456789, -1001234567890 or @channel
			$values['other_telegram_chats'] = implode(', ', preg_split('/[\s,;]+/', $values['other_telegram_chats'], -1, PREG_SPLIT_NO_EMPTY));

			if (!preg_match('/^(-?\d{4,20}|@\w{5,32})(, (-?\d{4,20}|@\w{5,32})){0,9}$/', $values['other_telegram_chats'])) {
				$json['error']['other_telegram_chats'] = $this->language->get('error_chats');
			}
		}


		if (!$json) {
			$this->model_setting_setting->editSetting(self::CODE, $values, $store_id);

			$json['success'] = $this->language->get('text_success');
		} elseif (!isset($json['error']['warning'])) {
			$json['error']['warning'] = $this->language->get('error_warning');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Send a test message to the chats in the form
	 *
	 * @return void
	 */
	public function test(): void {
		$client = $this->client();

		$json = [];

		if (is_string($client)) {
			$json['error'] = $client;
		} else {
			$chats = preg_split('/[\s,;]+/', (string)($this->request->post['chats'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);

			if (!$chats) {
				$json['error'] = $this->language->get('error_chats');
			}

			foreach (array_slice($chats, 0, 10) as $chat) {
				$error = $client->send($chat, sprintf($this->language->get('text_message'), $this->config->get('config_name')));

				if ($error !== '') {
					$json['error'] = htmlspecialchars($chat . ': ' . $error, ENT_QUOTES, 'UTF-8');

					break;
				}
			}

			if (!$json) {
				$json['success'] = $this->language->get('text_tested');
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Chats where somebody wrote to the bot
	 *
	 * @return void
	 */
	public function find(): void {
		$client = $this->client();

		$json = [];

		if (is_string($client)) {
			$json['error'] = $client;
		} else {
			[$chats, $error] = $client->chats();

			if ($error !== '') {
				$json['error'] = htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
			} elseif (!$chats) {
				$json['error'] = $this->language->get('error_find');
			} else {
				$json['chats'] = $chats;
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * A client with the token in the form, or the saved one
	 *
	 * @return \Fcommerce\System\Library\Extension\Telegram\TelegramClient|string the client or an error
	 */
	private function client(): \Fcommerce\System\Library\Extension\Telegram\TelegramClient|string {
		$this->load->language(self::ROUTE);
		$this->load->model('setting/setting');

		if (!$this->user->hasPermission('modify', self::ROUTE)) {
			return $this->language->get('error_permission');
		}

		$token = trim((string)($this->request->post['token'] ?? '')) ?: (string)($this->model_setting_setting->getSetting(self::CODE, (int)($this->request->get['store_id'] ?? 0))[self::CODE . '_token'] ?? '');

		if (!preg_match('/^\d{6,12}:[\w-]{30,60}$/', $token)) {
			return $this->language->get('error_token');
		}

		return new \Fcommerce\System\Library\Extension\Telegram\TelegramClient($token);
	}

	/**
	 * Install
	 *
	 * @return void
	 */
	public function install(): void {
		if (!$this->user->hasPermission('modify', 'extension/other')) {
			return;
		}

		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('telegram');

		foreach ([
			'order'    => 'model/checkout/order.addHistory/after',
			'contact'  => 'controller/information/contact.send/after',
			'customer' => 'model/account/customer.addCustomer/after',
			'returns'  => 'model/account/returns.addReturn/after',
			'review'   => 'model/catalog/review.addReview/after'
		] as $method => $trigger) {
			$this->model_setting_event->addEvent([
				'code'        => 'telegram',
				'description' => 'Telegram alerts',
				'trigger'     => 'catalog/' . $trigger,
				'action'      => 'extension/telegram/event/telegram.' . $method,
				'status'      => 1,
				'sort_order'  => 60
			]);
		}
	}

	/**
	 * Uninstall
	 *
	 * @return void
	 */
	public function uninstall(): void {
		if ($this->user->hasPermission('modify', 'extension/other')) {
			$this->load->model('setting/event');

			$this->model_setting_event->deleteEventByCode('telegram');
		}
	}
}
