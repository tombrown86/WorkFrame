<?php
/**
 * Client side bridge to server side only processors
 */
namespace WorkFrame\Request_handlers;

class Async_processor extends \WorkFrame\Request_handler {

	function process() {
		header('Content-type: application/json');
		$POST = $GLOBALS['_ORIGINAL_POST'] ?? $_POST;
		$processor_name = $POST['processor_name'] ?? NULL;
		// Scanners GET this URL with no body. A missing or non-word name is a bad
		// request, not an application fatal, and must not trip the shutdown mailer.
		if (!is_string($processor_name)
				|| $processor_name === ''
				|| preg_replace('/[^\w_]/i', '', $processor_name) !== $processor_name) {
			http_response_code(400);
			echo json_encode([
				'result' => FALSE,
				'error' => 'Invalid processor name',
			]);
			exit;
		}
		$processor_class = '\\'.APP_NAMESPACE.'\\Processors\\'.$processor_name;
		if (!class_exists($processor_class)
				|| !is_subclass_of($processor_class, '\\WorkFrame\\Processors\\Async_processor')) {
			http_response_code(400);
			echo json_encode([
				'result' => FALSE,
				'error' => 'Unknown processor',
			]);
			exit;
		}
		$processor = new $processor_class;
		if (isset($POST['data'])) {
			$processor->set_data($POST['data']);
		}
		echo json_encode([
			'result' => (array)$processor->server_side($POST['field_name'] ?? NULL, $POST['value'] ?? NULL, $POST['data'] ?? NULL, $POST['form_id'] ?? NULL),
			'value' => $POST['value'] ?? NULL
		]);
		exit;
	}

}
