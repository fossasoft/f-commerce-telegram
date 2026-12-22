<?php
namespace Fcommerce\System\Library\Extension\Telegram;
/**
 * Class TelegramClient
 *
 * The Bot API of Telegram
 */
class TelegramClient {
	private const URL = 'https://api.telegram.org';

	/**
	 * @param string $token
	 */
	public function __construct(#[\SensitiveParameter] private string $token) {
	}

	/**
	 * @param string $chat
	 * @param string $html
	 *
	 * @return string an error, or an empty string
	 */
	public function send(string $chat, string $html): string {
		return $this->call('sendMessage', ['chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true]])[1];
	}

	/**
	 * Chats that wrote to the bot lately
	 *
	 * @return array{0: array<int, array<string, string>>, 1: string} chats and an error
	 */
	public function chats(): array {
		[$updates, $error] = $this->call('getUpdates', ['limit' => 100, 'timeout' => 0]);

		$chats = [];

		foreach ($updates as $update) {
			$chat = $update['message']['chat'] ?? $update['channel_post']['chat'] ?? $update['my_chat_member']['chat'] ?? [];

			if (isset($chat['id'])) {
				$chats[(string)$chat['id']] = ['id' => (string)$chat['id'], 'name' => ($chat['title'] ?? trim(($chat['first_name'] ?? '') . ' ' . ($chat['last_name'] ?? ''))) ?: (string)$chat['id']];
			}
		}

		return [array_values($chats), $error];
	}

	/**
	 * @param string               $method
	 * @param array<string, mixed> $data
	 *
	 * @return array{0: array<mixed>, 1: string}
	 */
	private function call(string $method, array $data): array {
		$curl = curl_init((defined('TELEGRAM_URL') ? (string)constant('TELEGRAM_URL') : self::URL) . '/bot' . $this->token . '/' . $method);

		curl_setopt_array($curl, [
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
			CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT        => 15
		]);

		$answer = curl_exec($curl);

		if ($answer === false) {
			// The address has the token, so it must not get into a message or a log
			return [[], str_replace($this->token, '...', curl_error($curl))];
		}

		$answer = (array)json_decode((string)$answer, true);

		if (empty($answer['ok'])) {
			return [[], (string)($answer['description'] ?? 'HTTP ' . curl_getinfo($curl, CURLINFO_RESPONSE_CODE))];
		}

		return [(array)($answer['result'] ?? []), ''];
	}
}
